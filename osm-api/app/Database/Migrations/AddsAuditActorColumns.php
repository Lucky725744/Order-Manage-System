<?php

namespace App\Database\Migrations;

use Illuminate\Database\Schema\Blueprint;

trait AddsAuditActorColumns
{
    protected function addAuditActorColumns(Blueprint $table): void
    {
        $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
        $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
    }

    protected function dropAuditActorColumns(Blueprint $table): void
    {
        $table->dropConstrainedForeignId('created_by');
        $table->dropConstrainedForeignId('updated_by');
        $table->dropConstrainedForeignId('deleted_by');
    }
}
