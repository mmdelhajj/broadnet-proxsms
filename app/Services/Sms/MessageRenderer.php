<?php

namespace App\Services\Sms;

use App\Models\Setting;

/**
 * Renders a message body for a recipient:
 *   - SpinTax:      {hello|hi|hey} -> one random choice (nested supported)
 *   - Merge tags:   {first_name}, {custom_field} -> contact values
 *   - Unsubscribe:  optional appended opt-out text
 */
class MessageRenderer
{
    /**
     * @param array<string,mixed> $context merge-tag values for this recipient
     */
    public function render(string $body, array $context = [], bool $appendUnsubscribe = false): string
    {
        $body = $this->spin($body);
        $body = $this->mergeTags($body, $context);

        if ($appendUnsubscribe) {
            $text = Setting::get('unsubscribe_text', 'Reply STOP to unsubscribe');
            $body = rtrim($body) . "\n" . $text;
        }

        return $body;
    }

    /** Resolve SpinTax, innermost groups first so nesting works. */
    public function spin(string $text): string
    {
        $guard = 0;
        while (preg_match('/\{([^{}]+\|[^{}]*)\}/', $text) && $guard++ < 50) {
            $text = preg_replace_callback('/\{([^{}]+\|[^{}]*)\}/', function ($m) {
                $options = explode('|', $m[1]);
                return $options[array_rand($options)];
            }, $text, 1);
        }
        return $text;
    }

    /** Replace {tag} tokens. Unknown tags collapse to empty so raw braces never ship. */
    public function mergeTags(string $text, array $context): string
    {
        return preg_replace_callback('/\{([a-zA-Z0-9_]+)\}/', function ($m) use ($context) {
            $key = $m[1];
            return array_key_exists($key, $context) ? (string) $context[$key] : '';
        }, $text);
    }
}
