<?php
// database/migrations/2024_01_01_000003_create_documents_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects');
            $table->foreignId('uploader_id')->constrained('users');
            $table->string('original_name');
            $table->string('stored_name');
            $table->string('extension', 10);
            $table->string('mime_type');
            $table->bigInteger('size');
            $table->string('storage_disk')->default('local');
            $table->text('storage_path');
            $table->timestamp('uploaded_at')->useCurrent();
            $table->timestamp('deleted_at')->nullable(); // soft delete manual

            // Index untuk query cepat
            $table->index('project_id');
            $table->index('uploader_id');
            $table->index('extension');
            $table->index('deleted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
