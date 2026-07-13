<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payroll_monthly_data', function (Blueprint $table) {
            $table->id();
            $table->string('employeeId');
            $table->integer('month');
            $table->integer('year');
            $table->double('allowance')->default(0);
            $table->double('bonus')->default(0);
            $table->double('penalty')->default(0);
            $table->string('status')->default('unpaid');
            $table->timestamp('paidAt')->nullable();
            $table->timestamps();

            $table->unique(['employeeId', 'month', 'year']);
            $table->foreign('employeeId')->references('id')->on('employees')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payroll_monthly_data');
    }
};
