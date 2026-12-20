<?php

namespace App\Integrations;

use Illuminate\Support\Facades\Log;

/** Fake drivers write what they were asked to do to storage/logs/integrations.log. */
class IntegrationLog
{
    public static function write(string $driver, string $message, array $context = []): void
    {
        Log::channel('integrations')->info("[$driver] $message", $context);
    }
}
