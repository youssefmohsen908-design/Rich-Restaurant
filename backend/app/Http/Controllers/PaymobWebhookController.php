<?php

namespace App\Http\Controllers;

use App\Services\OrderService;
use App\Services\PaymobService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Paymob "Transaction processed callback" (server to server). This is the ONLY thing that marks a card order paid:
 * the browser coming back from Paymob proves nothing. Anyone can call this URL, so the HMAC is checked first.
 */
class PaymobWebhookController extends Controller
{
    public function __invoke(Request $request, PaymobService $paymob, OrderService $orders): Response
    {
        abort_if(strlen($request->getContent()) > 65536, 413);
        $payload = $request->json()->all();
        $obj = $payload['obj'] ?? null;

        // Other callback kinds (e.g. saved-card tokens) are acknowledged and ignored.
        if (($payload['type'] ?? null) !== 'TRANSACTION' || ! is_array($obj)) {
            return response('ignored', 200);
        }

        $signature = $request->query('hmac');
        if (! $paymob->hmacValid($obj, is_string($signature) ? $signature : null)) {
            logger()->warning('Paymob callback with invalid signature', ['ip' => $request->ip()]);

            return response('invalid signature', 401);
        }

        // Unknown orders are acknowledged too (Paymob would otherwise retry forever); real errors throw => 500 => Paymob retries.
        $orders->applyGatewayResult($obj);

        return response('ok', 200);
    }
}
