<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('follow_up_tickets', function (Blueprint $table) {
            $table->string('status')->default('Pending Acknowledgement')->change();
        });

        DB::table('follow_up_tickets')
            ->where('status', 'Pending')
            ->update(['status' => 'Pending Acknowledgement']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('follow_up_tickets')
            ->where('status', 'Pending Acknowledgement')
            ->update(['status' => 'Pending']);

        Schema::table('follow_up_tickets', function (Blueprint $table) {
            $table->string('status')->default('Pending')->change();
        });
    }
};
