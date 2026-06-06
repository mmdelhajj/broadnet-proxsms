<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Models\Translation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LanguageController extends Controller
{
    public function index()
    {
        return view('admin.languages.index', [
            'languages' => Language::orderByDesc('is_default')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:64'],
            'code' => ['required', 'string', 'max:8', Rule::unique('languages', 'code')],
            'flag' => ['nullable', 'string', 'max:8'],
            'rtl' => ['nullable', 'boolean'],
        ]);

        Language::create([
            'name' => $data['name'],
            'code' => $data['code'],
            'flag' => $data['flag'] ?? null,
            'rtl' => $request->boolean('rtl'),
            'is_active' => true,
        ]);

        return back()->with('status', 'Language added.');
    }

    public function destroy(Language $language)
    {
        if ($language->is_default) {
            return back()->withErrors(['language' => 'Cannot delete the default language.']);
        }
        Translation::where('locale', $language->code)->delete();
        $language->delete();

        return back()->with('status', 'Language removed.');
    }

    /** Import translations as JSON {"key":"value", ...} for a locale. */
    public function importTranslations(Request $request, Language $language)
    {
        $data = $request->validate(['json' => ['required', 'string']]);
        $map = json_decode($data['json'], true);
        if (! is_array($map)) {
            return back()->withErrors(['json' => 'Invalid JSON.']);
        }

        foreach ($map as $key => $value) {
            Translation::updateOrCreate(
                ['locale' => $language->code, 'key' => (string) $key],
                ['value' => (string) $value]
            );
        }

        return back()->with('status', count($map).' translation(s) imported.');
    }
}
