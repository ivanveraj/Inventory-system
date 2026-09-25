<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('history_sale_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('history_sale_id')->constrained('history_sales')->cascadeOnDelete();
            $table->string('payment_method');
            $table->double('amount');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('history_sale_payments');
    }
};
