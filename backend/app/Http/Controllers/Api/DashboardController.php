<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        return response()->json([
            'institution' => DB::table('institutions')->first(),
            'summary' => [
                'fakultas' => DB::table('faculties')->count(),
                'program_studi' => DB::table('study_programs')->count(),
                'unit_kerja' => DB::table('units')->count(),
                'pengguna' => DB::table('users')->whereNull('deleted_at')->count(),
            ],
            'recent_activity' => DB::table('activity_logs')
                ->leftJoin('users', 'users.id', '=', 'activity_logs.user_id')
                ->select('activity_logs.action', 'activity_logs.entity_type', 'activity_logs.created_at', 'users.name as user_name')
                ->latest('activity_logs.created_at')
                ->limit(8)->get(),
            'note' => 'Statistik audit dan PPEPP akan tersedia setelah modul terkait diaktifkan.',
        ]);
    }
}
