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
            $table->foreignId('assigned_to')->nullable()->after('created_by');
            $table->timestamp('acknowledged_at')->nullable()->after('status');
        });

        DB::table('follow_up_tickets')
            ->whereNull('assigned_to')
            ->update(['assigned_to' => DB::raw('created_by')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('follow_up_tickets', function (Blueprint $table) {
            $table->dropColumn(['assigned_to', 'acknowledged_at']);
        });
    }
};
