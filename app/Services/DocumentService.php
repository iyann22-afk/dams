<?php
// app/Services/DocumentService.php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;

class DocumentService
{
    /**
     * Simpan file dan metadata dalam satu transaksi.
     */
    public function upload(UploadedFile $file, int $projectId, int $uploaderId): array
    {
        $project = DB::table('projects')->where('id', $projectId)->first();

        if (!$project) {
            throw new \InvalidArgumentException('Project not found.');
        }

        $uuid         = (string) Str::uuid();
        $extension    = strtolower($file->getClientOriginalExtension());
        $storedName   = $uuid . '.' . $extension;
        $storagePath  = 'projects/' . $project->project_code . '/' . $storedName;
        $disk         = 'private'; // storage/app/private

        DB::beginTransaction();

        try {
            // Simpan file fisik ke storage/app/private/projects/{project_code}/
            $file->storeAs(
                'projects/' . $project->project_code,
                $storedName,
                $disk
            );

            // Simpan metadata ke database
            $documentId = DB::table('documents')->insertGetId([
                'project_id'    => $projectId,
                'uploader_id'   => $uploaderId,
                'original_name' => $file->getClientOriginalName(),
                'stored_name'   => $storedName,
                'extension'     => $extension,
                'mime_type'     => $file->getMimeType(),
                'size'          => $file->getSize(),
                'storage_disk'  => $disk,
                'storage_path'  => $storagePath,
                'uploaded_at'   => now(),
                'deleted_at'    => null,
            ]);

            // Tulis audit log
            DB::table('document_logs')->insert([
                'document_id' => $documentId,
                'action'      => 'upload',
                'actor_id'    => $uploaderId,
                'description' => 'File "' . $file->getClientOriginalName() . '" uploaded.',
                'created_at'  => now(),
            ]);

            DB::commit();

            return DB::table('documents')->where('id', $documentId)->first() 
                   ? (array) DB::table('documents')->where('id', $documentId)->first()
                   : [];

        } catch (\Throwable $e) {
            DB::rollBack();

            // Hapus file fisik jika sudah terupload sebelum exception
            if (Storage::disk($disk)->exists('projects/' . $project->project_code . '/' . $storedName)) {
                Storage::disk($disk)->delete('projects/' . $project->project_code . '/' . $storedName);
            }

            throw $e;
        }
    }

    /**
     * Download file dengan validasi role dan keberadaan fisik.
     */
    public function download(int $documentId, object $actor): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $document = DB::table('documents')
            ->where('id', $documentId)
            ->whereNull('deleted_at')
            ->first();

        if (!$document) {
            abort(404, 'Document record not found.');
        }

        // Hanya admin yang boleh download ZIP
        if ($document->extension === 'zip' && $actor->role !== 'admin') {
            abort(403, 'Only admin can download ZIP files.');
        }

        $disk = $document->storage_disk;

        // Cek keberadaan file fisik
        if (!Storage::disk($disk)->exists($document->storage_path)) {
            // Tulis log file hilang
            DB::table('document_logs')->insert([
                'document_id' => $documentId,
                'action'      => 'download',
                'actor_id'    => $actor->id,
                'description' => 'File not found on disk: ' . $document->storage_path,
                'created_at'  => now(),
            ]);

            abort(response()->json([
                'error'   => 'FILE_NOT_FOUND',
                'message' => 'Physical file is missing from storage.',
            ], 404));
        }

        // Tulis log download sukses
        DB::table('document_logs')->insert([
            'document_id' => $documentId,
            'action'      => 'download',
            'actor_id'    => $actor->id,
            'description' => 'File "' . $document->original_name . '" downloaded.',
            'created_at'  => now(),
        ]);

        return Storage::disk($disk)->download(
            $document->storage_path,
            $document->original_name
        );
    }

    /**
     * Rename file fisik dan update metadata. Rollback jika gagal.
     */
    public function rename(int $documentId, string $newOriginalName, int $actorId): array
    {
        $document = DB::table('documents')
            ->where('id', $documentId)
            ->whereNull('deleted_at')
            ->first();

        if (!$document) {
            abort(404, 'Document not found.');
        }

        $disk        = $document->storage_disk;
        $oldPath     = $document->storage_path;
        $directory   = dirname($oldPath);
        $newUuid     = (string) Str::uuid();
        $newStoredName = $newUuid . '.' . $document->extension;
        $newPath       = $directory . '/' . $newStoredName;

        DB::beginTransaction();

        try {
            // Rename (copy + delete) file fisik
            if (!Storage::disk($disk)->exists($oldPath)) {
                throw new \RuntimeException('Physical file not found, cannot rename.');
            }

            Storage::disk($disk)->copy($oldPath, $newPath);
            Storage::disk($disk)->delete($oldPath);

            // Update metadata
            DB::table('documents')->where('id', $documentId)->update([
                'original_name' => $newOriginalName,
                'stored_name'   => $newStoredName,
                'storage_path'  => $newPath,
            ]);

            // Audit log
            DB::table('document_logs')->insert([
                'document_id' => $documentId,
                'action'      => 'rename',
                'actor_id'    => $actorId,
                'description' => 'Renamed from "' . $document->original_name . '" to "' . $newOriginalName . '".',
                'created_at'  => now(),
            ]);

            DB::commit();

            return (array) DB::table('documents')->where('id', $documentId)->first();

        } catch (\Throwable $e) {
            DB::rollBack();

            // Kembalikan file lama jika file baru sudah terbuat
            if (Storage::disk($disk)->exists($newPath)) {
                Storage::disk($disk)->delete($newPath);
            }

            throw $e;
        }
    }

    /**
     * Soft delete: hapus file fisik, simpan log, pertahankan metadata.
     */
    public function delete(int $documentId, int $actorId): bool
    {
        $document = DB::table('documents')
            ->where('id', $documentId)
            ->whereNull('deleted_at')
            ->first();

        if (!$document) {
            abort(404, 'Document not found.');
        }

        DB::beginTransaction();

        try {
            // Hapus file fisik jika ada
            if (Storage::disk($document->storage_disk)->exists($document->storage_path)) {
                Storage::disk($document->storage_disk)->delete($document->storage_path);
            }

            // Soft delete: set deleted_at
            DB::table('documents')->where('id', $documentId)->update([
                'deleted_at' => now(),
            ]);

            // Audit log
            DB::table('document_logs')->insert([
                'document_id' => $documentId,
                'action'      => 'delete',
                'actor_id'    => $actorId,
                'description' => 'File "' . $document->original_name . '" deleted (soft).',
                'created_at'  => now(),
            ]);

            DB::commit();
            return true;

        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
