<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class ExternalApiService
{
    /**
     * Fetch current weather conditions at given coordinates via Open-Meteo API.
     * Note: Weather is informational operational context only, not a delay prediction proof.
     */
    public function getWeather(float $latitude, float $longitude): array
    {
        $cacheKey = sprintf('mocargo_weather_%.2f_%.2f', $latitude, $longitude);

        return Cache::remember($cacheKey, now()->addMinutes(15), function () use ($latitude, $longitude) {
            $url = config('mocargo.external_apis.open_meteo_url');
            $timeout = config('mocargo.external_apis.timeout_seconds', 5);

            try {
                $response = Http::timeout($timeout)
                    ->retry(1, 200)
                    ->get($url, [
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'current_weather' => 'true',
                    ]);

                if ($response->failed()) {
                    return [
                        'ok' => false,
                        'error' => 'Weather provider returned HTTP ' . $response->status(),
                        'data' => null,
                    ];
                }

                $current = $response->json('current_weather');
                if (empty($current)) {
                    return [
                        'ok' => false,
                        'error' => 'Weather provider returned empty weather payload.',
                        'data' => null,
                    ];
                }

                return [
                    'ok' => true,
                    'error' => null,
                    'data' => [
                        'temperature_c' => $current['temperature'] ?? null,
                        'windspeed_kmh' => $current['windspeed'] ?? null,
                        'weathercode' => $current['weathercode'] ?? null,
                        'condition' => $this->describeWmoCode((int) ($current['weathercode'] ?? -1)),
                        'observed_at' => $current['time'] ?? null,
                        'disclaimer' => 'Informational destination weather only; not a deterministic delay prediction.',
                    ],
                ];
            } catch (Throwable $e) {
                return [
                    'ok' => false,
                    'error' => 'Weather service unavailable or timed out.',
                    'data' => null,
                ];
            }
        });
    }

    /**
     * Geocode a city/port/address query via OpenStreetMap Nominatim.
     */
    public function geocode(string $query): array
    {
        $url = config('mocargo.external_apis.nominatim_url');
        $timeout = config('mocargo.external_apis.timeout_seconds', 5);
        $userAgent = config('mocargo.external_apis.nominatim_user_agent');

        try {
            $response = Http::timeout($timeout)
                ->withHeaders(['User-Agent' => $userAgent])
                ->get($url, [
                    'q' => $query,
                    'format' => 'json',
                    'limit' => 5,
                ]);

            if ($response->failed()) {
                return [
                    'ok' => false,
                    'error' => 'Geocoding provider returned HTTP ' . $response->status(),
                    'results' => [],
                ];
            }

            $items = $response->json();
            if (! is_array($items) || empty($items)) {
                return [
                    'ok' => false,
                    'error' => 'No matching coordinates found for that location.',
                    'results' => [],
                ];
            }

            $results = collect($items)->map(fn (array $item) => [
                'display_name' => $item['display_name'] ?? '',
                'latitude' => isset($item['lat']) ? (float) $item['lat'] : null,
                'longitude' => isset($item['lon']) ? (float) $item['lon'] : null,
            ])->values()->all();

            return [
                'ok' => true,
                'error' => null,
                'results' => $results,
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'error' => 'Geocoding service unavailable or timed out.',
                'results' => [],
            ];
        }
    }

    private function describeWmoCode(int $code): string
    {
        return match (true) {
            $code === 0 => 'Clear Sky',
            in_array($code, [1, 2, 3], true) => 'Partly Cloudy',
            in_array($code, [45, 48], true) => 'Foggy',
            in_array($code, [51, 53, 55, 61, 63, 65], true) => 'Rain',
            in_array($code, [71, 73, 75], true) => 'Snow',
            in_array($code, [80, 81, 82], true) => 'Rain Showers',
            in_array($code, [95, 96, 99], true) => 'Thunderstorm',
            default => 'Variable Conditions',
        };
    }
}
