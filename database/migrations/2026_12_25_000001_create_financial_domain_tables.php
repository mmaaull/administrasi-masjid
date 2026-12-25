<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->enum('type', ['income', 'expense']);
            $table->string('report_group', 30);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('fund_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->enum('type', ['cash', 'bank', 'clearing', 'other']);
            $table->string('bank_name', 100)->nullable();
            $table->string('account_number', 100)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('cash_denominations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->json('denominations');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('opening_balances', function (Blueprint $table) {
            $table->id();
            $table->dateTime('effective_at')->unique();
            $table->decimal('amount', 18, 2);
            $table->text('description')->nullable();
            $table->timestamps();
        });
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value');
            $table->timestamps();
        });
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_code', 50)->unique();
            $table->dateTime('transaction_at');
            $table->enum('type', ['income', 'expense']);
            $table->foreignId('category_id')->constrained('transaction_categories')->restrictOnDelete();
            $table->string('report_group', 30);
            $table->foreignId('source_account_id')->nullable()->constrained('fund_accounts')->restrictOnDelete();
            $table->foreignId('destination_account_id')->nullable()->constrained('fund_accounts')->restrictOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->restrictOnDelete();
            $table->string('title');
            $table->decimal('amount', 18, 2);
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'cancelled'])->default('active');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();
            $table->index(['status', 'transaction_at']);
            $table->index(['type', 'status', 'transaction_at']);
        });
        Schema::create('weekly_reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_code', 50)->unique();
            $table->date('report_date')->unique();
            $table->dateTime('period_start_at');
            $table->dateTime('period_end_at');
            $table->boolean('needs_revision')->default(false);
            $table->timestamps();
        });
        Schema::create('weekly_report_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('weekly_report_id')->constrained('weekly_reports')->restrictOnDelete();
            $table->unsignedInteger('version_number');
            $table->dateTime('counted_at')->nullable();
            foreach (['opening_book_balance', 'friday_income', 'activity_income', 'qris_income', 'other_income', 'total_infaq', 'total_income', 'total_expense', 'outside_cash', 'total_cash', 'total_bank_balance', 'actual_balance', 'closing_book_balance', 'difference'] as $field) {
                $table->decimal($field, 18, 2)->nullable();
            }
            $table->text('discrepancy_notes')->nullable();
            $table->text('revision_reason')->nullable();
            $table->enum('status', ['draft', 'final', 'superseded'])->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
            $table->unique(['weekly_report_id', 'version_number']);
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE weekly_report_versions ADD COLUMN active_final_report_id BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN status = 'final' THEN weekly_report_id ELSE NULL END) STORED, ADD UNIQUE KEY weekly_report_versions_one_final (active_final_report_id)");
        }
        Schema::create('weekly_report_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('weekly_report_version_id')->constrained('weekly_report_versions')->restrictOnDelete();
            $table->foreignId('transaction_id')->constrained('transactions')->restrictOnDelete();
            $table->dateTime('transaction_at');
            $table->string('transaction_type', 20);
            $table->string('category_name', 100)->nullable();
            $table->string('report_group', 30)->nullable();
            $table->string('title');
            $table->decimal('amount', 18, 2);
            $table->string('source_account_name', 100)->nullable();
            $table->string('destination_account_name', 100)->nullable();
            $table->string('payment_method_name', 100)->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['weekly_report_version_id', 'transaction_id'], 'weekly_item_transaction_unique');
        });
        Schema::create('cash_counts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('weekly_report_version_id')->constrained('weekly_report_versions')->restrictOnDelete();
            $table->foreignId('cash_denomination_id')->constrained('cash_denominations')->restrictOnDelete();
            $table->string('denomination_name', 100);
            $table->json('denominations_snapshot');
            $table->decimal('amount', 18, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['weekly_report_version_id', 'cash_denomination_id'], 'cash_count_group_unique');
        });
        Schema::create('bank_counts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('weekly_report_version_id')->constrained('weekly_report_versions')->restrictOnDelete();
            $table->foreignId('fund_account_id')->constrained('fund_accounts')->restrictOnDelete();
            $table->string('account_name', 100);
            $table->decimal('recorded_balance', 18, 2)->nullable();
            $table->decimal('adjusted_balance', 18, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['weekly_report_version_id', 'fund_account_id'], 'bank_count_account_unique');
        });
        Schema::create('bank_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_count_id')->constrained('bank_counts')->restrictOnDelete();
            $table->enum('type', ['addition', 'deduction']);
            $table->decimal('amount', 18, 2);
            $table->text('description');
            $table->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 50);
            $table->string('auditable_type', 100);
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('description')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['auditable_type', 'auditable_id', 'created_at'], 'audit_subject_lookup');
            $table->index(['user_id', 'created_at']);
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE transactions ADD CONSTRAINT transactions_amount_positive CHECK (amount > 0)');
            DB::statement('ALTER TABLE bank_adjustments ADD CONSTRAINT bank_adjustments_amount_positive CHECK (amount > 0)');
            DB::statement('ALTER TABLE cash_counts ADD CONSTRAINT cash_counts_amount_nonnegative CHECK (amount >= 0)');
            DB::statement('ALTER TABLE weekly_reports ADD CONSTRAINT weekly_reports_period_order CHECK (period_start_at < period_end_at)');
        }
    }

    public function down(): void
    {
        foreach (['audit_logs', 'bank_adjustments', 'bank_counts', 'cash_counts', 'weekly_report_items', 'weekly_report_versions', 'weekly_reports', 'transactions', 'settings', 'opening_balances', 'cash_denominations', 'payment_methods', 'fund_accounts', 'transaction_categories'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
