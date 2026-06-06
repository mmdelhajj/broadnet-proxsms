<?php

namespace App\Http\Controllers;

use App\Models\Language;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function switch(Request $request, string $code)
    {
        // Only allow switching to an active, known language.
        if (Language::where('code', $code)->where('is_active', true)->exists()) {
            $request->session()->put('locale', $code);
        }
        return back();
    }
}
