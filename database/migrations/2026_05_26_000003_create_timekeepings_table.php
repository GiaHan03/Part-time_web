<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timekeepings', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('employeeId');
            $table->dateTime('checkInTime');
            $table->dateTime('checkOutTime')->nullable();
            $table->double('actualHours')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('employeeId')->references('id')->on('employees')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timekeepings');
    }
};
