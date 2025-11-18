<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->string('project_code', 50)->nullable()->index()->after('description');
            $table->decimal('total_debit', 15, 2)->default(0)->after('batch_number');
            $table->decimal('total_credit', 15, 2)->default(0)->after('total_debit');
            $table->boolean('is_balanced')->default(false)->after('total_credit');
            $table->integer('sap_b1_doc_entry')->nullable()->after('is_balanced');
            $table->timestamp('sap_b1_synced_at')->nullable()->after('sap_b1_doc_entry');
        });

        Schema::table('journal_entries', function (Blueprint $table) {
            $table->index('tx_num');
            $table->index('doc_num');
            $table->index('posting_date');
            $table->index('entry_date');
            $table->index('status');
            $table->index('batch_number');
            $table->index(['posting_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropIndex(['posting_date', 'status']);
            $table->dropIndex(['batch_number']);
            $table->dropIndex(['status']);
            $table->dropIndex(['entry_date']);
            $table->dropIndex(['posting_date']);
            $table->dropIndex(['doc_num']);
            $table->dropIndex(['tx_num']);
            $table->dropIndex(['project_code']);

            $table->dropColumn([
                'project_code',
                'total_debit',
                'total_credit',
                'is_balanced',
                'sap_b1_doc_entry',
                'sap_b1_synced_at',
            ]);
        });
    }
};
