<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\SmsPayload;
use App\Services\Sms\SmsResult;
use App\Services\Sms\StatusMapper;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

/**
 * Config-driven HTTP driver. This is the engine behind the admin
 * "Custom Sending Server" builder: an admin describes a provider's HTTP API
 * (URL, method, params, headers, response parsing) and any of the 250+
 * providers becomes usable without writing code.
 *
 * Recognised settings keys:
 *   url, method (GET|POST), body_format (form|json|query),
 *   headers (assoc), params (assoc, values may contain placeholders),
 *   success_http (csv of ok codes, default "200,201,202"),
 *   success_contains (substring that must appear in body),
 *   message_id_path (dot path or regex like "re:/id=(\w+)/"),
 *   status_path (dot path to a provider status), cost.
 *
 * Placeholders: {to} {from} {message} {type} {media_url}
 */
class GenericHttpDriver extends AbstractDriver
{
    public function key(): string
    {
        return 'generic_http';
    }

    public function label(): string
    {
        return 'Generic HTTP API / Custom Server';
    }

    public function configSchema(): array
    {
        return [
            'url' => ['label' => 'Endpoint URL', 'type' => 'text'],
            'method' => ['label' => 'HTTP Method', 'type' => 'text'],
            'body_format' => ['label' => 'Body format (form|json|query)', 'type' => 'text'],
            'headers' => ['label' => 'Headers (JSON)', 'type' => 'json'],
            'params' => ['label' => 'Params (JSON, use {to}{from}{message})', 'type' => 'json'],
            'success_http' => ['label' => 'Success HTTP codes', 'type' => 'text'],
            'success_contains' => ['label' => 'Success body contains', 'type' => 'text'],
            'message_id_path' => ['label' => 'Message ID path', 'type' => 'text'],
            'status_path' => ['label' => 'Status path', 'type' => 'text'],
            'cost' => ['label' => 'Cost per message', 'type' => 'text'],
        ];
    }

    public function send(SmsPayload $payload): SmsResult
    {
        $s = $payload->settings;
        $url = $s['url'] ?? null;
        if (! $url) {
            return SmsResult::failed('generic_http: missing url');
        }

        $replacements = [
            '{to}' => $payload->to,
            '{from}' => (string) $payload->from,
            '{message}' => $payload->body,
            '{type}' => $payload->type,
            '{media_url}' => (string) $payload->mediaUrl,
        ];

        $url = strtr($url, $replacements);
        $method = strtoupper($s['method'] ?? 'POST');
        $format = strtolower($s['body_format'] ?? 'form');
        $headers = $this->substituteArray((array) ($s['headers'] ?? []), $replacements);
        $params = $this->substituteArray((array) ($s['params'] ?? []), $replacements);

        try {
            $request = Http::withHeaders($headers)->timeout(30);

            $response = match (true) {
                $method === 'GET' => $request->get($url, $params),
                $format === 'json' => $request->asJson()->post($url, $params),
                $format === 'query' => $request->send($method, $url, ['query' => $params]),
                default => $request->asForm()->post($url, $params),
            };
        } catch (\Throwable $e) {
            return SmsResult::failed('generic_http: ' . $e->getMessage());
        }

        $bodyText = $response->body();
        $okCodes = array_map('intval', explode(',', (string) ($s['success_http'] ?? '200,201,202')));
        $httpOk = in_array($response->status(), $okCodes, true);

        $containsOk = true;
        if (! empty($s['success_contains'])) {
            $containsOk = str_contains($bodyText, $s['success_contains']);
        }

        if (! $httpOk || ! $containsOk) {
            return SmsResult::failed(
                'generic_http: provider rejected (HTTP ' . $response->status() . ')',
                $bodyText
            );
        }

        $providerId = $this->extract($s['message_id_path'] ?? null, $response->json() ?? [], $bodyText);
        $providerStatus = $this->extract($s['status_path'] ?? null, $response->json() ?? [], $bodyText);

        return new SmsResult(
            success: true,
            status: StatusMapper::map($providerStatus, \App\Models\Message::STATUS_SENT),
            providerMessageId: $providerId,
            error: null,
            cost: isset($s['cost']) ? (float) $s['cost'] : null,
            raw: $bodyText,
        );
    }

    protected function substituteArray(array $arr, array $replacements): array
    {
        return array_map(function ($v) use ($replacements) {
            return is_string($v) ? strtr($v, $replacements) : $v;
        }, $arr);
    }

    /** Extract via dot-path against JSON, or a "re:/pattern/" regex against the raw body. */
    protected function extract(?string $path, array $json, string $body): ?string
    {
        if (empty($path)) {
            return null;
        }
        if (str_starts_with($path, 're:')) {
            $pattern = substr($path, 3);
            return preg_match($pattern, $body, $m) ? ($m[1] ?? $m[0]) : null;
        }
        $value = Arr::get($json, $path);
        return is_null($value) ? null : (string) $value;
    }
}
