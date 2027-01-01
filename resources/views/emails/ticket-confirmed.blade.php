<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $site['brand']['site_name'] }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f3f8;color:#15151b;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f3f8;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #e2ddea;">
                    <tr>
                        <td style="background:#15151b;padding:24px 28px;color:#ffffff;">
                            <p style="margin:0;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#c6b1ff;">{{ $site['brand']['site_name'] }}</p>
                            <h1 style="margin:10px 0 0;font-size:24px;line-height:1.25;color:#ffffff;">{{ $copy['ticket_heading'] }}</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 12px;font-size:15px;line-height:1.6;">{{ str_replace(':name', $registration->full_name, $copy['ticket_greeting']) }}</p>
                            <p style="margin:0 0 22px;font-size:15px;line-height:1.6;color:#3c362f;">{{ $copy['ticket_intro'] }}</p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e2ddea;border-radius:14px;margin-bottom:22px;">
                                <tr>
                                    <td style="padding:18px 20px;border-bottom:1px solid #e2ddea;">
                                        <p style="margin:0 0 4px;font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:#6b645a;">{{ $copy['ticket_event_label'] }}</p>
                                        <p style="margin:0;font-size:17px;font-weight:bold;color:#15151b;">{{ $event?->title }}</p>
                                        <p style="margin:6px 0 0;font-size:13px;color:#3c362f;">
                                            {{ $event?->starts_at?->locale('id')->translatedFormat('l, j F Y') }}, {{ $event?->starts_at?->format('H.i') }} WIB
                                        </p>
                                        <p style="margin:4px 0 0;font-size:13px;color:#3c362f;">{{ $event?->location }}{{ $event?->city ? ', '.$event->city : '' }}</p>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:0;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td width="50%" style="padding:16px 20px;border-right:1px solid #e2ddea;border-bottom:1px solid #e2ddea;">
                                                    <p style="margin:0 0 4px;font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:#6b645a;">{{ $copy['ticket_code_label'] }}</p>
                                                    <p style="margin:0;font-size:16px;font-weight:bold;letter-spacing:.06em;color:#15151b;">{{ $registration->code }}</p>
                                                </td>
                                                <td width="50%" style="padding:16px 20px;border-bottom:1px solid #e2ddea;">
                                                    <p style="margin:0 0 4px;font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:#6b645a;">{{ $copy['ticket_participant_label'] }}</p>
                                                    <p style="margin:0;font-size:22px;font-weight:bold;color:#15151b;">{{ $participantNumber }}</p>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td width="50%" style="padding:16px 20px;border-right:1px solid #e2ddea;">
                                                    <p style="margin:0 0 4px;font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:#6b645a;">{{ $copy['ticket_category_label'] }}</p>
                                                    <p style="margin:0;font-size:15px;font-weight:bold;color:#15151b;">{{ $registration->category ?? $event?->distance_label }}</p>
                                                </td>
                                                <td width="50%" style="padding:16px 20px;">
                                                    <p style="margin:0 0 4px;font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:#6b645a;">{{ $copy['ticket_schedule_label'] }}</p>
                                                    <p style="margin:0;font-size:15px;font-weight:bold;color:#15151b;">{{ $event?->starts_at?->format('j M Y, H.i') }} WIB</p>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:22px;">
                                <tr>
                                    <td align="center" style="padding:20px;background:#f4f3f8;border-radius:14px;">
                                        <img src="{{ $message->embedData($qrPng, 'tiket-'.$registration->code.'.png', 'image/png') }}" width="200" height="200" alt="QR tiket {{ $registration->code }}" style="display:block;width:200px;height:200px;background:#ffffff;border-radius:10px;padding:8px;">
                                        <p style="margin:12px 0 0;font-size:13px;color:#3c362f;">{{ $copy['ticket_qr_caption'] }}</p>
                                    </td>
                                </tr>
                            </table>

                            <h2 style="margin:0 0 8px;font-size:16px;color:#15151b;">{{ $copy['ticket_pickup_title'] }}</h2>
                            <p style="margin:0 0 4px;font-size:14px;line-height:1.6;color:#3c362f;">
                                <strong>{{ $copy['ticket_pickup_location_label'] }}:</strong> {{ $pickupLocation }}
                            </p>
                            <p style="margin:0 0 22px;font-size:14px;line-height:1.6;color:#3c362f;">{!! nl2br(e($pickupInfo)) !!}</p>

                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 8px;">
                                <tr>
                                    <td style="border-radius:999px;background:#15151b;">
                                        <a href="{{ $ticketUrl }}" style="display:inline-block;padding:13px 22px;font-size:14px;font-weight:bold;color:#ffffff;text-decoration:none;">{{ $copy['ticket_button'] }}</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0;font-size:12px;line-height:1.6;color:#6b645a;">
                                {{ $ticketUrl }}
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 28px;border-top:1px solid #e2ddea;font-size:12px;line-height:1.6;color:#6b645a;">
                            {{ str_replace(':site', $site['brand']['site_name'], $copy['ticket_footer']) }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
