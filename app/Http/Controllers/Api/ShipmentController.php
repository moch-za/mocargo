<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Services\ExceptionService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly TrackingService $trackingService,
        private readonly ExceptionService $exceptionService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Shipment::with(['customer:id,name,email,company_name', 'carrier:id,name,code,service_type', 'origin:id,name,code,city,country,latitude,longitude', 'destination:id,name,code,city,country,latitude,longitude']);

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

        if ($request->filled('is_delayed')) {
            $query->where('is_delayed', filter_var($request->input('is_delayed'), FILTER_VALIDATE_BOOLEAN));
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

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);

        return response()->json($query->orderBy($sortBy, $sortDir)->paginate($perPage), 200);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Shipment::class);

        $validated = $request->validate([
            'shipment_number' => ['nullable', 'string', 'max:40', 'unique:shipments,shipment_number'],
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
            'items.*.item_name' => ['required_with:items', 'string', 'max:255'],
            'items.*.sku' => ['nullable', 'string', 'max:60'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'min:0'],
            'items.*.volume_cbm' => ['nullable', 'numeric', 'min:0'],
        ]);

        $shipment = $this->shipmentService->createShipment($validated, $request->user());

        return response()->json([
            'message' => 'Shipment created successfully.',
            'data' => $shipment,
        ], 201);
    }

    public function show(Shipment $shipment): JsonResponse
    {
        $this->authorize('view', $shipment);

        $shipment->load([
            'customer:id,name,email,company_name',
            'carrier',
            'origin',
            'destination',
            'items',
            'trackingEvents.creator:id,name,role',
            'exceptions.reporter:id,name',
        ]);

        return response()->json(['data' => $shipment], 200);
    }

    public function update(Request $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('update', $shipment);

        $validated = $request->validate([
            'customer_id' => ['sometimes', 'exists:users,id'],
            'carrier_id' => ['sometimes', 'exists:carriers,id'],
            'origin_location_id' => ['sometimes', 'exists:locations,id'],
            'destination_location_id' => ['sometimes', 'exists:locations,id'],
            'cargo_type' => ['sometimes', 'string', 'max:100'],
            'weight_kg' => ['sometimes', 'numeric', 'min:0'],
            'volume_cbm' => ['sometimes', 'numeric', 'min:0'],
            'expected_departure_at' => ['nullable', 'date'],
            'expected_arrival_at' => ['sometimes', 'date'],
            'estimated_arrival_at' => ['nullable', 'date'],
            'current_status' => ['sometimes', Rule::in(Shipment::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $updated = $this->shipmentService->updateShipment($shipment, $validated, $request->user());

        return response()->json([
            'message' => 'Shipment updated successfully.',
            'data' => $updated,
        ], 200);
    }

    public function destroy(Request $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('delete', $shipment);

        $this->shipmentService->deleteShipment($shipment, $request->user());

        return response()->json([
            'message' => 'Shipment deleted successfully.',
        ], 200);
    }

    public function tracking(Shipment $shipment): JsonResponse
    {
        $this->authorize('view', $shipment);

        $events = $shipment->trackingEvents()->with('location', 'creator:id,name,role')->get();

        return response()->json(['data' => $events], 200);
    }

    public function storeTracking(Request $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('addTracking', $shipment);

        $validated = $request->validate([
            'event_type' => ['nullable', Rule::in(TrackingEvent::EVENT_TYPES)],
            'status' => ['required', Rule::in(Shipment::STATUSES)],
            'location_id' => ['nullable', 'exists:locations,id'],
            'location_name' => ['required_without:location_id', 'nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['required', 'string', 'max:1000'],
            'occurred_at' => ['nullable', 'date'],
            'estimated_arrival_at' => ['nullable', 'date'],
        ]);

        $event = $this->trackingService->addTrackingEvent($shipment, $validated, $request->user());

        return response()->json([
            'message' => 'Tracking event recorded.',
            'data' => $event,
        ], 201);
    }

    public function exceptions(Shipment $shipment): JsonResponse
    {
        $this->authorize('view', $shipment);

        return response()->json([
            'data' => $shipment->exceptions()->with('reporter:id,name', 'resolver:id,name')->get(),
        ], 200);
    }

    public function storeException(Request $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('manageException', $shipment);

        $validated = $request->validate([
            'exception_type' => ['required', Rule::in(ShipmentException::TYPES)],
            'severity' => ['required', Rule::in(ShipmentException::SEVERITIES)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'detected_at' => ['nullable', 'date'],
            'estimated_arrival_at' => ['nullable', 'date'],
        ]);

        $exception = $this->exceptionService->reportException($shipment, $validated, $request->user());

        return response()->json([
            'message' => 'Exception reported.',
            'data' => $exception,
        ], 201);
    }

    public function updateException(Request $request, ShipmentException $exception): JsonResponse
    {
        $this->authorize('manageException', $exception->shipment);

        $validated = $request->validate([
            'status' => ['required', Rule::in(ShipmentException::STATUSES)],
            'resolution_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $updated = $this->exceptionService->updateExceptionStatus($exception, $validated, $request->user());

        return response()->json([
            'message' => 'Exception updated.',
            'data' => $updated,
        ], 200);
    }
}
