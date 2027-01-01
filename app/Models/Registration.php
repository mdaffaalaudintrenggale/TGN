<?php

namespace App\Models;

use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'event_id', 'user_id', 'ip_address', 'code', 'full_name', 'email', 'phone', 'gender', 'birth_date',
    'emergency_name', 'emergency_phone', 'jersey_size', 'category', 'notes', 'status',
    'payment_status', 'payment_method', 'payment_reference', 'payment_url', 'payment_proof_url',
    'paid_at', 'participant_number', 'ticket_email_sent_at', 'cancelled_at', 'cancellation_reason',
])]
class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_ATTENDED = 'attended';

    public const ACTIVE_STATUSES = [self::STATUS_PENDING, self::STATUS_CONFIRMED, self::STATUS_ATTENDED];

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_REVIEW = 'review';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_FAILED = 'failed';

    /**
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_PENDING => 'Menunggu konfirmasi',
            self::STATUS_CONFIRMED => 'Terkonfirmasi',
            self::STATUS_ATTENDED => 'Sudah hadir',
            self::STATUS_CANCELLED => 'Dibatalkan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function paymentStatusLabels(): array
    {
        return [
            self::PAYMENT_UNPAID => 'Belum dibayar',
            self::PAYMENT_REVIEW => 'Menunggu verifikasi',
            self::PAYMENT_PAID => 'Sudah dibayar',
            self::PAYMENT_FAILED => 'Pembayaran gagal',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function paymentMethodLabels(): array
    {
        return [
            'qris' => 'QRIS',
            'bank_transfer' => 'Transfer bank',
            'midtrans' => 'Midtrans',
            'free' => 'Gratis',
            'manual' => 'Verifikasi manual',
        ];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'user_id' => 'integer',
            'participant_number' => 'integer',
            'paid_at' => 'datetime',
            'ticket_email_sent_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? 'Menunggu konfirmasi';
    }

    public function paymentStatusLabel(): string
    {
        return self::paymentStatusLabels()[$this->payment_status ?? self::PAYMENT_UNPAID] ?? 'Belum dibayar';
    }

    public function paymentMethodLabel(): string
    {
        if (! $this->payment_method) {
            return '-';
        }

        return self::paymentMethodLabels()[$this->payment_method] ?? $this->payment_method;
    }

    public function isPaid(): bool
    {
        return $this->payment_status === self::PAYMENT_PAID;
    }

    public function isAwaitingPayment(): bool
    {
        return $this->isActive()
            && ! $this->isPaid()
            && $this->event !== null
            && $this->event->price > 0;
    }

    public function participantNumberLabel(): ?string
    {
        if ($this->participant_number === null) {
            return null;
        }

        return str_pad((string) $this->participant_number, 4, '0', STR_PAD_LEFT);
    }
}
