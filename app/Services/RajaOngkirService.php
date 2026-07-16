<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class RajaOngkirService
{
    protected string $url;
    protected string $key;

    public function __construct()
    {
        $this->url = config('services.rajaongkir.url');
        $this->key = config('services.rajaongkir.key');
    }

    protected function client()
    {
        return Http::withHeaders([
            'key' => $this->key,
        ]);
    }

    public function province(): JsonResponse
    {
        dd('MASUK PROVINCE');
    }

    public function city($provinceId)
    {
        return $this->client()
            ->get($this->url . "/destination/city/{$provinceId}")
            ->json();
    }

    public function subdistrict($cityId)
    {
        return $this->client()
            ->get($this->url . "/destination/subdistrict/{$cityId}")
            ->json();
    }

    public function cost($origin, $destination, $weight, $courier)
    {
        return $this->client()
            ->post($this->url . '/calculate/domestic-cost', [
                'origin' => $origin,
                'destination' => $destination,
                'weight' => $weight,
                'courier' => $courier
            ])
            ->json();
    }
}
