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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku')->unique();
            $table->string('name')->index();
            $table->string('image_path')->nullable();
            $table->text('description')->nullable();
            $table->decimal('unit_price', 12, 2);
            $table->char('currency', 3)->default('INR');
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
            $this->addAuditActorColumns($table);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
