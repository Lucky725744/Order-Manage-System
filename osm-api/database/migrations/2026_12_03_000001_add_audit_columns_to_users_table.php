<?php

use App\Database\Migrations\AddsAuditActorColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    use AddsAuditActorColumns;

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $this->addAuditActorColumns($table);
            $table->boolean('is_active')->default(true)->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $this->dropAuditActorColumns($table);
            $table->dropIndex(['is_active']);
            $table->dropColumn('is_active');
        });
    }
};
