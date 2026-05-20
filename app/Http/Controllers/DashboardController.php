<?php
// app/Http/Controllers/DashboardController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // ─── Soal 5a: Top 10 project file terbesar ────────────────────────────
    public function topProjects()
    {
        $data = DB::table('documents as d')
            ->join('projects as p', 'p.id', '=', 'd.project_id')
            ->select(
                'p.project_name',
                DB::raw('COUNT(d.id) as total_files'),
                DB::raw('SUM(d.size) as total_size')
            )
            ->whereNull('d.deleted_at')
            ->groupBy('p.id', 'p.project_name')
            ->orderByDesc('total_size')
            ->limit(10)
            ->get();

        return response()->json($data);
    }

    // ─── Soal 5b: User paling aktif upload ────────────────────────────────
    public function topUploaders()
    {
        $data = DB::table('documents as d')
            ->join('users as u', 'u.id', '=', 'd.uploader_id')
            ->select(
                'u.name as user_name',
                DB::raw('COUNT(d.id) as total_upload')
            )
            ->whereNull('d.deleted_at')
            ->groupBy('u.id', 'u.name')
            ->orderByDesc('total_upload')
            ->limit(10)
            ->get();

        return response()->json($data);
    }

    // ─── Soal 5c: Distribusi file berdasarkan extension ───────────────────
    public function extensionDistribution()
    {
        $data = DB::table('documents')
            ->select('extension', DB::raw('COUNT(*) as total'))
            ->whereNull('deleted_at')
            ->groupBy('extension')
            ->orderByDesc('total')
            ->get();

        return response()->json($data);
    }

    // ─── Soal 8: Raw Query — laporan storage per project ──────────────────
    public function storageReport()
    {
        // RAW SQL dengan aggregate dan grouping
        $data = DB::select(
            DB::raw("
                SELECT
                    p.project_name,
                    ROUND(SUM(d.size) / 1048576.0, 2) AS total_storage_mb
                FROM documents d
                INNER JOIN projects p ON p.id = d.project_id
                WHERE d.deleted_at IS NULL
                GROUP BY p.id, p.project_name
                ORDER BY total_storage_mb DESC
            ")
        );

        return response()->json($data);
    }
}
