<?php

declare(strict_types=1);

namespace Frod;

use Exception;

final class FrodError extends Exception
{
    public ?int $status;
    public ?string $code;
    /** @var mixed */
    public $body;

    public function __construct(string $message, ?int $status = null, ?string $code = null, $body = null)
    {
        parent::__construct($message);
        $this->status = $status;
        $this->code = $code;
        $this->body = $body;
    }
}
