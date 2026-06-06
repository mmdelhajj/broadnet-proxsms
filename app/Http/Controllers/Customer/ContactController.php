<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Blacklist;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Services\Sms\CampaignService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactController extends Controller
{
    public function index(Request $request, ContactGroup $group)
    {
        $this->authorize('view', $group);

        $search = trim((string) $request->query('q', ''));
        $contacts = $group->contacts()
            ->when($search !== '', function ($q) use ($search) {
                // Parameter-bound LIKE — no string interpolation into SQL.
                $q->where(function ($w) use ($search) {
                    $w->where('phone', 'like', "%{$search}%")
                      ->orWhere('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()->paginate(25)->withQueryString();

        return view('customer.contacts.index', compact('group', 'contacts', 'search'));
    }

    public function store(Request $request, ContactGroup $group, CampaignService $svc)
    {
        $this->authorize('update', $group);

        $data = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
        ]);

        $phone = $svc->normalise($data['phone']);

        Contact::updateOrCreate(
            ['group_id' => $group->id, 'phone' => $phone],
            [
                'user_id' => $group->user_id,
                'first_name' => $data['first_name'] ?? null,
                'last_name' => $data['last_name'] ?? null,
                'email' => $data['email'] ?? null,
            ]
        );

        return back()->with('status', 'Contact saved.');
    }

    public function importForm(Request $request, ContactGroup $group)
    {
        $this->authorize('update', $group);
        return view('customer.contacts.import', compact('group'));
    }

    public function import(Request $request, ContactGroup $group, CampaignService $svc)
    {
        $this->authorize('update', $group);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
            'has_header' => ['nullable', 'boolean'],
            'remove_duplicates' => ['nullable', 'boolean'],
            'skip_blacklisted' => ['nullable', 'boolean'],
        ]);

        $path = $request->file('file')->getRealPath();
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return back()->withErrors(['file' => 'Could not read the uploaded file.']);
        }

        $hasHeader = $request->boolean('has_header', true);
        $skipBlacklisted = $request->boolean('skip_blacklisted', true);
        $ownerId = $group->user_id;

        $header = null;
        $rows = [];
        $seen = [];
        $imported = 0; $duplicates = 0; $blocked = 0; $invalid = 0;

        // First pass: parse rows into normalised contact arrays + collect phones.
        $parsed = [];
        $lineNo = 0;
        while (($cols = fgetcsv($handle)) !== false) {
            $lineNo++;
            if ($hasHeader && $lineNo === 1) {
                $header = array_map(fn ($h) => strtolower(trim((string) $h)), $cols);
                continue;
            }
            $row = $this->mapRow($cols, $header);
            $phone = $svc->normalise($row['phone'] ?? '');
            if ($phone === '') { $invalid++; continue; }

            if (isset($seen[$phone])) { $duplicates++; continue; }
            $seen[$phone] = true;
            $row['phone'] = $phone;
            $parsed[$phone] = $row;
        }
        fclose($handle);

        // Bulk blacklist check.
        $blockedSet = $skipBlacklisted
            ? Blacklist::blockedSet(array_keys($parsed), $ownerId)
            : [];

        $now = now();
        $standard = ['phone', 'first_name', 'last_name', 'email'];
        foreach ($parsed as $phone => $row) {
            if (isset($blockedSet[$phone])) { $blocked++; continue; }

            $custom = array_diff_key($row, array_flip($standard));
            $rows[] = [
                'user_id' => $ownerId,
                'group_id' => $group->id,
                'phone' => $phone,
                'first_name' => $row['first_name'] ?? null,
                'last_name' => $row['last_name'] ?? null,
                'email' => $row['email'] ?? null,
                'custom' => $custom ? json_encode($custom) : null,
                'subscribed' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $imported++;
        }

        // insertOrIgnore => DB-level dedup against existing rows (unique group_id+phone).
        foreach (array_chunk($rows, 1000) as $chunk) {
            Contact::insertOrIgnore($chunk);
        }

        return redirect()->route('contacts.index', $group)->with('status',
            "Imported {$imported}; {$duplicates} duplicate(s), {$blocked} blacklisted, {$invalid} invalid skipped.");
    }

    public function export(Request $request, ContactGroup $group): StreamedResponse
    {
        $this->authorize('view', $group);

        $filename = 'contacts-'.$group->id.'-'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($group) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['phone', 'first_name', 'last_name', 'email', 'subscribed']);
            $group->contacts()->chunk(1000, function ($contacts) use ($out) {
                foreach ($contacts as $c) {
                    fputcsv($out, [$c->phone, $c->first_name, $c->last_name, $c->email, $c->subscribed ? 1 : 0]);
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function destroy(Request $request, Contact $contact)
    {
        $this->authorize('delete', $contact);
        $contact->delete();

        return back()->with('status', 'Contact deleted.');
    }

    /** Bulk delete: selected ids, or every contact in the group. */
    public function bulkDestroy(Request $request, ContactGroup $group)
    {
        $this->authorize('update', $group);

        $data = $request->validate([
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer'],
            'all' => ['nullable', 'boolean'],
        ]);

        $query = $group->contacts();
        if (! $request->boolean('all')) {
            $query->whereIn('id', $data['ids'] ?? []);
        }
        $count = $query->delete();

        return back()->with('status', "Deleted {$count} contact(s).");
    }

    /** Import by pasting "phone,first_name,last_name,email" lines. */
    public function importPaste(Request $request, ContactGroup $group, CampaignService $svc)
    {
        $this->authorize('update', $group);

        $data = $request->validate(['rows' => ['required', 'string', 'max:200000']]);

        $now = now();
        $seen = [];
        $rows = [];
        $imported = 0; $duplicates = 0;

        foreach (preg_split('/\r?\n/', $data['rows'], -1, PREG_SPLIT_NO_EMPTY) as $line) {
            $cols = array_map('trim', explode(',', $line));
            $phone = $svc->normalise($cols[0] ?? '');
            if ($phone === '' || isset($seen[$phone])) {
                $duplicates += $phone !== '' ? 1 : 0;
                continue;
            }
            $seen[$phone] = true;
            $rows[] = [
                'user_id' => $group->user_id, 'group_id' => $group->id, 'phone' => $phone,
                'first_name' => $cols[1] ?? null, 'last_name' => $cols[2] ?? null,
                'email' => $cols[3] ?? null, 'subscribed' => true,
                'created_at' => $now, 'updated_at' => $now,
            ];
            $imported++;
        }

        foreach (array_chunk($rows, 1000) as $chunk) {
            Contact::insertOrIgnore($chunk);
        }

        return redirect()->route('contacts.index', $group)
            ->with('status', "Imported {$imported}; {$duplicates} duplicate(s) skipped.");
    }

    /** Map a CSV row to a contact array using the header, or positional fallback. */
    private function mapRow(array $cols, ?array $header): array
    {
        if ($header) {
            $row = [];
            foreach ($header as $i => $name) {
                $row[$name] = $cols[$i] ?? null;
            }
            // accept "number"/"mobile"/"msisdn" as aliases for phone
            $row['phone'] = $row['phone'] ?? $row['number'] ?? $row['mobile'] ?? $row['msisdn'] ?? ($cols[0] ?? null);
            return $row;
        }

        // No header: phone, first_name, last_name, email by position.
        return [
            'phone' => $cols[0] ?? null,
            'first_name' => $cols[1] ?? null,
            'last_name' => $cols[2] ?? null,
            'email' => $cols[3] ?? null,
        ];
    }
}
