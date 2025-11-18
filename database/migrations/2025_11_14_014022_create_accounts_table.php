<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique()->index();
            $table->string('name');
            $table->enum('account_type', ['ASSET', 'LIABILITY', 'EQUITY', 'REVENUE', 'EXPENSE'])->index();
            $table->foreignId('parent_id')->nullable()->constrained('accounts')->onDelete('set null');
            $table->unsignedTinyInteger('level')->default(1)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->string('sap_b1_code', 50)->nullable()->index();
            $table->timestamp('sap_b1_synced_at')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['account_type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
