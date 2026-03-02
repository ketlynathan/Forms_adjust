<?php

namespace Src\Exceptions;

use Exception;

class ApiException extends Exception
{
    private $response;

    public function __construct(
        string $message,
        int $code = 0,
        $response = null
    ) {
        parent::__construct($message, $code);
        $this->response = $response;
    }

    public function getResponse()
    {
        return $this->response;
    }
}
