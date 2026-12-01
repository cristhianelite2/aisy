<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessActivity;
use App\Models\Payment;
use App\Models\User;
use App\Services\SystemStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterAdminController extends Controller
{
    public function index(): View
    {
        $users = User::orderBy('name')->get(['id', 'name', 'email']);
        $businesses = Business::withCount(['operations', 'catalogItems', 'activities'])->latest()->get();
        $recentActivities = BusinessActivity::with('business')->latest()->limit(30)->get();
        $odooUrl = config('aisy.odoo.url', 'http://127.0.0.1:8069') . '/web/login';

        $pendingTotal = Payment::whereNull('paid_at')->sum('amount');

        return view('master.index', compact('businesses', 'recentActivities', 'odooUrl', 'users', 'pendingTotal'));
    }

    public function toggleBusiness(Request $request, Business $business): RedirectResponse
    {
        $business->forceFill(['is_active' => !$business->is_active])->save();
        $state = $business->is_active ? 'reactivado' : 'suspendido';
        $request->attributes->set('audit', "{$business->name} {$state}");

        return back()->with('status', "{$business->name} {$state}.");
    }

    public function features(Request $request, Business $business): RedirectResponse
    {
        $keys = array_keys(Business::defaultFeaturesForBranch($business->branch) + ($business->features ?? []));
        $checked = $request->validate([
            'features' => 'array',
            'features.*' => ['string', Rule::in($keys)],
        ])['features'] ?? [];

        $business->update(['features' => array_combine($keys, array_map(fn ($key) => in_array($key, $checked, true), $keys))]);
        $request->attributes->set('audit', "{$business->name}: " . (implode(', ', $checked) ?: 'sin módulos'));

        return back()->with('status', "Módulos de {$business->name} guardados.");
    }

    public function status(Request $request, SystemStatusService $status): View
    {
        return view('master.status', ['services' => $status->check($request->boolean('revisar'))]);
    }

    public function audit(Request $request): View
    {
        $logs = AuditLog::with('user', 'impersonator')
            ->when($request->integer('usuario'), fn ($query, $id) => $query->where(
                fn ($q) => $q->where('user_id', $id)->orWhere('impersonator_id', $id)
            ))
            ->latest('id')
            ->simplePaginate(50)
            ->withQueryString();

        return view('master.audit', ['logs' => $logs, 'users' => User::orderBy('email')->get(['id', 'email'])]);
    }
}
