<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AppearanceController extends Controller
{
    public function show()
    {
        $theme = DB::table('app_settings')->where('key', 'appearance.theme')->value('value') ?: 'forest';
        return response()->json(['theme' => $theme]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'theme' => ['required', 'string', Rule::in(['forest', 'apex', 'veltrix-dark', 'satria-signature'])],
        ]);

        DB::table('app_settings')->updateOrInsert(
            ['key' => 'appearance.theme'],
            ['value' => $data['theme'], 'updated_at' => now(), 'created_at' => now()]
        );

        return response()->json(['message' => 'Tema tampilan berhasil diterapkan untuk seluruh pengguna.', 'theme' => $data['theme']]);
    }
}
