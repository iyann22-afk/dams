<?php
// database/migrations/2024_01_01_000004_create_document_logs_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('document_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents');
            $table->enum('action', ['upload', 'download', 'delete', 'rename']);
            $table->foreignId('actor_id')->constrained('users');
            $table->text('description')->nullable();
            $table->timestamp('created_at')->useCurrent();

            // Index untuk audit trail query
            $table->index('document_id');
            $table->index('actor_id');
            $table->index('action');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_logs');
    }
};
