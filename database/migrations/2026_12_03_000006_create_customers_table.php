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
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('customer_number')->unique();
            $table->string('name')->index();
            $table->string('email')->nullable()->index();
            $table->string('mobile', 20)->nullable()->index();
            $table->string('company_name')->nullable();
            $table->json('billing_address')->nullable();
            $table->json('shipping_address')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
            $this->addAuditActorColumns($table);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
