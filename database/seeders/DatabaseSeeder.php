<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\SystemSetting;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. System Settings (Configurable Delay Thresholds)
        SystemSetting::updateOrCreate(['key' => 'delay_low_max_hours'], [
            'value' => '6',
            'description' => 'Maximum delay hours classified as LOW severity (0 - N hours).',
        ]);
        SystemSetting::updateOrCreate(['key' => 'delay_medium_max_hours'], [
            'value' => '24',
            'description' => 'Maximum delay hours classified as MEDIUM severity (>LOW - N hours; above is HIGH).',
        ]);
        SystemSetting::updateOrCreate(['key' => 'delay_alert_threshold_hours'], [
            'value' => '12',
            'description' => 'Operational alert threshold in hours for priority escalation.',
        ]);

        // 2. Users (Admin, Operator, Customers)
        $admin = User::updateOrCreate(['email' => 'admin@mocargo.test'], [
            'name' => 'Arief Pratama',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN,
            'company_name' => 'MoCargo HQ',
            'phone' => '+62-21-555-0100',
        ]);

        $operator = User::updateOrCreate(['email' => 'operator@mocargo.test'], [
            'name' => 'Siti Rahmawati',
            'password' => Hash::make('password'),
            'role' => User::ROLE_OPERATOR,
            'company_name' => 'MoCargo Operations',
            'phone' => '+62-21-555-0101',
        ]);

        $customer1 = User::updateOrCreate(['email' => 'customer@mocargo.test'], [
            'name' => 'Budi Santoso',
            'password' => Hash::make('password'),
            'role' => User::ROLE_CUSTOMER,
            'company_name' => 'PT Nusantara Retail',
            'phone' => '+62-21-555-0201',
        ]);

        $customer2 = User::updateOrCreate(['email' => 'customer2@mocargo.test'], [
            'name' => 'Elena Vance',
            'password' => Hash::make('password'),
            'role' => User::ROLE_CUSTOMER,
            'company_name' => 'Pacific Tech Imports',
            'phone' => '+65-6555-0302',
        ]);

        // 3. Carriers
        $maersk = Carrier::updateOrCreate(['code' => 'MAEU'], [
            'name' => 'Maersk Line Maritime',
            'service_type' => 'SEA',
            'contact_email' => 'ops@maersk-demo.test',
            'contact_phone' => '+45-3363-3363',
            'is_active' => true,
        ]);

        $sqCargo = Carrier::updateOrCreate(['code' => 'SQC'], [
            'name' => 'Singapore Airlines Cargo',
            'service_type' => 'AIR',
            'contact_email' => 'cargo@sq-demo.test',
            'contact_phone' => '+65-6541-6666',
            'is_active' => true,
        ]);

        $dhl = Carrier::updateOrCreate(['code' => 'DHLGF'], [
            'name' => 'DHL Global Forwarding',
            'service_type' => 'MULTIMODAL',
            'contact_email' => 'tracking@dhl-demo.test',
            'contact_phone' => '+49-228-1820',
            'is_active' => true,
        ]);

        $jne = Carrier::updateOrCreate(['code' => 'JNEC'], [
            'name' => 'JNE Cargo Express',
            'service_type' => 'LAND',
            'contact_email' => 'freight@jne-demo.test',
            'contact_phone' => '+62-21-2927-8888',
            'is_active' => true,
        ]);

        // 4. Locations with Accurate Coordinates
        $jktPort = Location::updateOrCreate(['code' => 'IDJKT-PORT'], [
            'name' => 'Tanjung Priok Port',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'type' => 'PORT',
            'latitude' => -6.1025000,
            'longitude' => 106.8803000,
        ]);

        $sinPort = Location::updateOrCreate(['code' => 'SGSIN-PORT'], [
            'name' => 'PSA Singapore Terminal',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'type' => 'PORT',
            'latitude' => 1.2644000,
            'longitude' => 103.8220000,
        ]);

        $rtmPort = Location::updateOrCreate(['code' => 'NLRTM-PORT'], [
            'name' => 'Port of Rotterdam',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'type' => 'PORT',
            'latitude' => 51.9244000,
            'longitude' => 4.4777000,
        ]);

        $shaPort = Location::updateOrCreate(['code' => 'CNSHA-PORT'], [
            'name' => 'Port of Shanghai',
            'city' => 'Shanghai',
            'country' => 'China',
            'type' => 'PORT',
            'latitude' => 31.2304000,
            'longitude' => 121.4737000,
        ]);

        $laxPort = Location::updateOrCreate(['code' => 'USLAX-PORT'], [
            'name' => 'Port of Los Angeles',
            'city' => 'Los Angeles',
            'country' => 'United States',
            'type' => 'PORT',
            'latitude' => 33.7405000,
            'longitude' => -118.2719000,
        ]);

        $sydPort = Location::updateOrCreate(['code' => 'AUSYD-PORT'], [
            'name' => 'Port Botany Sydney',
            'city' => 'Sydney',
            'country' => 'Australia',
            'type' => 'PORT',
            'latitude' => -33.9746000,
            'longitude' => 151.2130000,
        ]);

        $cgkHub = Location::updateOrCreate(['code' => 'IDCGK-AIR'], [
            'name' => 'Soekarno-Hatta Cargo Hub',
            'city' => 'Tangerang',
            'country' => 'Indonesia',
            'type' => 'AIRPORT',
            'latitude' => -6.1256000,
            'longitude' => 106.6558000,
        ]);

        $sinAir = Location::updateOrCreate(['code' => 'SGSIN-AIR'], [
            'name' => 'Changi Airfreight Centre',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'type' => 'AIRPORT',
            'latitude' => 1.3644000,
            'longitude' => 103.9915000,
        ]);

        if (Shipment::count() > 0) {
            return;
        }

        $now = Carbon::now();

        // Shipment 1: IN_TRANSIT + HIGH DELAY (Customs Hold in Singapore)
        $s1 = Shipment::create([
            'shipment_number' => 'MCG-2026-0001',
            'customer_id' => $customer1->id,
            'carrier_id' => $maersk->id,
            'origin_location_id' => $jktPort->id,
            'destination_location_id' => $rtmPort->id,
            'cargo_type' => 'Consumer Electronics & Retail Goods',
            'weight_kg' => 14500.00,
            'volume_cbm' => 42.50,
            'expected_departure_at' => $now->copy()->subDays(10),
            'expected_arrival_at' => $now->copy()->addDays(4),
            'estimated_arrival_at' => $now->copy()->addDays(5)->addHours(12),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'is_delayed' => true,
            'delay_hours' => 36.00,
            'delay_severity' => 'HIGH',
            'delay_reason' => 'Estimated arrival exceeds expected arrival by 36.0 hours (> 24h threshold).',
            'notes' => 'Priority retail stock for Q4 distribution.',
            'created_by' => $operator->id,
        ]);

        ShipmentItem::create([
            'shipment_id' => $s1->id,
            'item_name' => 'Smart Display Units 27"',
            'sku' => 'ELC-SD27-900',
            'quantity' => 320,
            'weight_kg' => 9500,
            'volume_cbm' => 28.0,
            'cargo_category' => 'Electronics',
        ]);
        ShipmentItem::create([
            'shipment_id' => $s1->id,
            'item_name' => 'Wireless Audio Hubs',
            'sku' => 'ELC-WAH-220',
            'quantity' => 500,
            'weight_kg' => 5000,
            'volume_cbm' => 14.5,
            'cargo_category' => 'Electronics',
        ]);

        TrackingEvent::create([
            'shipment_id' => $s1->id,
            'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
            'status' => Shipment::STATUS_CREATED,
            'location_name' => $jktPort->name,
            'location_id' => $jktPort->id,
            'latitude' => $jktPort->latitude,
            'longitude' => $jktPort->longitude,
            'description' => 'Shipment order registered in MoCargo.',
            'occurred_at' => $now->copy()->subDays(11),
            'created_by' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s1->id,
            'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
            'status' => Shipment::STATUS_BOOKED,
            'location_name' => $jktPort->name,
            'location_id' => $jktPort->id,
            'latitude' => $jktPort->latitude,
            'longitude' => $jktPort->longitude,
            'description' => 'Vessel slot confirmed with Maersk Line Maritime.',
            'occurred_at' => $now->copy()->subDays(10)->addHours(4),
            'created_by' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s1->id,
            'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
            'status' => Shipment::STATUS_PICKED_UP,
            'location_name' => $jktPort->name,
            'location_id' => $jktPort->id,
            'latitude' => $jktPort->latitude,
            'longitude' => $jktPort->longitude,
            'description' => 'Container gated in at Tanjung Priok Port.',
            'occurred_at' => $now->copy()->subDays(9),
            'created_by' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s1->id,
            'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
            'status' => Shipment::STATUS_IN_TRANSIT,
            'location_name' => $sinPort->name,
            'location_id' => $sinPort->id,
            'latitude' => $sinPort->latitude,
            'longitude' => $sinPort->longitude,
            'description' => 'Transshipment vessel arrived at PSA Singapore Terminal.',
            'occurred_at' => $now->copy()->subDays(5),
            'created_by' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s1->id,
            'event_type' => TrackingEvent::TYPE_EXCEPTION,
            'status' => Shipment::STATUS_IN_TRANSIT,
            'location_name' => $sinPort->name,
            'location_id' => $sinPort->id,
            'latitude' => $sinPort->latitude,
            'longitude' => $sinPort->longitude,
            'description' => 'Exception [CUSTOMS_HOLD]: Additional HS-code inspection requested at Singapore transshipment hub.',
            'occurred_at' => $now->copy()->subDays(2),
            'created_by' => $operator->id,
        ]);

        ShipmentException::create([
            'shipment_id' => $s1->id,
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'status' => ShipmentException::STATUS_INVESTIGATING,
            'title' => 'Transshipment Customs Inspection Hold',
            'description' => 'Singapore Customs requested supplemental commercial invoice verification for lithium battery components.',
            'detected_at' => $now->copy()->subDays(2),
            'reported_by' => $operator->id,
        ]);

        // Shipment 2: IN_TRANSIT + ON TIME
        $s2 = Shipment::create([
            'shipment_number' => 'MCG-2026-0002',
            'customer_id' => $customer1->id,
            'carrier_id' => $sqCargo->id,
            'origin_location_id' => $cgkHub->id,
            'destination_location_id' => $sydPort->id,
            'cargo_type' => 'Pharmaceutical Cold Chain',
            'weight_kg' => 2400.00,
            'volume_cbm' => 11.20,
            'expected_departure_at' => $now->copy()->subDays(2),
            'expected_arrival_at' => $now->copy()->addDays(1),
            'estimated_arrival_at' => $now->copy()->addDays(1)->subHours(2),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'is_delayed' => false,
            'delay_hours' => 0,
            'delay_severity' => 'NONE',
            'delay_reason' => 'On schedule (ETA is within expected arrival window).',
            'created_by' => $operator->id,
        ]);
        ShipmentItem::create([
            'shipment_id' => $s2->id,
            'item_name' => 'Thermal Medical Kits',
            'sku' => 'MED-TMK-401',
            'quantity' => 120,
            'weight_kg' => 2400,
            'volume_cbm' => 11.2,
            'cargo_category' => 'Healthcare',
        ]);
        TrackingEvent::create([
            'shipment_id' => $s2->id,
            'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
            'status' => Shipment::STATUS_CREATED,
            'location_name' => $cgkHub->name,
            'location_id' => $cgkHub->id,
            'latitude' => $cgkHub->latitude,
            'longitude' => $cgkHub->longitude,
            'description' => 'Airfreight booking initiated.',
            'occurred_at' => $now->copy()->subDays(3),
            'created_by' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s2->id,
            'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
            'status' => Shipment::STATUS_IN_TRANSIT,
            'location_name' => $sinAir->name,
            'location_id' => $sinAir->id,
            'latitude' => $sinAir->latitude,
            'longitude' => $sinAir->longitude,
            'description' => 'Cargo cleared Changi Airfreight Centre and departed for Sydney.',
            'occurred_at' => $now->copy()->subHours(14),
            'created_by' => $operator->id,
        ]);

        // Shipment 3: DELIVERED (Terminal, On-Time)
        $s3 = Shipment::create([
            'shipment_number' => 'MCG-2026-0003',
            'customer_id' => $customer1->id,
            'carrier_id' => $jne->id,
            'origin_location_id' => $jktPort->id,
            'destination_location_id' => $cgkHub->id,
            'cargo_type' => 'Industrial Spare Parts',
            'weight_kg' => 890.00,
            'volume_cbm' => 4.50,
            'expected_departure_at' => $now->copy()->subDays(6),
            'expected_arrival_at' => $now->copy()->subDays(4),
            'estimated_arrival_at' => $now->copy()->subDays(4),
            'actual_arrival_at' => $now->copy()->subDays(4)->subHours(1),
            'current_status' => Shipment::STATUS_DELIVERED,
            'is_delayed' => false,
            'delay_hours' => 0,
            'delay_severity' => 'NONE',
            'delay_reason' => 'Delivered on time.',
            'created_by' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s3->id,
            'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
            'status' => Shipment::STATUS_CREATED,
            'location_name' => $jktPort->name,
            'location_id' => $jktPort->id,
            'latitude' => $jktPort->latitude,
            'longitude' => $jktPort->longitude,
            'description' => 'Shipment created.',
            'occurred_at' => $now->copy()->subDays(6),
            'created_by' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s3->id,
            'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
            'status' => Shipment::STATUS_DELIVERED,
            'location_name' => $cgkHub->name,
            'location_id' => $cgkHub->id,
            'latitude' => $cgkHub->latitude,
            'longitude' => $cgkHub->longitude,
            'description' => 'Proof of delivery signed at Soekarno-Hatta Cargo Hub.',
            'occurred_at' => $now->copy()->subDays(4)->subHours(1),
            'created_by' => $operator->id,
        ]);

        // Shipment 4: Customer 2 - IN_TRANSIT + MEDIUM DELAY (Weather Delay)
        $s4 = Shipment::create([
            'shipment_number' => 'MCG-2026-0004',
            'customer_id' => $customer2->id,
            'carrier_id' => $dhl->id,
            'origin_location_id' => $shaPort->id,
            'destination_location_id' => $laxPort->id,
            'cargo_type' => 'Semiconductor Equipment',
            'weight_kg' => 8200.00,
            'volume_cbm' => 26.00,
            'expected_departure_at' => $now->copy()->subDays(8),
            'expected_arrival_at' => $now->copy()->addDays(3),
            'estimated_arrival_at' => $now->copy()->addDays(3)->addHours(14),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'is_delayed' => true,
            'delay_hours' => 14.00,
            'delay_severity' => 'MEDIUM',
            'delay_reason' => 'Estimated arrival exceeds expected arrival by 14.0 hours (> 6h and <= 24h threshold).',
            'created_by' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s4->id,
            'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
            'status' => Shipment::STATUS_IN_TRANSIT,
            'location_name' => $shaPort->name,
            'location_id' => $shaPort->id,
            'latitude' => $shaPort->latitude,
            'longitude' => $shaPort->longitude,
            'description' => 'Departed Port of Shanghai en route to Los Angeles.',
            'occurred_at' => $now->copy()->subDays(7),
            'created_by' => $operator->id,
        ]);
        ShipmentException::create([
            'shipment_id' => $s4->id,
            'exception_type' => 'WEATHER_DELAY',
            'severity' => 'MEDIUM',
            'status' => ShipmentException::STATUS_OPEN,
            'title' => 'North Pacific Storm Rerouting',
            'description' => 'Vessel speed reduced due to high swells along the North Pacific corridor.',
            'detected_at' => $now->copy()->subDays(1),
            'reported_by' => $operator->id,
        ]);

        // Shipment 5: BOOKED (Low Delay)
        $s5 = Shipment::create([
            'shipment_number' => 'MCG-2026-0005',
            'customer_id' => $customer2->id,
            'carrier_id' => $maersk->id,
            'origin_location_id' => $sinPort->id,
            'destination_location_id' => $sydPort->id,
            'cargo_type' => 'Solar Inverter Panels',
            'weight_kg' => 11200.00,
            'volume_cbm' => 34.00,
            'expected_departure_at' => $now->copy()->addHours(12),
            'expected_arrival_at' => $now->copy()->addDays(7),
            'estimated_arrival_at' => $now->copy()->addDays(7)->addHours(4),
            'current_status' => Shipment::STATUS_BOOKED,
            'is_delayed' => true,
            'delay_hours' => 4.00,
            'delay_severity' => 'LOW',
            'delay_reason' => 'Estimated arrival exceeds expected arrival by 4.0 hours (0 - 6h threshold).',
            'created_by' => $admin->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s5->id,
            'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
            'status' => Shipment::STATUS_BOOKED,
            'location_name' => $sinPort->name,
            'location_id' => $sinPort->id,
            'latitude' => $sinPort->latitude,
            'longitude' => $sinPort->longitude,
            'description' => 'Carrier booking confirmed; awaiting container pickup.',
            'occurred_at' => $now->copy()->subHours(6),
            'created_by' => $admin->id,
        ]);

        // Shipment 6: PICKED_UP
        $s6 = Shipment::create([
            'shipment_number' => 'MCG-2026-0006',
            'customer_id' => $customer1->id,
            'carrier_id' => $dhl->id,
            'origin_location_id' => $jktPort->id,
            'destination_location_id' => $shaPort->id,
            'cargo_type' => 'Textile & Apparel',
            'weight_kg' => 5400.00,
            'volume_cbm' => 19.80,
            'expected_departure_at' => $now->copy()->addHours(6),
            'expected_arrival_at' => $now->copy()->addDays(6),
            'estimated_arrival_at' => $now->copy()->addDays(6),
            'current_status' => Shipment::STATUS_PICKED_UP,
            'is_delayed' => false,
            'delay_hours' => 0,
            'delay_severity' => 'NONE',
            'delay_reason' => 'On schedule.',
            'created_by' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s6->id,
            'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
            'status' => Shipment::STATUS_PICKED_UP,
            'location_name' => $jktPort->name,
            'location_id' => $jktPort->id,
            'latitude' => $jktPort->latitude,
            'longitude' => $jktPort->longitude,
            'description' => 'Cargo picked up from shipper warehouse and staged at port.',
            'occurred_at' => $now->copy()->subHours(3),
            'created_by' => $operator->id,
        ]);

        // Notifications
        Notification::create([
            'user_id' => $customer1->id,
            'shipment_id' => $s1->id,
            'type' => 'EXCEPTION',
            'title' => 'Customs Hold on MCG-2026-0001',
            'message' => 'Your shipment MCG-2026-0001 is experiencing a HIGH severity customs hold at PSA Singapore Terminal.',
        ]);
        Notification::create([
            'user_id' => $customer1->id,
            'shipment_id' => $s3->id,
            'type' => 'DELIVERED',
            'title' => 'Shipment MCG-2026-0003 Delivered',
            'message' => 'Your shipment MCG-2026-0003 arrived on time at Soekarno-Hatta Cargo Hub.',
            'read_at' => $now->copy()->subDays(3),
        ]);
        Notification::create([
            'user_id' => $customer2->id,
            'shipment_id' => $s4->id,
            'type' => 'DELAY',
            'title' => 'Weather Delay Alert: MCG-2026-0004',
            'message' => 'Shipment MCG-2026-0004 has a 14.0-hour delay due to North Pacific weather rerouting.',
        ]);

        // Audit Logs
        AuditLog::create([
            'user_id' => $operator->id,
            'action' => 'SHIPMENT_CREATED',
            'entity_type' => 'Shipment',
            'entity_id' => $s1->id,
            'new_values' => ['shipment_number' => $s1->shipment_number, 'status' => $s1->current_status],
            'ip_address' => '127.0.0.1',
            'created_at' => $now->copy()->subDays(11),
        ]);
        AuditLog::create([
            'user_id' => $operator->id,
            'action' => 'EXCEPTION_REPORTED',
            'entity_type' => 'ShipmentException',
            'entity_id' => 1,
            'new_values' => ['type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'shipment' => $s1->shipment_number],
            'ip_address' => '127.0.0.1',
            'created_at' => $now->copy()->subDays(2),
        ]);
    }
}
