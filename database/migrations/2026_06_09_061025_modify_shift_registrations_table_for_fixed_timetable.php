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
        Schema::table('shift_registrations', function (Blueprint $table) {
            $table->dropForeign(['shift_id']);
            $table->dropColumn('shift_id');
            $table->date('date')->after('id');
            $table->string('startTime')->after('date');
            $table->string('endTime')->after('startTime');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shift_registrations', function (Blueprint $table) {
            $table->string('shift_id')->after('id');
            $table->foreign('shift_id')->references('id')->on('shifts')->onDelete('cascade');
            $table->dropColumn(['date', 'startTime', 'endTime']);
        });
    }
};
