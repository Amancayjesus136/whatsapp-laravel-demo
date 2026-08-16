<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class LeagueOfLegendsService
{
    private string $baseUrl;
    private string $version;
    private string $locale;

    public function __construct()
    {
        $this->baseUrl = rtrim(
            config('services.league.url'),
            '/'
        );

        $this->version = config(
            'services.league.version'
        );

        $this->locale = config(
            'services.league.locale'
        );
    }

    /**
     * Obtener información de un campeón.
     */
    public function getChampion(string $champion): ?array
    {
        $champion = trim($champion);

        $url = "{$this->baseUrl}/{$this->version}/data/{$this->locale}/champion/{$champion}.json";

        $response = Http::timeout(10)->get($url);

        if ($response->failed()) {
            return null;
        }

        $data = $response->json();

        if (!isset($data['data'][$champion])) {
            return null;
        }

        return $data['data'][$champion];
    }

    /**
     * Obtener todos los campeones.
     */
    public function getChampions(): ?array
    {
        $url = "{$this->baseUrl}/{$this->version}/data/{$this->locale}/champion.json";

        $response = Http::timeout(10)->get($url);

        if ($response->failed()) {
            return null;
        }

        return $response->json();
    }

    /**
     * Buscar campeón ignorando mayúsculas/minúsculas.
     */
    public function findChampion(string $name): ?array
    {
        $data = $this->getChampions();

        if (!$data || !isset($data['data'])) {
            return null;
        }

        foreach ($data['data'] as $champion) {

            if (
                strtolower($champion['name']) ===
                strtolower(trim($name))
            ) {
                return $champion;
            }

            if (
                strtolower($champion['id']) ===
                strtolower(trim($name))
            ) {
                return $champion;
            }
        }

        return null;
    }
}
