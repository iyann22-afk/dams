<?php
// app/Console/Commands/StorageReport.php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StorageReport extends Command
{
    protected $signature   = 'storage:report';
    protected $description = 'Hitung total storage per extension dan simpan ke JSON.';

    public function handle(): int
    {
        $this->info('📦 Memulai storage report...');

        $totals    = [];
        $processed = 0;

        // Chunk seluruh documents (100.000 rows, ambil 500 per batch)
        DB::table('documents')
            ->whereNull('deleted_at')
            ->select('extension', 'size')
            ->orderBy('id')
            ->chunk(500, function ($documents) use (&$totals, &$processed) {
                foreach ($documents as $doc) {
                    $ext = $doc->extension;

                    if (!isset($totals[$ext])) {
                        $totals[$ext] = ['extension' => $ext, 'total_files' => 0, 'total_size_bytes' => 0];
                    }

                    $totals[$ext]['total_files']++;
                    $totals[$ext]['total_size_bytes'] += $doc->size;

                    $processed++;
                }

                $this->line("  → Processed: {$processed} documents...");
            });

        // Format output
        $report = [];
        foreach ($totals as $ext => $data) {
            $report[] = [
                'extension'      => $ext,
                'total_files'    => $data['total_files'],
                'total_size_mb'  => round($data['total_size_bytes'] / 1_048_576, 2),
            ];
        }

        // Urutkan berdasarkan total size
        usort($report, fn($a, $b) => $b['total_size_mb'] <=> $a['total_size_mb']);

        // Simpan ke storage/app/reports/storage-report.json
        Storage::disk('local')->makeDirectory('reports');
        Storage::disk('local')->put(
            'reports/storage-report.json',
            json_encode([
                'generated_at' => now()->toIso8601String(),
                'total_documents_processed' => $processed,
                'data' => $report,
            ], JSON_PRETTY_PRINT)
        );

        $this->newLine();
        $this->table(['Extension', 'Total Files', 'Total Size (MB)'],
            array_map(fn($r) => [$r['extension'], $r['total_files'], $r['total_size_mb']], $report)
        );

        $this->info('✅ Report saved to storage/app/reports/storage-report.json');

        return self::SUCCESS;
    }
}
