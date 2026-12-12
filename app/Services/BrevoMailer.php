<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Envoi d'un e-mail avec une pièce jointe par l'API Brevo (utilisé par l'export des statistiques de Floppy là
 * et par la page Exporter). Lève une RuntimeException en cas d'échec : à l'appelant de l'intercepter.
 */
class BrevoMailer
{
    public function envoyer(string $toEmail, string $subject, string $html, string $filename, string $rawContent): void
    {
        $apiKey = config('services.brevo.api_key', env('BREVO_API_KEY'));
        $senderEmail = config('services.brevo.sender_email', env('BREVO_SENDER_EMAIL'));
        $senderName = config('services.brevo.sender_name', env('BREVO_SENDER_NAME'));

        if (!$apiKey || !$senderEmail) {
            throw new \RuntimeException('Clés Brevo manquantes (BREVO_API_KEY/BREVO_SENDER_EMAIL).');
        }

        $payload = [
            'sender' => [
                'email' => $senderEmail,
                'name' => $senderName ?: 'MDNI',
            ],
            'to' => [
                ['email' => $toEmail],
            ],
            'subject' => $subject,
            'htmlContent' => $html,
            'attachment' => [[
                'name' => $filename,
                'content' => base64_encode($rawContent),
            ]],
        ];

        $resp = Http::withHeaders([
            'api-key' => $apiKey,
            'accept' => 'application/json',
            'content-type' => 'application/json',
        ])->post('https://api.brevo.com/v3/smtp/email', $payload);

        if (!$resp->successful()) {
            $msg = 'Envoi Brevo échoué';
            try {
                $body = $resp->json();
                if (isset($body['message'])) {
                    $msg .= ' : '.$body['message'];
                }
            } catch (\Throwable $e) { /* ignore */
            }
            throw new \RuntimeException($msg);
        }
    }
}
