<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\ExceptionService;
use App\Services\ExternalApiService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly TrackingService $trackingService,
        private readonly ExceptionService $exceptionService,
        private readonly ExternalApiService $externalApiService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Shipment::with(['customer', 'carrier', 'origin', 'destination']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($q) use ($search) {
                $q->where('shipment_number', 'like', "%{$search}%")
                    ->orWhere('cargo_type', 'like', "%{$search}%");
            });
        }

        if ($status = $request->string('status')->trim()->value()) {
            $query->where('current_status', $status);
        }

        if ($carrierId = $request->integer('carrier_id')) {
            $query->where('carrier_id', $carrierId);
        }

        if ($originId = $request->integer('origin_location_id')) {
            $query->where('origin_location_id', $originId);
        }

        if ($destinationId = $request->integer('destination_location_id')) {
            $query->where('destination_location_id', $destinationId);
        }

        if ($request->input('delayed') === '1') {
            $query->where('is_delayed', true);
        } elseif ($request->input('delayed') === '0') {
            $query->where('is_delayed', false);
        }

        if ($from = $request->date('date_from')) {
            $query->whereDate('expected_arrival_at', '>=', $from);
        }

        if ($to = $request->date('date_to')) {
            $query->whereDate('expected_arrival_at', '<=', $to);
        }

        $sortBy = in_array($request->input('sort_by'), ['created_at', 'expected_arrival_at', 'shipment_number', 'delay_hours'], true)
            ? $request->input('sort_by')
            : 'created_at';
        $sortDir = $request->input('sort_dir') === 'asc' ? 'asc' : 'desc';

        $shipments = $query->orderBy($sortBy, $sortDir)->paginate(10)->withQueryString();
        $carriers = Carrier::orderBy('name')->get();
        $locations = Location::orderBy('name')->get();

        return view('shipments.index', compact('shipments', 'carriers', 'locations'));
    }

    public function create(): View
    {
        $this->authorize('create', Shipment::class);

        $customers = User::where('role', User::ROLE_CUSTOMER)->orderBy('name')->get();
        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('name')->get();

        return view('shipments.create', compact('customers', 'carriers', 'locations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Shipment::class);

        $validated = $request->validate([
            'customer_id' => ['required', 'exists:users,id'],
            'carrier_id' => ['required', 'exists:carriers,id'],
            'origin_location_id' => ['required', 'exists:locations,id'],
            'destination_location_id' => ['required', 'exists:locations,id', 'different:origin_location_id'],
            'cargo_type' => ['required', 'string', 'max:100'],
            'weight_kg' => ['required', 'numeric', 'min:0'],
            'volume_cbm' => ['required', 'numeric', 'min:0'],
            'expected_departure_at' => ['nullable', 'date'],
            'expected_arrival_at' => ['required', 'date'],
            'estimated_arrival_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['nullable', 'array'],
            'items.*.item_name' => ['nullable', 'string', 'max:255'],
            'items.*.sku' => ['nullable', 'string', 'max:60'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'min:0'],
        ]);

        $shipment = $this->shipmentService->createShipment($validated, $request->user());

        return redirect()->route('shipments.show', $shipment)->with('success', "Shipment {$shipment->shipment_number} created.");
    }

    public function show(Shipment $shipment): View
    {
        $this->authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'origin',
            'destination',
            'items',
            'trackingEvents.creator',
            'trackingEvents.location',
            'exceptions.reporter',
            'exceptions.resolver',
        ]);

        $locations = Location::orderBy('name')->get();
        $allowedNextStatuses = ShipmentService::ALLOWED_TRANSITIONS[$shipment->current_status] ?? [];

        $weather = $this->externalApiService->getWeather(
            (float) $shipment->destination->latitude,
            (float) $shipment->destination->longitude
        );

        return view('shipments.show', compact('shipment', 'locations', 'allowedNextStatuses', 'weather'));
    }

    public function edit(Shipment $shipment): View
    {
        $this->authorize('update', $shipment);

        $customers = User::where('role', User::ROLE_CUSTOMER)->orderBy('name')->get();
        $carriers = Carrier::orderBy('name')->get();
        $locations = Location::orderBy('name')->get();

        return view('shipments.edit', compact('shipment', 'customers', 'carriers', 'locations'));
    }

    public function update(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('update', $shipment);

        $validated = $request->validate([
            'customer_id' => ['required', 'exists:users,id'],
            'carrier_id' => ['required', 'exists:carriers,id'],
            'origin_location_id' => ['required', 'exists:locations,id'],
            'destination_location_id' => ['required', 'exists:locations,id', 'different:origin_location_id'],
            'cargo_type' => ['required', 'string', 'max:100'],
            'weight_kg' => ['required', 'numeric', 'min:0'],
            'volume_cbm' => ['required', 'numeric', 'min:0'],
            'expected_departure_at' => ['nullable', 'date'],
            'expected_arrival_at' => ['required', 'date'],
            'estimated_arrival_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->shipmentService->updateShipment($shipment, $validated, $request->user());

        return redirect()->route('shipments.show', $shipment)->with('success', 'Shipment updated and ETA recalculated.');
    }

    public function destroy(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('delete', $shipment);

        $number = $shipment->shipment_number;
        $this->shipmentService->deleteShipment($shipment, $request->user());

        return redirect()->route('shipments.index')->with('success', "Shipment {$number} deleted.");
    }

    public function storeTracking(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('addTracking', $shipment);

        $validated = $request->validate([
            'event_type' => ['required', Rule::in(TrackingEvent::EVENT_TYPES)],
            'status' => ['required', Rule::in(Shipment::STATUSES)],
            'location_id' => ['nullable', 'exists:locations,id'],
            'location_name' => ['required_without:location_id', 'nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['required', 'string', 'max:1000'],
            'occurred_at' => ['nullable', 'date'],
            'estimated_arrival_at' => ['nullable', 'date'],
        ]);

        $this->trackingService->addTrackingEvent($shipment, $validated, $request->user());

        return redirect()->route('shipments.show', $shipment)->with('success', 'Tracking event appended to timeline.');
    }

    public function updateStatus(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('updateStatus', $shipment);

        $allowedNextStatuses = ShipmentService::ALLOWED_TRANSITIONS[$shipment->current_status] ?? [];
        $validated = $request->validate([
            'status' => ['required', Rule::in($allowedNextStatuses)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->trackingService->addTrackingEvent($shipment, [
            'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
            'status' => $validated['status'],
            'location_name' => $shipment->latestTrackingEvent()->value('location_name')
                ?? $shipment->origin()->value('name'),
            'description' => $validated['description'] ?? 'Status diperbarui oleh pelanggan.',
        ], $request->user());

        return redirect()->route('shipments.show', $shipment)->with('success', 'Status pengiriman berhasil diperbarui.');
    }

    public function storeException(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('manageException', $shipment);

        $validated = $request->validate([
            'exception_type' => ['required', Rule::in(ShipmentException::TYPES)],
            'severity' => ['required', Rule::in(ShipmentException::SEVERITIES)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'estimated_arrival_at' => ['nullable', 'date'],
        ]);

        $this->exceptionService->reportException($shipment, $validated, $request->user());

        return redirect()->route('shipments.show', $shipment)->with('success', 'Exception reported and logged.');
    }
}
