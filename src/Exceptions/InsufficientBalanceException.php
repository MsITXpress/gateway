<?php

namespace MsITXpress\Gateway\Exceptions;

/** The wallet does not cover the request (402). Recharge from the portal. */
class InsufficientBalanceException extends GatewayException
{
    public function balance(): ?float
    {
        return isset($this->context['balance']) ? (float) $this->context['balance'] : null;
    }

    public function required(): ?float
    {
        return isset($this->context['required']) ? (float) $this->context['required'] : null;
    }
}
