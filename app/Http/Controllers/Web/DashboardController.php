<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $baseQuery = Shipment::query();
        if ($user->isCustomer()) {
            $baseQuery->where('customer_id', $user->id);
        }

        $totalShipments = (clone $baseQuery)->count();
        $inTransitCount = (clone $baseQuery)->where('current_status', Shipment::STATUS_IN_TRANSIT)->count();
        $deliveredCount = (clone $baseQuery)->where('current_status', Shipment::STATUS_DELIVERED)->count();
        $delayedCount = (clone $baseQuery)->where('is_delayed', true)->count();

        $exceptionQuery = ShipmentException::query()->where('status', '!=', ShipmentException::STATUS_RESOLVED);
        if ($user->isCustomer()) {
            $exceptionQuery->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }
        $openExceptionsCount = $exceptionQuery->count();

        $delayRate = $totalShipments > 0 ? round(($delayedCount / $totalShipments) * 100, 1) : 0;

        $shipmentsWithExceptions = (clone $baseQuery)->whereHas('exceptions')->count();
        $exceptionRate = $totalShipments > 0 ? round(($shipmentsWithExceptions / $totalShipments) * 100, 1) : 0;

        $statusDistribution = (clone $baseQuery)
            ->select('current_status', DB::raw('count(*) as total'))
            ->groupBy('current_status')
            ->pluck('total', 'current_status')
            ->toArray();

        $carrierDistribution = (clone $baseQuery)
            ->join('carriers', 'shipments.carrier_id', '=', 'carriers.id')
            ->select('carriers.name', DB::raw('count(*) as total'))
            ->groupBy('carriers.name')
            ->pluck('total', 'name')
            ->toArray();

        $recentShipments = (clone $baseQuery)
            ->with(['customer', 'carrier', 'origin', 'destination'])
            ->latest()
            ->limit(6)
            ->get();

        $openExceptions = (clone $exceptionQuery)
            ->with(['shipment.origin', 'shipment.destination'])
            ->latest('detected_at')
            ->limit(5)
            ->get();

        $alertThreshold = SystemSetting::getValue('delay_alert_threshold_hours', config('mocargo.delay.alert_threshold_hours', 12));

        $mapShipments = (clone $baseQuery)
            ->with(['customer', 'carrier', 'origin', 'destination', 'latestTrackingEvent'])
            ->get();

        $adminMapShipments = $mapShipments;

        return view('dashboard', compact(
            'totalShipments',
            'inTransitCount',
            'deliveredCount',
            'delayedCount',
            'openExceptionsCount',
            'delayRate',
            'exceptionRate',
            'statusDistribution',
            'carrierDistribution',
            'recentShipments',
            'openExceptions',
            'alertThreshold',
            'mapShipments',
            'adminMapShipments'
        ));
    }
}
