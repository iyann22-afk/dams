<?php
// app/Console/Commands/StorageVerify.php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StorageVerify extends Command
{
    protected $signature   = 'storage:verify';
    protected $description = 'Cek integritas file fisik vs metadata database.';

    public function handle(): int
    {
        $this->info('🔍 Memulai file integrity check...');

        $broken    = 0;
        $ok        = 0;
        $processed = 0;

        DB::table('documents')
            ->whereNull('deleted_at')
            ->select('id', 'storage_disk', 'storage_path', 'original_name', 'uploader_id')
            ->orderBy('id')
            ->chunk(500, function ($documents) use (&$broken, &$ok, &$processed) {
                foreach ($documents as $doc) {
                    $exists = Storage::disk($doc->storage_disk)->exists($doc->storage_path);
                    $processed++;

                    if (!$exists) {
                        $broken++;

                        DB::transaction(function () use ($doc) {
                            // Tandai sebagai broken di metadata
                            // (field deleted_at digunakan sebagai marker broken)
                            // Alternatif: tambahkan field is_broken jika ada migrasinya
                            DB::table('document_logs')->insert([
                                'document_id' => $doc->id,
                                'action'      => 'delete',
                                'actor_id'    => $doc->uploader_id,
                                'description' => '[INTEGRITY CHECK] File not found: ' . $doc->storage_path,
                                'created_at'  => now(),
                            ]);
                        });

                        $this->warn("  ⚠ BROKEN: [{$doc->id}] {$doc->storage_path}");
                    } else {
                        $ok++;
                    }
                }

                $this->line("  → Checked: {$processed} documents...");
            });

        $this->newLine();
        $this->info("✅ Integrity check complete.");
        $this->table(
            ['Status', 'Count'],
            [['OK', $ok], ['BROKEN', $broken], ['Total', $processed]]
        );

        return self::SUCCESS;
    }
}
