# MoCargo — Global Shipment Visibility & Tracking Platform

MoCargo is a full-stack **Laravel 10 + MySQL** logistics visibility platform designed with an orange-and-white gradient UI, strict backend business rules, deterministic ETA/delay evaluation, interactive OpenStreetMap tracking, and a Sanctum-secured REST API.

## Problem & Solution
- **Fragmented Visibility**: Centralizes shipments, carriers, hubs, cargo items, and append-only tracking events in a single MySQL schema.
- **Uncontrolled Status Changes**: Enforces a state-machine transition workflow (`CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`) inside `ShipmentService` and `TrackingService`.
- **Hidden Delays & Exceptions**: Uses deterministic `EtaService` rules (`LOW` 0–6h, `MEDIUM` >6–24h, `HIGH` >24h, configurable via Admin Settings) and centralized `ExceptionService` workflows (`OPEN → INVESTIGATING → RESOLVED`).
- **Role-Based Access Control**: Enforces `admin`, `operator`, and `customer` permissions server-side across all Web routes, Policies, and REST API endpoints.

## Tech Stack
- **Backend**: PHP 8.1+, Laravel 10, Laravel Sanctum, Eloquent ORM
- **Database**: MySQL 8.0+
- **Frontend**: Blade Templates, Tailwind CSS, Chart.js, Leaflet.js + OpenStreetMap
- **External APIs**: Open-Meteo Weather API & OpenStreetMap Nominatim Geocoding (via Laravel HTTP Client with timeout & graceful error handling)
- **Testing**: PHPUnit (`tests/Unit/EtaServiceTest.php`, `tests/Feature/MoCargoApiTest.php`)

## Setup Instructions
1. Clone repository & install dependencies:
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```
2. Configure MySQL in `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=mocargo
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Create the database `mocargo`, run migrations and seed demo data:
   ```bash
   php artisan migrate --seed
   ```
4. Start the local server:
   ```bash
   php artisan serve
   ```

## Demo Accounts (Password: `password`)
| Role | Email | Capabilities |
| :--- | :--- | :--- |
| **Administrator** | `admin@mocargo.test` | Full access: users/roles, carriers, locations, delay thresholds, audit logs, all shipments |
| **Logistics Operator** | `operator@mocargo.test` | Create/update shipments, append tracking events, manage exceptions |
| **Customer** | `customer@mocargo.test` | View own shipments, timeline, map, notifications, and exceptions |

## Running Automated Tests
```bash
php artisan test
```

## API & Architecture Documentation
- Architecture & ERD: [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md)
- Postman Collection: [`docs/MoCargo.postman_collection.json`](docs/MoCargo.postman_collection.json)

## Attribution
- Built on the [Laravel](https://laravel.com) framework.
- Map tiles & geocoding powered by [OpenStreetMap](https://www.openstreetmap.org/copyright) & [Leaflet.js](https://leafletjs.com/).
- Destination weather powered by [Open-Meteo](https://open-meteo.com/).
- Charts powered by [Chart.js](https://www.chartjs.org/).
