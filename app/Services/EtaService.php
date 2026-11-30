<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\SystemSetting;
use Carbon\Carbon;

class EtaService
{
    /**
     * Evaluate deterministic ETA & delay metrics for a shipment.
     *
     * Rules:
     * - Compare actual_arrival_at (if delivered) or estimated_arrival_at against expected_arrival_at.
     * - If arrival > expected_arrival_at, mark delayed and compute delay_hours.
     * - Severity thresholds (configurable via system_settings or config/mocargo.php):
     *   0 - low_max_hours (default 6h): LOW
     *   >low_max_hours - medium_max_hours (default 24h): MEDIUM
     *   >medium_max_hours: HIGH
     *
     * @return array{is_delayed: bool, delay_hours: float, delay_severity: string, delay_reason: string}
     */
    public function evaluate(Shipment $shipment): array
    {
        $expected = $shipment->expected_arrival_at;
        $comparison = $shipment->actual_arrival_at ?? $shipment->estimated_arrival_at;

        if (! $expected || ! $comparison) {
            return [
                'is_delayed' => false,
                'delay_hours' => 0.0,
                'delay_severity' => 'NONE',
                'delay_reason' => 'No estimated arrival available for comparison.',
            ];
        }

        $expectedCarbon = Carbon::parse($expected);
        $comparisonCarbon = Carbon::parse($comparison);

        if ($comparisonCarbon->lessThanOrEqualTo($expectedCarbon)) {
            return [
                'is_delayed' => false,
                'delay_hours' => 0.0,
                'delay_severity' => 'NONE',
                'delay_reason' => 'On schedule (ETA is within expected arrival window).',
            ];
        }

        $delayHours = round($expectedCarbon->diffInMinutes($comparisonCarbon) / 60, 2);

        $lowMax = (float) SystemSetting::getValue('delay_low_max_hours', config('mocargo.delay.low_max_hours', 6));
        $mediumMax = (float) SystemSetting::getValue('delay_medium_max_hours', config('mocargo.delay.medium_max_hours', 24));

        if ($delayHours <= $lowMax) {
            $severity = 'LOW';
            $reason = sprintf('Estimated arrival exceeds expected arrival by %.2f hours (0 - %.0fh LOW threshold).', $delayHours, $lowMax);
        } elseif ($delayHours <= $mediumMax) {
            $severity = 'MEDIUM';
            $reason = sprintf('Estimated arrival exceeds expected arrival by %.2f hours (> %.0fh and <= %.0fh MEDIUM threshold).', $delayHours, $lowMax, $mediumMax);
        } else {
            $severity = 'HIGH';
            $reason = sprintf('Estimated arrival exceeds expected arrival by %.2f hours (> %.0fh HIGH threshold).', $delayHours, $mediumMax);
        }

        return [
            'is_delayed' => true,
            'delay_hours' => $delayHours,
            'delay_severity' => $severity,
            'delay_reason' => $reason,
        ];
    }

    public function applyAndSave(Shipment $shipment): Shipment
    {
        $metrics = $this->evaluate($shipment);
        $shipment->fill($metrics);
        $shipment->save();

        return $shipment;
    }
}
