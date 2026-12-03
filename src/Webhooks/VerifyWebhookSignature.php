<?php

namespace MsITXpress\Gateway\Webhooks;

use Closure;
use Illuminate\Http\Request;
use MsITXpress\Gateway\Gateway;
use Symfony\Component\HttpFoundation\Response;

/** Route middleware `msitxpress.webhook`: refuses a webhook not signed with your endpoint secret. */
class VerifyWebhookSignature
{
    public function __construct(private readonly Gateway $gateway) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->gateway->webhook()->verifyRequest($request), 403, 'Invalid signature.');

        return $next($request);
    }
}
