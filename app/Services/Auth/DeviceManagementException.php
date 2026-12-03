<?php

namespace App\Services\Auth;

use RuntimeException;

class DeviceManagementException extends RuntimeException
{
    public function __construct(string $message, private readonly int $httpStatus)
    {
        parent::__construct($message);
    }

    public function statusCode(): int
    {
        return $this->httpStatus;
    }
}

// Preserve Zero-Downtime compatibility when callers catch or reference App\Services\DeviceManagementException.
if (! class_exists(\App\Services\DeviceManagementException::class, false)) {
    class_alias(DeviceManagementException::class, \App\Services\DeviceManagementException::class);
}
