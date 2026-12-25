<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->restrictOnDelete();
            $table->foreignId('fund_account_id')->constrained('fund_accounts')->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->timestamps();
            $table->unique(['transaction_id', 'fund_account_id']);
        });

        Schema::table('weekly_report_items', function (Blueprint $table) {
            $table->json('source_allocations_snapshot')->nullable();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE expense_allocations ADD CONSTRAINT expense_allocations_amount_positive CHECK (amount > 0)');
        }
    }

    public function down(): void
    {
        Schema::table('weekly_report_items', function (Blueprint $table) {
            $table->dropColumn('source_allocations_snapshot');
        });
        Schema::dropIfExists('expense_allocations');
    }
};
