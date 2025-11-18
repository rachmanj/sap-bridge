<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasData = DB::table('journal_entries')->exists();
        $maxId = $hasData ? (int) DB::table('journal_entries')->max('id') : 0;
        $nextId = $maxId > 0 ? $maxId + 1 : 1;

        if (!$this->hasPrimaryKey()) {
            DB::statement("ALTER TABLE `journal_entries` ADD PRIMARY KEY (`id`)");
        }

        DB::statement("ALTER TABLE `journal_entries` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT");

        if ($hasData) {
            DB::statement("ALTER TABLE `journal_entries` AUTO_INCREMENT = " . $nextId);
        }
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `journal_entries` MODIFY `id` BIGINT UNSIGNED NOT NULL");
        
        if ($this->hasPrimaryKey()) {
            DB::statement("ALTER TABLE `journal_entries` DROP PRIMARY KEY");
        }
    }

    protected function hasPrimaryKey(): bool
    {
        $result = DB::select(
            "SELECT COUNT(*) as count FROM information_schema.table_constraints 
             WHERE table_schema = ? AND table_name = ? AND constraint_type = 'PRIMARY KEY'",
            [DB::getDatabaseName(), 'journal_entries']
        );

        return $result[0]->count > 0;
    }
};
