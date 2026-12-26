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
        Schema::table('events', function (Blueprint $table) {
            $table->string('gpx_disk', 20)->nullable()->after('poster_url');
            $table->string('gpx_path')->nullable()->after('gpx_disk');
            $table->string('gpx_name')->nullable()->after('gpx_path');
            $table->unsignedInteger('gpx_size')->nullable()->after('gpx_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['gpx_disk', 'gpx_path', 'gpx_name', 'gpx_size']);
        });
    }
};
