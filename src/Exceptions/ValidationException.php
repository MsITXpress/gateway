<?php

namespace MsITXpress\Gateway\Exceptions;

/** The API rejected the input (422). */
class ValidationException extends GatewayException
{
    /** @return array<string, list<string>> field => messages */
    public function errors(): array
    {
        return (array) ($this->context['errors'] ?? []);
    }
}
