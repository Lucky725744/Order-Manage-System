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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('order_date')->index();
            $table->string('status', 24)->default('draft');
            $table->string('priority', 16)->default('normal');
            $table->char('currency', 3)->default('INR');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->json('customer_snapshot')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $this->addAuditActorColumns($table);
            $table->index(['status', 'order_date', 'id'], 'orders_status_date_id_index');
            $table->index(['priority', 'order_date', 'id'], 'orders_priority_date_id_index');
            $table->index(['customer_id', 'order_date', 'id'], 'orders_customer_date_id_index');
            $table->index(['assigned_to', 'status', 'order_date', 'id'], 'orders_assignee_status_date_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
