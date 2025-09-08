<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                  ->constrained('orders')
                  ->onDelete('cascade');
            $table->string('test_name', 200);
            $table->text('test_value');
            $table->string('test_reference', 500)->nullable();
            $table->string('unit', 50)->nullable();
            $table->enum('status', ['normal', 'abnormal', 'critical', 'pending'])
                  ->default('normal');
            $table->timestamp('performed_at')->default(now());
            $table->timestamps();
            
            $table->index('order_id', 'idx_test_results_order');
            $table->index('test_name', 'idx_test_results_name');
            $table->index(['order_id', 'test_name'], 'idx_test_results_order_name');
            $table->index('performed_at', 'idx_test_results_performed');
            $table->index('status', 'idx_test_results_status');
            $table->index(['order_id', 'status'], 'idx_test_results_order_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_results');
    }
};