<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->timestamp('returned_at')->nullable()->index();
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('refund_amount', 12, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('returned_by');
            $table->dropColumn(['returned_at', 'refund_amount']);
        });
    }
};
