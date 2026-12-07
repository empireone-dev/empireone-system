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
        Schema::create('follow_up_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_id')->nullable()->unique();
            $table->foreignId('requestor_id')->constrained('users');
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('category_id')->constrained();
            $table->foreignId('site_id')->constrained();
            $table->string('department');
            $table->string('isUrgent');
            $table->string('station');
            $table->dateTime('start');
            $table->dateTime('end');
            $table->longText('details');
            $table->text('follow_up_reason');
            $table->json('attachments');
            $table->string('status')->default('Pending');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('follow_up_tickets');
    }
};
