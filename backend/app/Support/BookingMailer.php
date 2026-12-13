<?php

namespace App\Support;

use App\Models\EmailLog;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class BookingMailer
{
    /**
     * Dispatch a rendered Mailable via Google Apps Script HTTPS webhook when
     * configured, or Laravel's default mailer otherwise, and record EmailLog.
     */
    public static function send(
        Mailable $mailable,
        int $bookingId,
        string $recipient,
        string $subject,
        array $context = []
    ): void {
        $status = 'sent';

        try {
            $webhookUrl = trim((string) config('services.google_apps_script_mail.webhook_url'));

            if ($webhookUrl !== '') {
                self::sendViaGoogleAppsScript($webhookUrl, $mailable, $recipient, $subject);
            } else {
                Mail::to($recipient)->send($mailable);
            }
        } catch (\Throwable $e) {
            $status = 'failed';
            Log::error('Email dispatch failed', array_merge($context, [
                'booking_id' => $bookingId,
                'recipient' => $recipient,
                'subject' => $subject,
                'error' => $e->getMessage(),
            ]));
        }

        EmailLog::create([
            'booking_id' => $bookingId,
            'sent_to' => $recipient,
            'subject' => $subject,
            'status' => $status,
            'sent_at' => now(),
        ]);
    }

    /**
     * Post rendered HTML email payload over HTTPS to the configured Apps Script relay.
     */
    private static function sendViaGoogleAppsScript(
        string $webhookUrl,
        Mailable $mailable,
        string $recipient,
        string $subject
    ): void {
        $htmlBody = $mailable->render();
        $textBody = trim(preg_replace(
            '/\s+/',
            ' ',
            html_entity_decode(strip_tags($htmlBody), ENT_QUOTES | ENT_HTML5, 'UTF-8')
        ));

        $response = Http::timeout(15)
            ->asJson()
            ->post($webhookUrl, [
                'token' => (string) config('services.google_apps_script_mail.token', ''),
                'to' => $recipient,
                'subject' => $subject,
                'htmlBody' => $htmlBody,
                'textBody' => $textBody !== '' ? $textBody : $subject,
                'senderName' => (string) config('mail.from.name', config('app.name', 'Car Rental')),
            ]);

        $payload = $response->json();

        if (! $response->successful() || ! is_array($payload) || ($payload['ok'] ?? false) !== true) {
            $errorDetail = is_array($payload) && ! empty($payload['error'])
                ? (string) $payload['error']
                : ('HTTP ' . $response->status() . ': ' . mb_substr(trim($response->body()), 0, 200));

            throw new RuntimeException('Google Apps Script mail relay error: ' . $errorDetail);
        }
    }
}
