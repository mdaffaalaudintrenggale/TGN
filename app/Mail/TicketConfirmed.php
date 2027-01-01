<?php

namespace App\Mail;

use App\Models\Registration;
use App\Support\QrCode;
use App\Support\SiteSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketConfirmed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Registration $registration) {}

    public function envelope(): Envelope
    {
        $copy = SiteSettings::all()['copy']['email'] ?? SiteSettings::copyDefaults()['email'];
        $eventTitle = $this->registration->event?->title ?? '';

        return new Envelope(
            subject: str_replace(':event', $eventTitle, (string) ($copy['ticket_subject'] ?? 'Tiket :event Anda sudah aktif')),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ticket-confirmed',
            with: $this->viewData(),
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $qrPng = QrCode::png($this->ticketUrl(), 6);

        return [
            Attachment::fromData(fn (): string => $qrPng, 'tiket-'.$this->registration->code.'.png')
                ->withMime('image/png'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function viewData(): array
    {
        $site = SiteSettings::all();
        $registration = $this->registration->loadMissing('event');
        $event = $registration->event;
        $regCopy = $site['copy']['registration'] ?? [];
        $emailCopy = $site['copy']['email'] ?? [];
        $ticketUrl = $this->ticketUrl();

        return [
            'registration' => $registration,
            'event' => $event,
            'site' => $site,
            'copy' => $emailCopy,
            'regCopy' => $regCopy,
            'ticketUrl' => $ticketUrl,
            'participantNumber' => $registration->participantNumberLabel() ?? '-',
            'pickupLocation' => $event?->pickupLocation() ?? '',
            'pickupInfo' => filled($event?->pickup_info)
                ? (string) $event->pickup_info
                : (string) ($regCopy['ticket_pickup_fallback'] ?? ''),
            'qrPng' => QrCode::png($ticketUrl, 6),
        ];
    }

    private function ticketUrl(): string
    {
        return route('registrations.ticket', $this->registration->code);
    }
}
