<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function __construct(private readonly AuditService $auditService) {}

    public function index(): View
    {
        $carriers = Carrier::withCount('shipments')->orderBy('name')->get();

        return view('carriers.index', compact('carriers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', 'unique:carriers,code'],
            'service_type' => ['required', Rule::in(Carrier::SERVICE_TYPES)],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
        ]);

        $carrier = Carrier::create($validated + ['is_active' => true]);
        $this->auditService->log($request->user(), 'CARRIER_CREATED', 'Carrier', $carrier->id, null, $carrier->toArray());

        return redirect()->route('carriers.index')->with('success', "Carrier {$carrier->name} added.");
    }

    public function toggle(Request $request, Carrier $carrier): RedirectResponse
    {
        $carrier->is_active = ! $carrier->is_active;
        $carrier->save();

        $this->auditService->log($request->user(), 'CARRIER_TOGGLED', 'Carrier', $carrier->id, null, ['is_active' => $carrier->is_active]);

        return redirect()->route('carriers.index')->with('success', "Carrier {$carrier->name} status updated.");
    }
}
