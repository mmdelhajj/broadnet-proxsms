<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Models\Translation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Lang;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale')
            ?: Setting::get('default_locale', config('app.locale', 'en'));

        App::setLocale($locale);

        // Merge DB-managed translations so __('db.key') resolves per locale.
        $lines = [];
        foreach (Translation::forLocale($locale) as $key => $value) {
            $lines['db.'.$key] = $value;
        }
        if ($lines) {
            Lang::addLines($lines, $locale);
        }

        return $next($request);
    }
}
