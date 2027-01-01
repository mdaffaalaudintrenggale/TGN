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
        Schema::table('registrations', function (Blueprint $table) {
            $table->string('payment_status', 20)->default('unpaid')->after('status')->index();
            $table->string('payment_method', 20)->nullable()->after('payment_status');
            $table->string('payment_reference', 100)->nullable()->after('payment_method');
            $table->string('payment_url', 500)->nullable()->after('payment_reference');
            $table->string('payment_proof_url', 500)->nullable()->after('payment_url');
            $table->timestamp('paid_at')->nullable()->after('payment_proof_url');
            $table->unsignedInteger('participant_number')->nullable()->after('paid_at');
            $table->timestamp('ticket_email_sent_at')->nullable()->after('participant_number');
            $table->unique(['event_id', 'participant_number']);
        });

        $confirmed = DB::table('registrations')
            ->whereIn('status', ['confirmed', 'attended'])
            ->orderBy('event_id')
            ->orderBy('id')
            ->get(['id', 'event_id', 'created_at', 'updated_at']);

        foreach ($confirmed->groupBy('event_id') as $rows) {
            $number = 0;

            foreach ($rows as $row) {
                $number++;

                DB::table('registrations')->where('id', $row->id)->update([
                    'payment_status' => 'paid',
                    'payment_method' => 'manual',
                    'paid_at' => $row->updated_at ?? $row->created_at,
                    'participant_number' => $number,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropUnique(['event_id', 'participant_number']);
            $table->dropColumn([
                'payment_status',
                'payment_method',
                'payment_reference',
                'payment_url',
                'payment_proof_url',
                'paid_at',
                'participant_number',
                'ticket_email_sent_at',
            ]);
        });
    }
};
