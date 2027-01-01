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
        Schema::table('registrations', function (Blueprint $table) {
            $table->string('ip_address', 45)->nullable()->after('user_id')->index();
            $table->timestamp('cancelled_at')->nullable()->after('ticket_email_sent_at')->index();
            $table->string('cancellation_reason', 255)->nullable()->after('cancelled_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropIndex(['ip_address']);
            $table->dropIndex(['cancelled_at']);
            $table->dropColumn(['ip_address', 'cancelled_at', 'cancellation_reason']);
        });
    }
};
