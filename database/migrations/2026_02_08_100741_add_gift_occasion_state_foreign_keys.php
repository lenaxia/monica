<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Adds foreign key constraints from gifts table to gift_occasions and gift_states.
     * This migration runs after those tables have been created.
     */
    public function up(): void
    {
        Schema::table('gifts', function (Blueprint $table) {
            $table->foreign('gift_occasion_id')
                ->references('id')
                ->on('gift_occasions')
                ->onDelete('set null');

            $table->foreign('gift_state_id')
                ->references('id')
                ->on('gift_states')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gifts', function (Blueprint $table) {
            $table->dropForeign(['gift_occasion_id']);
            $table->dropForeign(['gift_state_id']);
        });
    }
};
