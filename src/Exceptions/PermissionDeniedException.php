<?php

namespace MsITXpress\Gateway\Exceptions;

/** The account is suspended, the service is not active on it, or the action is not allowed (403). */
class PermissionDeniedException extends GatewayException {}
