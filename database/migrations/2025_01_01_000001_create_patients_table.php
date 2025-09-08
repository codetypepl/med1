<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('patient_id', 50)->unique();
            $table->string('name', 100);
            $table->string('surname', 100);
            $table->enum('sex', ['m', 'f', 'other']);
            $table->date('birth_date');
            $table->timestamps();
            
            $table->index(['name', 'surname'], 'idx_patients_full_name');
            $table->index('birth_date', 'idx_patients_birth_date');
            $table->index('patient_id', 'idx_patients_external_id');
            $table->index(['name', 'surname', 'birth_date'], 'idx_patients_auth');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};