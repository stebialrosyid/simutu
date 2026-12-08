<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private function scopeTable(string $type): string
    {
        return match ($type) {
            'institution' => 'institutions',
            'faculty' => 'faculties',
            'study_program' => 'study_programs',
            'unit' => 'units',
        };
    }

    private function validatedScopes(Request $request, string $roleName): array
    {
        if ($roleName !== 'Auditee') {
            return [];
        }

        $data = $request->validate([
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*.auditee_type' => ['required', Rule::in(['institution', 'faculty', 'study_program', 'unit'])],
            'scopes.*.auditee_id' => ['required', 'integer', 'min:1'],
        ]);

        foreach ($data['scopes'] as $scope) {
            $table = $this->scopeTable($scope['auditee_type']);
            if (!DB::table($table)->where('id', $scope['auditee_id'])->exists()) {
                abort(422, 'Ruang lingkup auditee tidak ditemukan.');
            }
        }

        return $data['scopes'];
    }

    public function index()
    {
        $users = User::query()
            ->with('roles:id,name')
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'Super Admin'))
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'is_active', 'created_at']);

        $scopes = DB::table('user_ami_scopes')->get()->groupBy('user_id');

        return response()->json([
            'data' => $users->map(function ($user) use ($scopes) {
                $user->ami_scopes = $scopes->get($user->id, collect())->values();
                return $user;
            }),
            'roles' => Role::whereIn('name', ['Admin SPMI', 'Auditor', 'Reviewer', 'Auditee'])->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:200'],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->whereIn('name', ['Admin SPMI', 'Auditor', 'Reviewer', 'Auditee'])],
        ]);

        $role = Role::findOrFail($data['role_id']);
        $scopes = $this->validatedScopes($request, $role->name);

        $user = DB::transaction(function () use ($data, $role, $scopes) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'is_active' => true,
            ]);
            $user->roles()->sync([$role->id]);
            foreach ($scopes as $scope) {
                DB::table('user_ami_scopes')->insert([
                    'user_id' => $user->id,
                    'auditee_type' => $scope['auditee_type'],
                    'auditee_id' => $scope['auditee_id'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            return $user;
        });

        return response()->json([
            'message' => 'Akun pengguna berhasil dibuat.',
            'data' => $user->load('roles:id,name'),
        ], 201);
    }

    public function update(Request $request, User $user)
    {
        if ($user->hasRole('Super Admin')) {
            abort(403, 'Akun Super Admin tidak dapat diubah melalui pengelolaan pengguna.');
        }

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['sometimes', 'nullable', 'string', 'min:12', 'max:200'],
            'role_id' => ['sometimes', 'required', 'integer', Rule::exists('roles', 'id')->whereIn('name', ['Admin SPMI', 'Auditor', 'Reviewer', 'Auditee'])],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['is_active']) && !$data['is_active'] && (int) $request->user()->id === (int) $user->id) {
            return response()->json(['message' => 'Anda tidak dapat menonaktifkan akun yang sedang digunakan.'], 422);
        }

        $role = isset($data['role_id']) ? Role::findOrFail($data['role_id']) : $user->roles()->first();
        if ($role?->name === 'Auditee' && !$request->has('scopes') && !$request->has('role_id')) {
            $scopes = DB::table('user_ami_scopes')->where('user_id', $user->id)->get()->map(fn ($s) => [
                'auditee_type' => $s->auditee_type, 'auditee_id' => $s->auditee_id,
            ])->all();
        } else {
            $scopes = $role ? $this->validatedScopes($request, $role->name) : [];
        }

        DB::transaction(function () use ($user, $data, $role, $scopes) {
            $updates = collect($data)->except(['role_id', 'password'])->all();
            if (!empty($data['password'])) $updates['password'] = $data['password'];
            $user->update($updates);
            if (!empty($data['password']) || (array_key_exists('is_active', $data) && !$data['is_active'])) {
                $user->tokens()->delete();
            }
            if (isset($data['role_id'])) $user->roles()->sync([$role->id]);
            DB::table('user_ami_scopes')->where('user_id', $user->id)->delete();
            foreach ($scopes as $scope) {
                DB::table('user_ami_scopes')->insert([
                    'user_id' => $user->id,
                    'auditee_type' => $scope['auditee_type'],
                    'auditee_id' => $scope['auditee_id'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return response()->json([
            'message' => 'Data pengguna berhasil diperbarui.',
            'data' => $user->fresh()->load('roles:id,name'),
        ]);
    }
}
