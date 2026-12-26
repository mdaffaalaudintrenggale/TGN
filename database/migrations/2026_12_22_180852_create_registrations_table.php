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
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20)->unique();
            $table->string('full_name');
            $table->string('email');
            $table->string('phone', 30);
            $table->string('gender', 20)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('emergency_name');
            $table->string('emergency_phone', 30);
            $table->string('jersey_size', 10)->nullable();
            $table->string('category', 50)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamps();

            $table->unique(['event_id', 'email']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
