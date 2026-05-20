<?php
// app/Http/Controllers/AuditController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditController extends Controller
{
    // ─── Soal 7: Audit Trail dengan JOIN ──────────────────────────────────
    public function index(Request $request)
    {
        $query = DB::table('document_logs as dl')
            ->join('documents as d', 'd.id', '=', 'dl.document_id')
            ->join('users as actor', 'actor.id', '=', 'dl.actor_id')
            ->join('projects as p', 'p.id', '=', 'd.project_id')
            ->select(
                'dl.id as log_id',
                'actor.name as user_name',
                'p.project_name',
                'd.original_name as file_name',
                'dl.action',
                'dl.description',
                'dl.created_at as action_time'
            );

        // Filter opsional
        $query->when($request->filled('document_id'), function ($q) use ($request) {
            $q->where('dl.document_id', $request->integer('document_id'));
        });

        $query->when($request->filled('action'), function ($q) use ($request) {
            $q->where('dl.action', $request->string('action'));
        });

        $query->when($request->filled('actor_id'), function ($q) use ($request) {
            $q->where('dl.actor_id', $request->integer('actor_id'));
        });

        $query->orderByDesc('dl.created_at');

        return response()->json($query->paginate($request->integer('per_page', 20)));
    }
}
