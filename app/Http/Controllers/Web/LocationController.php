<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\AuditService;
use App\Services\ExternalApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly ExternalApiService $externalApiService,
    ) {}

    public function index(): View
    {
        $locations = Location::orderBy('name')->get();

        return view('locations.index', compact('locations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', 'unique:locations,code'],
            'city' => ['required', 'string', 'max:120'],
            'country' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(Location::TYPES)],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $location = Location::create($validated);
        $this->auditService->log($request->user(), 'LOCATION_CREATED', 'Location', $location->id, null, $location->toArray());

        return redirect()->route('locations.index')->with('success', "Location {$location->name} added.");
    }

    public function geocode(Request $request): JsonResponse
    {
        $request->validate(['q' => ['required', 'string', 'min:2', 'max:120']]);

        $result = $this->externalApiService->geocode($request->string('q')->value());

        return response()->json($result, $result['ok'] ? 200 : 502);
    }
}
