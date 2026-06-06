<?php

namespace App\Services\Sms;

use App\Models\SmsGateway;
use App\Models\User;
use App\Services\Sms\Contracts\SmsDriver;
use App\Services\Sms\Drivers\BroadnetDriver;
use App\Services\Sms\Drivers\BulkSmsDriver;
use App\Services\Sms\Drivers\ClickatellDriver;
use App\Services\Sms\Drivers\GenericHttpDriver;
use App\Services\Sms\Drivers\InfobipDriver;
use App\Services\Sms\Drivers\LogDriver;
use App\Services\Sms\Drivers\MessageBirdDriver;
use App\Services\Sms\Drivers\Msg91Driver;
use App\Services\Sms\Drivers\PlivoDriver;
use App\Services\Sms\Drivers\SignalWireDriver;
use App\Services\Sms\Drivers\SinchDriver;
use App\Services\Sms\Drivers\TelnyxDriver;
use App\Services\Sms\Drivers\TwilioDriver;
use App\Services\Sms\Drivers\VonageDriver;

class GatewayManager
{
    /** @var array<string, class-string<SmsDriver>> */
    protected array $drivers = [
        'log' => LogDriver::class,
        'generic_http' => GenericHttpDriver::class,
        'twilio' => TwilioDriver::class,
        'vonage' => VonageDriver::class,
        'plivo' => PlivoDriver::class,
        'infobip' => InfobipDriver::class,
        'messagebird' => MessageBirdDriver::class,
        'telnyx' => TelnyxDriver::class,
        'signalwire' => SignalWireDriver::class,
        'sinch' => SinchDriver::class,
        'bulksms' => BulkSmsDriver::class,
        'msg91' => Msg91Driver::class,
        'clickatell' => ClickatellDriver::class,
        'broadnet' => BroadnetDriver::class,
        // New providers register here (or via a service-provider extend()).
    ];

    /** @var array<string, SmsDriver> */
    protected array $resolved = [];

    public function register(string $key, string $class): void
    {
        $this->drivers[$key] = $class;
    }

    /** Available drivers for the admin UI (key => label). */
    public function available(): array
    {
        $out = [];
        foreach (array_keys($this->drivers) as $key) {
            $out[$key] = $this->driver($key)->label();
        }
        return $out;
    }

    public function driver(string $key): SmsDriver
    {
        if (! isset($this->drivers[$key])) {
            throw new \InvalidArgumentException("Unknown SMS driver [{$key}].");
        }
        return $this->resolved[$key] ??= app($this->drivers[$key]);
    }

    public function driverForGateway(SmsGateway $gateway): SmsDriver
    {
        return $this->driver($gateway->driver);
    }

    /**
     * Pick the best active gateway for a given message. Routing precedence:
     *  1. customer-dedicated gateways, then shared
     *  2. country match (if the gateway restricts countries)
     *  3. SMS-type support
     *  4. lowest `priority` value wins
     * An explicit gateway selected on the campaign overrides this.
     */
    public function resolveFor(User $owner, string $type, ?string $countryIso = null): ?SmsGateway
    {
        $candidates = SmsGateway::query()
            ->where('is_active', true)
            ->where(function ($q) use ($owner) {
                $q->whereNull('user_id')->orWhere('user_id', $owner->accountOwnerId());
            })
            ->orderByRaw('user_id IS NULL') // dedicated (non-null) first
            ->orderBy('priority')
            ->get();

        foreach ($candidates as $gw) {
            if (! $this->supportsType($gw, $type)) {
                continue;
            }
            if (! $this->supportsCountry($gw, $countryIso)) {
                continue;
            }
            return $gw;
        }

        return null;
    }

    protected function supportsType(SmsGateway $gw, string $type): bool
    {
        $types = $gw->sms_types ?: [];
        return empty($types) || in_array($type, $types, true);
    }

    protected function supportsCountry(SmsGateway $gw, ?string $countryIso): bool
    {
        $countries = $gw->countries ?: [];
        if (empty($countries) || is_null($countryIso)) {
            return true;
        }
        return in_array(strtoupper($countryIso), array_map('strtoupper', $countries), true);
    }
}
