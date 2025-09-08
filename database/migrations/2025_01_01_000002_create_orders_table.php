<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')
                  ->constrained('patients')
                  ->onDelete('cascade');
            $table->string('order_id', 50);
            $table->date('order_date')->default(now());
            $table->enum('status', ['pending', 'completed', 'cancelled'])
                  ->default('completed');
            $table->timestamps();
            
            $table->unique(['patient_id', 'order_id'], 'unique_patient_order');
            $table->index('patient_id', 'idx_orders_patient');
            $table->index('order_id', 'idx_orders_external_id');
            $table->index('order_date', 'idx_orders_date');
            $table->index(['patient_id', 'order_date'], 'idx_orders_patient_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};