<?php

namespace MsITXpress\Gateway\Exceptions;

/** Too many requests, or the daily limit for a service is reached (429). */
class RateLimitException extends GatewayException {}
