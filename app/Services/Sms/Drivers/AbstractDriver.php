<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\Contracts\SmsDriver;
use Illuminate\Http\Request;

abstract class AbstractDriver implements SmsDriver
{
    public function parseInbound(Request $request): ?array
    {
        return null;
    }

    public function configSchema(): array
    {
        return [];
    }
}
