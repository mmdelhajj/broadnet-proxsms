<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Template;
use Illuminate\Http\Request;

class TemplateController extends Controller
{
    public function index(Request $request)
    {
        $ownerId = $request->user()->accountOwnerId();
        // Own templates + global (user_id null) templates.
        $templates = Template::where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $ownerId))
            ->latest()->paginate(20);

        return view('customer.templates.index', compact('templates'));
    }

    public function create()
    {
        return view('customer.templates.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        Template::create([
            'user_id' => $request->user()->accountOwnerId(),
            'name' => $data['name'],
            'body' => $data['body'],
        ]);

        return redirect()->route('templates.index')->with('status', 'Template saved.');
    }

    public function edit(Request $request, Template $template)
    {
        $this->ownOrFail($request, $template);
        return view('customer.templates.edit', compact('template'));
    }

    public function update(Request $request, Template $template)
    {
        $this->ownOrFail($request, $template);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $template->update($data);

        return redirect()->route('templates.index')->with('status', 'Template updated.');
    }

    public function destroy(Request $request, Template $template)
    {
        $this->ownOrFail($request, $template);
        $template->delete();

        return back()->with('status', 'Template deleted.');
    }

    private function ownOrFail(Request $request, Template $template): void
    {
        // Customers may only edit their own templates, never global ones.
        abort_unless((int) $template->user_id === (int) $request->user()->accountOwnerId(), 403);
    }
}
