<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->restrictOnDelete();
            $table->string('file_name');
            $table->string('file_path')->unique();
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['transaction_id', 'created_at']);
        });

        Schema::create('legacy_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->date('report_date')->unique();
            $table->decimal('difference', 18, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('automation_runs', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 30);
            $table->string('status', 20);
            $table->string('archive_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['kind', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_runs');
        Schema::dropIfExists('legacy_reconciliations');
        Schema::dropIfExists('transaction_attachments');
    }
};
