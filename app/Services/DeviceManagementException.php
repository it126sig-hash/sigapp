<?php

namespace App\Services;

/**
 * Backward compatibility shim (class alias).
 * Canonical class: App\Services\Auth\DeviceManagementException
 */
if (! class_exists(DeviceManagementException::class, false)) {
    class_exists(\App\Services\Auth\DeviceManagementException::class);

    if (! class_exists(DeviceManagementException::class, false)) {
        class_alias(\App\Services\Auth\DeviceManagementException::class, DeviceManagementException::class);
    }
}
