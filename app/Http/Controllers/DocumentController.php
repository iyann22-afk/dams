<?php
// app/Http/Controllers/DocumentController.php

namespace App\Http\Controllers;

use App\Services\DocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DocumentController extends Controller
{
    public function __construct(protected DocumentService $service) {}

    // ─── Soal 1: Upload ───────────────────────────────────────────────────
    public function upload(Request $request)
    {
        $request->validate([
            'file'       => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png,zip,mp4',
                'max:51200', // 50 MB dalam KB
            ],
            'project_id' => 'required|integer',
        ]);

        // Simulasi auth: ambil user dari header X-User-Id (ganti dengan auth asli)
        $actor = $this->resolveActor($request);

        try {
            $result = $this->service->upload(
                $request->file('file'),
                (int) $request->input('project_id'),
                $actor->id
            );

            return response()->json([
                'message'  => 'File uploaded successfully.',
                'document' => $result,
            ], 201);

        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // ─── Soal 2: Download ─────────────────────────────────────────────────
    public function download(Request $request, int $id)
    {
        $actor = $this->resolveActor($request);

        try {
            return $this->service->download($id, $actor);
        } catch (\Illuminate\Http\Exceptions\HttpResponseException $e) {
            return $e->getResponse();
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // ─── Soal 3: Rename ───────────────────────────────────────────────────
    public function rename(Request $request, int $id)
    {
        $request->validate([
            'new_name' => 'required|string|max:255',
        ]);

        $actor = $this->resolveActor($request);

        try {
            $result = $this->service->rename($id, $request->input('new_name'), $actor->id);
            return response()->json([
                'message'  => 'File renamed successfully.',
                'document' => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // ─── Soal 4: Delete ───────────────────────────────────────────────────
    public function destroy(Request $request, int $id)
    {
        $actor = $this->resolveActor($request);

        try {
            $this->service->delete($id, $actor->id);
            return response()->json(['message' => 'File deleted (soft) successfully.']);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // ─── Soal 6: Advanced Search ──────────────────────────────────────────
    public function search(Request $request)
    {
        $query = DB::table('documents as d')
            ->join('projects as p', 'p.id', '=', 'd.project_id')
            ->join('users as u', 'u.id', '=', 'd.uploader_id')
            ->select(
                'd.id', 'd.original_name', 'd.extension',
                'd.size', 'd.uploaded_at', 'd.deleted_at',
                'p.project_name', 'p.project_code',
                'u.name as uploader_name'
            )
            ->whereNull('d.deleted_at');

        // Conditional filters (Query Builder when())
        $query->when($request->filled('project_id'), function ($q) use ($request) {
            $q->where('d.project_id', $request->integer('project_id'));
        });

        $query->when($request->filled('uploader_id'), function ($q) use ($request) {
            $q->where('d.uploader_id', $request->integer('uploader_id'));
        });

        $query->when($request->filled('extension'), function ($q) use ($request) {
            $q->where('d.extension', strtolower($request->string('extension')));
        });

        $query->when($request->filled('size_min'), function ($q) use ($request) {
            $q->where('d.size', '>=', $request->integer('size_min'));
        });

        $query->when($request->filled('size_max'), function ($q) use ($request) {
            $q->where('d.size', '<=', $request->integer('size_max'));
        });

        $query->when($request->filled('keyword'), function ($q) use ($request) {
            $keyword = '%' . $request->string('keyword') . '%';
            $q->where('d.original_name', 'LIKE', $keyword);
        });

        // Dynamic sorting
        $sortMap = [
            'newest'   => ['d.uploaded_at', 'desc'],
            'oldest'   => ['d.uploaded_at', 'asc'],
            'biggest'  => ['d.size', 'desc'],
            'smallest' => ['d.size', 'asc'],
        ];

        $sort = $sortMap[$request->input('sort', 'newest')] ?? $sortMap['newest'];
        $query->orderBy($sort[0], $sort[1]);

        $perPage = $request->integer('per_page', 15);

        return response()->json($query->paginate($perPage));
    }

    // ─── Helper: resolve actor dari header (ganti dengan middleware auth) ──
    private function resolveActor(Request $request): object
    {
        $userId = $request->header('X-User-Id', 1);
        $user   = DB::table('users')->where('id', $userId)->first();

        if (!$user) {
            abort(401, 'Unauthenticated.');
        }

        return $user;
    }
}
