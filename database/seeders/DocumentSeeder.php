<?php
// database/seeders/DocumentSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Faker\Factory as Faker;

class DocumentSeeder extends Seeder
{
    public function run(): void
    {
        $faker      = Faker::create();
        $userIds    = DB::table('users')->pluck('id')->toArray();
        $projects   = DB::table('projects')->select('id', 'project_code')->get()->toArray();
        $extensions = ['pdf', 'jpg', 'png', 'zip', 'mp4'];
        $mimes      = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'png' => 'image/png',
            'zip' => 'application/zip',
            'mp4' => 'video/mp4',
        ];

        $total     = 100_000;
        $chunkSize = 500;
        $chunk     = [];

        for ($i = 1; $i <= $total; $i++) {
            $ext     = $faker->randomElement($extensions);
            $project = $faker->randomElement($projects);
            $uuid    = $faker->uuid();

            $chunk[] = [
                'project_id'   => $project->id,
                'uploader_id'  => $faker->randomElement($userIds),
                'original_name'=> $faker->word() . '.' . $ext,
                'stored_name'  => $uuid . '.' . $ext,
                'extension'    => $ext,
                'mime_type'    => $mimes[$ext],
                'size'         => $faker->numberBetween(10_000, 52_428_800), // 10KB–50MB
                'storage_disk' => 'local',
                'storage_path' => 'projects/' . $project->project_code . '/' . $uuid . '.' . $ext,
                'uploaded_at'  => $faker->dateTimeBetween('-1 year', 'now'),
                'deleted_at'   => $faker->optional(0.05)->dateTimeBetween('-6 months', 'now'),
            ];

            if (count($chunk) === $chunkSize) {
                DB::table('documents')->insert($chunk);
                $chunk = [];

                // Progress setiap 10.000 records
                if ($i % 10_000 === 0) {
                    $this->command->info("  → {$i}/{$total} documents inserted...");
                }
            }
        }

        if (!empty($chunk)) {
            DB::table('documents')->insert($chunk);
        }

        $this->command->info('✅ 100.000 documents seeded.');
    }
}
