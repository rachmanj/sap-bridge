<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_entry_lines', function (Blueprint $table) {
            if (!Schema::hasColumn('journal_entry_lines', 'line_number')) {
                $table->unsignedTinyInteger('line_number')->default(1)->after('account_id');
            }
            if (!Schema::hasColumn('journal_entry_lines', 'fc_currency_code')) {
                $table->string('fc_currency_code', 3)->nullable()->after('fc_credit_amount');
            }
        });

        $this->addIndexIfNotExists('journal_entry_lines', 'account_id', 'journal_entry_lines_account_id_index');
        $this->addIndexIfNotExists('journal_entry_lines', 'unit_no', 'journal_entry_lines_unit_no_index');
        $this->addIndexIfNotExists('journal_entry_lines', 'project_code', 'journal_entry_lines_project_code_index');
        $this->addIndexIfNotExists('journal_entry_lines', 'department_name', 'journal_entry_lines_department_name_index');

        $this->addForeignKeyIfNotExists();
    }

    protected function addIndexIfNotExists(string $table, string $column, string $indexName): void
    {
        $exists = DB::select(
            "SELECT COUNT(*) as count FROM information_schema.statistics 
             WHERE table_schema = ? AND table_name = ? AND index_name = ?",
            [DB::getDatabaseName(), $table, $indexName]
        );

        if ($exists[0]->count == 0) {
            Schema::table($table, function (Blueprint $table) use ($column) {
                $table->index($column);
            });
        }
    }

    protected function addForeignKeyIfNotExists(): void
    {
        $exists = DB::select(
            "SELECT COUNT(*) as count FROM information_schema.key_column_usage 
             WHERE table_schema = ? AND table_name = ? AND constraint_name = ?",
            [DB::getDatabaseName(), 'journal_entry_lines', 'journal_entry_lines_account_id_foreign']
        );

        if ($exists[0]->count == 0) {
            Schema::table('journal_entry_lines', function (Blueprint $table) {
                $table->foreign('account_id')->references('id')->on('accounts')->onDelete('restrict');
            });
        }
    }

    public function down(): void
    {
        $this->dropForeignKeyIfExists();

        $this->dropIndexIfExists('journal_entry_lines', 'department_name', 'journal_entry_lines_department_name_index');
        $this->dropIndexIfExists('journal_entry_lines', 'project_code', 'journal_entry_lines_project_code_index');
        $this->dropIndexIfExists('journal_entry_lines', 'unit_no', 'journal_entry_lines_unit_no_index');
        $this->dropIndexIfExists('journal_entry_lines', 'account_id', 'journal_entry_lines_account_id_index');

        Schema::table('journal_entry_lines', function (Blueprint $table) {
            if (Schema::hasColumn('journal_entry_lines', 'line_number')) {
                $table->dropColumn('line_number');
            }
            if (Schema::hasColumn('journal_entry_lines', 'fc_currency_code')) {
                $table->dropColumn('fc_currency_code');
            }
        });
    }

    protected function dropIndexIfExists(string $table, string $column, string $indexName): void
    {
        $exists = DB::select(
            "SELECT COUNT(*) as count FROM information_schema.statistics 
             WHERE table_schema = ? AND table_name = ? AND index_name = ?",
            [DB::getDatabaseName(), $table, $indexName]
        );

        if ($exists[0]->count > 0) {
            Schema::table($table, function (Blueprint $table) use ($column) {
                $table->dropIndex([$column]);
            });
        }
    }

    protected function dropForeignKeyIfExists(): void
    {
        $exists = DB::select(
            "SELECT COUNT(*) as count FROM information_schema.key_column_usage 
             WHERE table_schema = ? AND table_name = ? AND constraint_name = ?",
            [DB::getDatabaseName(), 'journal_entry_lines', 'journal_entry_lines_account_id_foreign']
        );

        if ($exists[0]->count > 0) {
            Schema::table('journal_entry_lines', function (Blueprint $table) {
                $table->dropForeign(['account_id']);
            });
        }
    }
};
