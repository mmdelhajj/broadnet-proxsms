<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\PaymentGateway;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;

class PaymentGatewayController extends Controller
{
    public function index(PaymentManager $manager)
    {
        return view('admin.payments.index', [
            'gateways' => PaymentGateway::orderBy('sort')->get(),
            'drivers' => $manager->available(),
            'pendingInvoices' => Invoice::where('status', 'pending')->with('user')->latest()->limit(25)->get(),
        ]);
    }

    public function store(Request $request, PaymentManager $manager)
    {
        $data = $this->validateData($request, $manager);
        PaymentGateway::create($data);
        return back()->with('status', 'Payment gateway saved.');
    }

    public function update(Request $request, PaymentGateway $paymentGateway, PaymentManager $manager)
    {
        $paymentGateway->update($this->validateData($request, $manager));
        return back()->with('status', 'Payment gateway updated.');
    }

    public function destroy(PaymentGateway $paymentGateway)
    {
        $paymentGateway->delete();
        return back()->with('status', 'Payment gateway deleted.');
    }

    /** Admin confirms an offline/manual payment -> credits the customer. */
    public function markPaid(Invoice $invoice, PaymentService $service)
    {
        $service->markPaid($invoice);
        return back()->with('status', "Invoice {$invoice->number} marked paid and credited.");
    }

    private function validateData(Request $request, PaymentManager $manager): array
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'driver' => ['required', 'in:'.implode(',', array_keys($manager->available()))],
            'settings_json' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
            'test_mode' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        $settings = [];
        if (! empty($v['settings_json'])) {
            $settings = json_decode($v['settings_json'], true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'settings_json' => 'Settings must be valid JSON.',
                ]);
            }
        }

        return [
            'name' => $v['name'],
            'driver' => $v['driver'],
            'settings' => $settings,
            'is_active' => $request->boolean('is_active'),
            'test_mode' => $request->boolean('test_mode'),
            'sort' => $v['sort'] ?? 100,
        ];
    }
}
