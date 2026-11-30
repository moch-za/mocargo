<?php

namespace Tests\Unit;

use App\Models\Shipment;
use App\Services\EtaService;
use Carbon\Carbon;
use Tests\TestCase;

class EtaServiceTest extends TestCase
{
    public function test_it_marks_shipment_on_time_when_eta_is_before_or_equal_expected(): void
    {
        $service = new EtaService();
        $shipment = new Shipment([
            'expected_arrival_at' => Carbon::parse('2026-12-01 12:00:00'),
            'estimated_arrival_at' => Carbon::parse('2026-12-01 10:00:00'),
        ]);

        $result = $service->evaluate($shipment);

        $this->assertFalse($result['is_delayed']);
        $this->assertEquals(0.0, $result['delay_hours']);
        $this->assertEquals('NONE', $result['delay_severity']);
    }

    public function test_it_classifies_low_medium_and_high_delays_deterministically(): void
    {
        config(['mocargo.delay.low_max_hours' => 6, 'mocargo.delay.medium_max_hours' => 24]);
        $service = new EtaService();

        $expected = Carbon::parse('2026-12-01 12:00:00');

        $low = $service->evaluate(new Shipment([
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected->copy()->addHours(4),
        ]));
        $this->assertTrue($low['is_delayed']);
        $this->assertEquals('LOW', $low['delay_severity']);

        $medium = $service->evaluate(new Shipment([
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected->copy()->addHours(14),
        ]));
        $this->assertEquals('MEDIUM', $medium['delay_severity']);

        $high = $service->evaluate(new Shipment([
            'expected_arrival_at' => $expected,
            'estimated_arrival_at' => $expected->copy()->addHours(36),
        ]));
        $this->assertEquals('HIGH', $high['delay_severity']);
    }
}
