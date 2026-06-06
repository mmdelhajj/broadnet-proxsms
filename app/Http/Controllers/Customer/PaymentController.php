<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\PaymentGateway;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentManager $manager,
        protected PaymentService $service,
    ) {}

    /** Buy-credits page: pick amount + an active gateway. */
    public function create(Request $request)
    {
        $gateways = PaymentGateway::where('is_active', true)->orderBy('sort')->get();
        $invoices = Invoice::forAccount($request->user())->latest()->limit(10)->get();

        return view('customer.payments.create', compact('gateways', 'invoices'));
    }

    public function checkout(Request $request)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:100000'],
            'gateway_id' => ['required', 'integer'],
        ]);

        $gateway = PaymentGateway::where('is_active', true)->findOrFail($data['gateway_id']);

        // Server computes the invoice (subtotal + tax + total) — client total ignored.
        $invoice = $this->service->createCreditInvoice(
            $request->user(),
            (float) $data['amount'],
            $gateway->driver
        );

        $result = $this->manager->driver($gateway->driver)->initiate(
            $invoice,
            $gateway->settings ?? [],
            $gateway->test_mode,
            route('payments.return', $invoice),
            route('payments.cancel', $invoice),
        );

        if (! $result->ok) {
            $invoice->update(['status' => 'failed']);
            return back()->withErrors(['gateway' => $result->error ?? 'Payment could not be started.']);
        }

        if ($result->reference) {
            $invoice->update(['gateway_reference' => $result->reference]);
        }

        if ($result->redirectUrl) {
            return redirect()->away($result->redirectUrl);
        }

        // Manual/offline: nothing to redirect to.
        return redirect()->route('payments.create')
            ->with('status', "Invoice {$invoice->number} created. Complete the offline payment; an admin will confirm it.");
    }

    public function return(Request $request, Invoice $invoice)
    {
        $this->authorizeInvoice($request, $invoice);

        $gateway = PaymentGateway::where('driver', $invoice->gateway)->where('is_active', true)->first();
        if ($gateway) {
            $verdict = $this->manager->driver($invoice->gateway)
                ->verify($request, $gateway->settings ?? [], $gateway->test_mode, $invoice);

            if ($verdict && ($verdict['paid'] ?? false)) {
                $this->service->markPaid($invoice, $verdict['reference'] ?? null);
                return redirect()->route('billing.index')->with('status', "Payment confirmed — invoice {$invoice->number} paid.");
            }
        }

        return redirect()->route('billing.index')
            ->with('status', "Payment for {$invoice->number} is pending confirmation.");
    }

    public function cancel(Request $request, Invoice $invoice)
    {
        $this->authorizeInvoice($request, $invoice);
        if ($invoice->status === 'pending') {
            $invoice->update(['status' => 'cancelled']);
        }
        return redirect()->route('payments.create')->with('status', 'Payment cancelled.');
    }

    private function authorizeInvoice(Request $request, Invoice $invoice): void
    {
        abort_unless((int) $invoice->user_id === (int) $request->user()->accountOwnerId(), 403);
    }
}
