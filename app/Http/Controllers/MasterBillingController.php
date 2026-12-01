<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MasterBillingController extends Controller
{
    public function index(): View
    {
        $businesses = Business::orderBy('name')->get();
        $pending = Payment::with('business')->whereNull('paid_at')->orderBy('due_date')->get();
        // shortcut: solo los últimos 20 pagados, agregar historial paginado cuando haga falta.
        $paid = Payment::with('business')->whereNotNull('paid_at')->latest('paid_at')->limit(20)->get();

        return view('master.billing', compact('businesses', 'pending', 'paid'));
    }

    public function updatePlan(Request $request, Business $business): RedirectResponse
    {
        $business->forceFill($request->validate([
            'plan_name' => 'nullable|string|max:80',
            'plan_price' => 'nullable|numeric|min:0|max:99999999',
            'plan_expires_at' => 'nullable|date',
        ]))->save();

        return back()->with('status', "Plan de {$business->name} guardado.");
    }

    public function storePayment(Request $request): RedirectResponse
    {
        $payment = Payment::create($request->validate([
            'business_id' => 'required|integer|exists:businesses,id',
            'concept' => 'required|string|max:160',
            'amount' => 'required|numeric|min:0.01|max:99999999',
            'due_date' => 'required|date',
        ]));
        $request->attributes->set('audit', "{$payment->business->name}: {$payment->concept} (\${$payment->amount})");

        return back()->with('status', 'Cobro registrado.');
    }

    public function markPaid(Payment $payment): RedirectResponse
    {
        abort_if($payment->paid_at !== null, 409, 'Ese cobro ya estaba pagado.');
        $payment->forceFill(['paid_at' => now()])->save();

        return back()->with('status', 'Cobro marcado como pagado.');
    }

    public function destroy(Payment $payment): RedirectResponse
    {
        abort_if($payment->paid_at !== null, 403, 'Un cobro pagado no se puede anular.');
        $payment->delete();

        return back()->with('status', 'Cobro anulado.');
    }
}
