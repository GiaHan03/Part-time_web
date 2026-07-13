<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('employeeId');
            $table->date('date');
            $table->string('startTime');
            $table->string('endTime');
            $table->string('status')->default('Scheduled');
            $table->timestamps();

            $table->foreign('employeeId')->references('id')->on('employees')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
