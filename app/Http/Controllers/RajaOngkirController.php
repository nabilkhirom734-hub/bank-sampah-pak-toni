<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Proxy tipis antara halaman Merchandise publik dan API RajaOngkir (Komerce).
 *
 * Semua request ke API eksternal dikerjakan di sini (server-side) supaya
 * API key tidak bocor ke browser. Response di-cache supaya tidak hammering
 * API saat banyak user buka halaman yang sama secara bersamaan.
 *
 * Base URL : https://rajaongkir.komerce.id/api/v1/
 * Auth     : header  key: {API_KEY}
 * Docs     : https://rajaongkir.com/docs
 */
class RajaOngkirController extends Controller
{
    private const BASE_URL = 'https://rajaongkir.komerce.id/api/v1/';

    private const CACHE_TTL_PROVINCE    = 60 * 24; // 24 jam (data jarang berubah)
    private const CACHE_TTL_CITY        = 60 * 24;
    private const CACHE_TTL_SUBDISTRICT = 60 * 24;
    private const CACHE_TTL_COST        = 15;       // 15 menit

    private function apiKey(): string
    {
        return (string) config('services.rajaongkir.key', '');
    }

    private function hasApiKey(): bool
    {
        return $this->apiKey() !== '';
    }

    private function getLocalProvinces(): array
    {
        $path = storage_path('app/rajaongkir/provinces.json');
        if (file_exists($path)) {
            $data = json_decode(file_get_contents($path), true) ?? [];
            return array_map(function ($prov) {
                return [
                    'province_id' => (string)($prov['id'] ?? ''),
                    'province' => $prov['name'] ?? ''
                ];
            }, $data);
        }
        return [];
    }

    private function getLocalCities(string $provinceId): array
    {
        $path = storage_path('app/rajaongkir/cities.json');
        if (file_exists($path)) {
            $cities = json_decode(file_get_contents($path), true) ?? [];
            $filtered = array_filter($cities, function ($city) use ($provinceId) {
                return (string)($city['province_id'] ?? '') === (string)$provinceId;
            });
            return array_map(function ($city) {
                return [
                    'city_id' => (string)($city['id'] ?? ''),
                    'city_name' => $city['city_name'] ?? '',
                    'type' => $city['type'] ?? ''
                ];
            }, array_values($filtered));
        }
        return [];
    }

    private function getLocalSubdistricts(string $cityId): array
    {
        $path = storage_path('app/rajaongkir/kecamatan.json');
        if (file_exists($path)) {
            $kecamatans = json_decode(file_get_contents($path), true) ?? [];
            $filtered = array_filter($kecamatans, function ($kec) use ($cityId) {
                return (string)($kec['city_id'] ?? '') === (string)$cityId;
            });
            return array_map(function ($kec) {
                return [
                    'subdistrict_id' => (string)($kec['id'] ?? ''),
                    'subdistrict_name' => $kec['subdistrict_name'] ?? ''
                ];
            }, array_values($filtered));
        }
        return [];
    }

    private function getMockCost(string $courier, int $weight): array
    {
        $weightKg = ceil($weight / 1000);
        $courier = strtolower($courier);
        
        $mockServices = [
            'jne' => [
                ['service' => 'OKE', 'description' => 'Ongkos Kirim Ekonomis', 'cost' => 12000 * $weightKg, 'etd' => '3-5 hari'],
                ['service' => 'REG', 'description' => 'Layanan Reguler', 'cost' => 15000 * $weightKg, 'etd' => '1-2 hari'],
                ['service' => 'YES', 'description' => 'Yakin Esok Sampai', 'cost' => 25000 * $weightKg, 'etd' => '1 hari'],
            ],
            'jnt' => [
                ['service' => 'EZ', 'description' => 'Regular Service', 'cost' => 14000 * $weightKg, 'etd' => '2-3 hari'],
            ],
            'sicepat' => [
                ['service' => 'SIUNTUNG', 'description' => 'Layanan Reguler SiCepat', 'cost' => 13000 * $weightKg, 'etd' => '1-2 hari'],
                ['service' => 'BEST', 'description' => 'Besok Sampai Tujuan', 'cost' => 22000 * $weightKg, 'etd' => '1 hari'],
            ],
            'pos' => [
                ['service' => 'Pos Reguler', 'description' => 'Pos Reguler', 'cost' => 11000 * $weightKg, 'etd' => '2-4 hari'],
            ],
        ];

        return $mockServices[$courier] ?? [
            ['service' => 'REG', 'description' => 'Layanan Reguler', 'cost' => 15000 * $weightKg, 'etd' => '2-3 hari']
        ];
    }

    /** GET /ongkir/provinsi — Ambil semua provinsi. */
    public function province(): JsonResponse
    {
        if (!$this->hasApiKey()) {
            return response()->json(['data' => $this->getLocalProvinces()]);
        }

        try {
            $data = Cache::remember(
                'rajaongkir:provinces',
                self::CACHE_TTL_PROVINCE,
                function () {
                    $response = Http::withHeaders([
                        'key' => $this->apiKey(),
                    ])->get(self::BASE_URL . 'destination/province');

                    if ($response->successful()) {
                        $json = $response->json();
                        if (isset($json['meta']) && $json['meta']['code'] == 429) {
                            throw new \Exception("Daily Limit Exceeded");
                        }
                        return $json;
                    }
                    throw new \Exception("API Error: " . $response->status());
                }
            );

            if (empty($data['data'])) {
                throw new \Exception("Invalid or empty data from API");
            }

            return response()->json($data);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("RajaOngkir provinces API call failed: " . $e->getMessage() . ". Falling back to local data.");
            return response()->json(['data' => $this->getLocalProvinces()]);
        }
    }

