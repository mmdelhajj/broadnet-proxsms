<?php

namespace App\Http\Controllers;

use App\Models\Blacklist;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Services\Sms\CampaignService;
use Illuminate\Http\Request;

/**
 * Public subscribe / unsubscribe pages — embeddable on external sites via iframe.
 * Identified by the group's public_token (no auth, no ID exposure).
 */
class PublicSubscriptionController extends Controller
{
    private function group(string $token): ContactGroup
    {
        return ContactGroup::where('public_token', $token)
            ->where('public_subscribe', true)
            ->firstOrFail();
    }

    public function showSubscribe(string $token)
    {
        return view('public.subscribe', ['group' => $this->group($token), 'token' => $token]);
    }

    public function subscribe(Request $request, string $token, CampaignService $svc)
    {
        $group = $this->group($token);
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'first_name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
        ]);

        $phone = $svc->normalise($data['phone']);
        Contact::updateOrCreate(
            ['group_id' => $group->id, 'phone' => $phone],
            ['user_id' => $group->user_id, 'first_name' => $data['first_name'] ?? null,
             'email' => $data['email'] ?? null, 'subscribed' => true]
        );
        // A re-subscribe clears any prior opt-out.
        Blacklist::where('user_id', $group->user_id)->where('phone', $phone)->delete();

        return view('public.done', ['message' => 'You are subscribed. Thank you!']);
    }

    public function showUnsubscribe(string $token)
    {
        return view('public.unsubscribe', ['group' => $this->group($token), 'token' => $token]);
    }

    public function unsubscribe(Request $request, string $token, CampaignService $svc)
    {
        $group = $this->group($token);
        $data = $request->validate(['phone' => ['required', 'string', 'max:32']]);
        $phone = $svc->normalise($data['phone']);

        Contact::where('group_id', $group->id)->where('phone', $phone)->update(['subscribed' => false]);
        Blacklist::updateOrCreate(
            ['user_id' => $group->user_id, 'phone' => $phone],
            ['reason' => 'Public unsubscribe']
        );

        return view('public.done', ['message' => 'You have been unsubscribed.']);
    }
}
