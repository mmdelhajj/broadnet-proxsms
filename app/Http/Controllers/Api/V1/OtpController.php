<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Sms\OtpService;
use Illuminate\Http\Request;

class OtpController extends Controller
{
    public function __construct(protected OtpService $otp) {}

    public function send(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'purpose' => ['nullable', 'string', 'max:32'],
        ]);

        $result = $this->otp->send($data['phone'], $request->user(), $data['purpose'] ?? 'verify');

        return response()->json(['sent' => true] + $result, 202);
    }

    public function verify(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'code' => ['required', 'string', 'max:12'],
            'purpose' => ['nullable', 'string', 'max:32'],
        ]);

        $ok = $this->otp->verify($data['phone'], $data['code'], $data['purpose'] ?? 'verify');

        return response()->json(['verified' => $ok], $ok ? 200 : 422);
    }
}
