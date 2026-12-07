<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function shouldRun(): bool
    {
        return ! Schema::hasColumn('h_r_incident_reports', 'manager_tl_name');
    }

    public function up(): void
    {
        Schema::table('h_r_incident_reports', function (Blueprint $table) {
            $table->string('manager_tl_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('h_r_incident_reports', function (Blueprint $table) {
            $table->dropColumn('manager_tl_name');
        });
    }
};
