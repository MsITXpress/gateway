<?php

namespace MsITXpress\Gateway\Exceptions;

/** Ms IT Xpress or the upstream provider failed (5xx). Nothing was charged on a 503. */
class ServerException extends GatewayException {}