    /** GET /ongkir/kota/{id} — Ambil kota/kabupaten berdasarkan province_id. */
    public function city(string $id): JsonResponse
    {
        if (!$this->hasApiKey()) {
            return response()->json(['data' => $this->getLocalCities($id)]);
        }

        try {
            $data = Cache::remember("rajaongkir:cities:{$id}", self::CACHE_TTL_CITY, function () use ($id) {
                $response = Http::withHeaders([
                    'key' => $this->apiKey(),
                ])->get(self::BASE_URL . "destination/city/{$id}");

                if ($response->successful()) {
                    $json = $response->json();
                    if (isset($json['meta']) && $json['meta']['code'] == 429) {
                        throw new \Exception("Daily Limit Exceeded");
                    }
                    return $json;
                }
                throw new \Exception("API Error: " . $response->status());
            });

            if (empty($data['data'])) {
                throw new \Exception("Invalid or empty data from API");
            }

            return response()->json($data);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("RajaOngkir cities API call failed: " . $e->getMessage() . ". Falling back to local data.");
            return response()->json(['data' => $this->getLocalCities($id)]);
        }
    }

    /** GET /ongkir/kecamatan/{id} — Ambil kecamatan berdasarkan city_id. */
    public function subdistrict(string $cityId): JsonResponse
    {
        if (!$this->hasApiKey()) {
            return response()->json(['data' => $this->getLocalSubdistricts($cityId)]);
        }

        try {
            $data = Cache::remember(
                "rajaongkir:subdistricts:{$cityId}",
                self::CACHE_TTL_SUBDISTRICT,
                function () use ($cityId) {
                    $response = Http::withHeaders([
                        'key' => $this->apiKey(),
                    ])->get(self::BASE_URL . "destination/district/{$cityId}");

                    if ($response->successful()) {
                        $json = $response->json();
                        if (isset($json['meta']) && $json['meta']['code'] == 429) {
                            throw new \Exception("Daily Limit Exceeded");
                        }
                        return $json;
                    }
                    throw new \Exception("API Error: " . $response->status());
                }
            );

            if (empty($data['data'])) {
                throw new \Exception("Invalid or empty data from API");
            }

            return response()->json($data);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("RajaOngkir subdistricts API call failed: " . $e->getMessage() . ". Falling back to local data.");
            return response()->json(['data' => $this->getLocalSubdistricts($cityId)]);
        }
    }

    /**
     * POST /ongkir/hitung — Hitung ongkos kirim.
     */
    public function cost(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'origin'      => ['required', 'string'],
            'destination' => ['required', 'string'],
            'weight'      => ['required', 'integer', 'min:1'],
            'courier'     => ['required', 'string'],
        ]);

        $allCouriers = ['jne', 'jnt', 'sicepat', 'pos', 'anteraja', 'ninja', 'lion', 'wahana', 'rpx', 'ide'];
        $couriers    = $validated['courier'] === 'all' ? $allCouriers : [$validated['courier']];

        if (!$this->hasApiKey()) {
            $allServices = [];
            foreach ($couriers as $courier) {
                $services = $this->getMockCost($courier, $validated['weight']);
                foreach ($services as &$svc) {
                    $svc['_courier'] = strtoupper($courier);
                }
                $allServices = array_merge($allServices, $services);
            }
            return response()->json(['data' => ['services' => $allServices]]);
        }

        $cacheKey = 'rajaongkir:cost:' . md5(implode('|', [
            $validated['origin'],
            $validated['destination'],
            $validated['weight'],
            $validated['courier'],
        ]));

        try {
            $data = Cache::remember($cacheKey, self::CACHE_TTL_COST, function () use ($validated, $couriers) {
                $allServices = [];

                foreach ($couriers as $courier) {
                    $response = Http::withHeaders([
                        'key' => $this->apiKey(),
                    ])->post(self::BASE_URL . 'calculate/domestic-cost', [
                        'origin'      => $validated['origin'],
                        'destination' => $validated['destination'],
                        'weight'      => $validated['weight'],
                        'courier'     => $courier,
                    ]);

                    if ($response->successful()) {
                        $json = $response->json();
                        if (isset($json['meta']) && $json['meta']['code'] == 429) {
                            throw new \Exception("Daily Limit Exceeded");
                        }
                        $services = $json['data']['services'] ?? $json['data']['costs'] ?? [];

                        foreach ($services as &$svc) {
                            $svc['_courier'] = strtoupper($courier);
                        }
                        unset($svc);

                        $allServices = array_merge($allServices, $services);
                    } else {
                        throw new \Exception("API Error: " . $response->status());
                    }
                }

                return ['data' => ['services' => $allServices]];
            });

            return response()->json($data);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("RajaOngkir cost API call failed: " . $e->getMessage() . ". Falling back to mock data.");
            
            $allServices = [];
            foreach ($couriers as $courier) {
                $services = $this->getMockCost($courier, $validated['weight']);
                foreach ($services as &$svc) {
                    $svc['_courier'] = strtoupper($courier);
                }
                $allServices = array_merge($allServices, $services);
            }
            return response()->json(['data' => ['services' => $allServices]]);
        }
    }
}
