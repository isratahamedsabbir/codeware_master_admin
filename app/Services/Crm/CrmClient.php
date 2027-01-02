<?php

namespace App\Services\Crm;

use App\Support\Crm;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** The signed POST to the CRM's webhook address. */
class CrmClient
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function send(string $deliveryId, string $event, array $data): Response
    {
        $secret = Crm::secret();

        if (Crm::url() === '' || $secret === null) {
            throw new RuntimeException('The webhook URL or the signing secret is not set.');
        }

        $body = (string) json_encode([
            'delivery_id' => $deliveryId,
            'event' => $event,
            'occurred_at' => now()->toIso8601String(),
            'data' => $data,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $timestamp = (string) now()->getTimestamp();

        // No redirects: they would carry the data and signature somewhere the admin never entered.
        $request = Http::connectTimeout(5)->timeout(15)->withoutRedirecting()->acceptJson()->withHeaders([
            'X-Crm-Event' => $event,
            'X-Crm-Delivery' => $deliveryId,
            'X-Crm-Timestamp' => $timestamp,
            'X-Crm-Signature' => 'sha256='.hash_hmac('sha256', $timestamp.'.'.$body, $secret),
        ]);

        if (($token = Crm::accessToken()) !== null) {
            $request = $request->withToken($token);
        }

        return $request->withBody($body, 'application/json')->post(Crm::url());
    }
}
