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
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category')->default('Road Run');
            $table->text('excerpt');
            $table->longText('description');
            $table->jsonb('highlights')->nullable();
            $table->jsonb('rundown')->nullable();
            $table->jsonb('categories')->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->string('location');
            $table->string('city')->default('Bandung');
            $table->string('maps_url')->nullable();
            $table->string('distance_label')->default('5 km');
            $table->unsignedInteger('price')->default(0);
            $table->unsignedInteger('quota')->default(100);
            $table->string('poster_url')->nullable();
            $table->boolean('registration_open')->default(true);
            $table->string('status')->default('draft')->index();
            $table->boolean('featured')->default(false);
            $table->timestamps();

            $table->index(['status', 'starts_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
