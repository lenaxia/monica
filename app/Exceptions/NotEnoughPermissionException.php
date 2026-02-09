<?php

namespace App\Exceptions;

use Exception;
use Symfony\Component\HttpFoundation\Response;

class NotEnoughPermissionException extends Exception
{
    /**
     * The HTTP status code for this exception.
     */
    public $code = Response::HTTP_FORBIDDEN;
}
