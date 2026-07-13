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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('default_salary', 10, 2)->default(25000); // VND per hour
            $table->unsignedInteger('allowed_late_minutes')->default(15);
            $table->string('theme_color', 20)->default('brand-600'); // Tailwind color key
            $table->time('shift_start_time')->default('08:00:00');
            $table->time('shift_end_time')->default('17:00:00');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
