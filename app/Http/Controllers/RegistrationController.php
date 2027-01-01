<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Models\Event;
use App\Models\Registration;
use App\Support\PaymentService;
use App\Support\QrCode;
use App\Support\RegistrationCode;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    public function __construct(
        private readonly RegistrationCode $registrationCode,
        private readonly PaymentService $payments,
    ) {}

    public function create(Request $request, string $slug): View|RedirectResponse
    {
        $event = $this->findPublishedEvent($slug);

        if (! $event->canRegister()) {
            return redirect()
                ->route('events.show', $event->slug)
                ->with('error', 'Pendaftaran event ini sedang tidak dibuka: '.strtolower($event->registrationStateLabel()).'.');
        }

        return view('registrations.create', compact('event'));
    }

    public function store(StoreRegistrationRequest $request, string $slug): RedirectResponse
    {
        $event = $this->findPublishedEvent($slug);

        $data = $request->validated();
        $member = $request->user();
        $userId = $member && ! $member->is_admin && strtolower(trim($member->email)) === $data['email']
            ? $member->id
            : null;

        if (! in_array($data['category'], $event->categoryOptions(), true)) {
            throw ValidationException::withMessages([
                'category' => 'Kategori lari yang dipilih tidak tersedia untuk event ini.',
            ]);
        }

        try {
            $registration = DB::transaction(function () use ($event, $data, $userId, $request): Registration {
                /** @var Event $locked */
                $locked = Event::query()
                    ->whereKey($event->id)
                    ->lockForUpdate()
                    ->withCount('activeRegistrations')
                    ->firstOrFail();

                if (! $locked->canRegister()) {
                    throw ValidationException::withMessages([
                        'event' => 'Pendaftaran belum bisa diproses: '.strtolower($locked->registrationStateLabel()).'.',
                    ]);
                }

                $emailAlreadyRegistered = Registration::query()
                    ->where('event_id', $locked->id)
                    ->whereRaw('lower(email) = ?', [$data['email']])
                    ->exists();

                if ($emailAlreadyRegistered) {
                    throw ValidationException::withMessages([
                        'email' => 'Email ini sudah terdaftar di event ini. Gunakan halaman tiket dengan kode Anda atau hubungi panitia.',
                    ]);
                }

                if ($locked->remainingSeats() <= 0) {
                    throw ValidationException::withMessages([
                        'event' => 'Kuota event ini sudah penuh. Pilih event lain atau hubungi panitia.',
                    ]);
                }

                return Registration::query()->create([
                    'event_id' => $locked->id,
                    'user_id' => $userId,
                    'ip_address' => $request->ip(),
                    'code' => $this->registrationCode->generate(),
                    'full_name' => $data['full_name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'gender' => $data['gender'],
                    'birth_date' => $data['birth_date'] ?? null,
                    'emergency_name' => $data['emergency_name'],
                    'emergency_phone' => $data['emergency_phone'],
                    'jersey_size' => $data['jersey_size'],
                    'category' => $data['category'],
                    'notes' => $data['notes'] ?? null,
                    'status' => Registration::STATUS_PENDING,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => 'Email ini sudah terdaftar di event ini. Gunakan halaman tiket dengan kode Anda atau hubungi panitia.',
            ]);
        }

        if ($event->price <= 0) {
            $registration = $this->payments->confirm($registration, 'free');

            return redirect()
                ->route('registrations.ticket', $registration->code)
                ->with('registered', true);
        }

        return redirect()
            ->route('payment.show', $registration->code)
            ->with('registered', true);
    }

    public function ticket(string $code): View
    {
        $registration = Registration::query()
            ->with('event')
            ->where('code', strtoupper(trim($code)))
            ->firstOrFail();

        $qrSvg = $registration->isPaid()
            ? QrCode::svg(route('registrations.ticket', $registration->code), 220)
            : null;

        return view('registrations.ticket', [
            'registration' => $registration,
            'qrSvg' => $qrSvg,
        ]);
    }

    private function findPublishedEvent(string $slug): Event
    {
        return Event::query()
            ->published()
            ->where('slug', $slug)
            ->withCount('activeRegistrations')
            ->firstOrFail();
    }
}
