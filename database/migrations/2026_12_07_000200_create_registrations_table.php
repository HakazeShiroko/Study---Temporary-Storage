<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            // Deleting an event removes its registrations: an event that no longer exists
            // cannot keep registrations that point at it.
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('email', 254);
            $table->enum('attendance_mode', ['in_person', 'online']);
            $table->timestamps();

            // One place per person per event, enforced by the database, not only by the form.
            $table->unique(['event_id', 'email']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
