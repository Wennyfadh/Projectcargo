<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class NearbyPlacesController extends Controller
{
    /**
     * Return detected businesses / registered places for the visible map area.
     * Uses Google Places API if configured, otherwise falls back to OpenStreetMap Overpass API
     * at close-up zoom (>= 15) with safe caching and silent graceful degradation on quota/timeout.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'zoom' => ['nullable', 'integer', 'between:1,22'],
            'south' => ['nullable', 'numeric', 'between:-90,90'],
            'west' => ['nullable', 'numeric', 'between:-180,180'],
            'north' => ['nullable', 'numeric', 'between:-90,90'],
            'east' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $lat = round((float) $validated['lat'], 4);
        $lng = round((float) $validated['lng'], 4);
        $zoom = (int) ($validated['zoom'] ?? 15);

        if ($zoom < 14) {
            return response()->json([
                'provider' => 'local',
                'places' => [],
            ]);
        }

        $googleKey = config('services.maps.google_maps_key');
        if (! empty($googleKey)) {
            $cacheKey = "places:google:{$lat}:{$lng}:{$zoom}";
            $places = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($lat, $lng, $zoom, $googleKey) {
                return $this->fetchGooglePlaces($lat, $lng, $zoom, $googleKey);
            });

            return response()->json([
                'provider' => 'google_places',
                'places' => $places,
            ]);
        }

        // OpenStreetMap Overpass API fallback for close-up business/POI detection (zoom >= 15)
        if ($zoom >= 15 && isset($validated['south'], $validated['west'], $validated['north'], $validated['east'])) {
            $s = round((float) $validated['south'], 4);
            $w = round((float) $validated['west'], 4);
            $n = round((float) $validated['north'], 4);
            $e = round((float) $validated['east'], 4);

            // Guard against overly large bounding boxes
            if (abs($n - $s) <= 0.15 && abs($e - $w) <= 0.15) {
                $cacheKey = "places:overpass:{$s}:{$w}:{$n}:{$e}";
                $places = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($s, $w, $n, $e) {
                    return $this->fetchOverpassPlaces($s, $w, $n, $e);
                });

                return response()->json([
                    'provider' => 'overpass',
                    'places' => $places,
                ]);
            }
        }

        return response()->json([
            'provider' => 'local',
            'places' => [],
        ]);
    }

    private function fetchGooglePlaces(float $lat, float $lng, int $zoom, string $apiKey): array
    {
        try {
            $radius = $zoom >= 18 ? 350 : ($zoom >= 16 ? 700 : 1200);
            $response = Http::timeout(4)->get('https://maps.googleapis.com/maps/api/place/nearbysearch/json', [
                'location' => "{$lat},{$lng}",
                'radius' => $radius,
                'key' => $apiKey,
            ]);

            if (! $response->ok()) {
                return [];
            }

            $results = $response->json('results', []);
            if (! is_array($results)) {
                return [];
            }

            $mapped = [];
            foreach (array_slice($results, 0, 20) as $item) {
                $pLat = $item['geometry']['location']['lat'] ?? null;
                $pLng = $item['geometry']['location']['lng'] ?? null;
                if ($pLat === null || $pLng === null) {
                    continue;
                }

                $type = $item['types'][0] ?? 'business';
                $mapped[] = [
                    'name' => (string) ($item['name'] ?? 'Place'),
                    'category' => $this->mapGoogleCategory($type),
                    'category_label' => ucwords(str_replace('_', ' ', $type)),
                    'rating' => isset($item['rating']) ? (float) $item['rating'] : null,
                    'reviews_count' => isset($item['user_ratings_total']) ? (int) $item['user_ratings_total'] : null,
                    'snippet' => (string) ($item['vicinity'] ?? ''),
                    'lat' => (float) $pLat,
                    'lng' => (float) $pLng,
                ];
            }

            return $mapped;
        } catch (\Throwable) {
            return [];
        }
    }

    private function fetchOverpassPlaces(float $south, float $west, float $north, float $east): array
    {
        try {
            $bbox = "{$south},{$west},{$north},{$east}";
            $query = "[out:json][timeout:4];(node[\"name\"][\"shop\"]({$bbox});node[\"name\"][\"amenity\"~\"cafe|restaurant|bank|fuel|marketplace|pharmacy\"]({$bbox});node[\"name\"][\"office\"]({$bbox});way[\"name\"][\"shop\"]({$bbox}););out center 20;";

            $response = Http::timeout(4)
                ->asForm()
                ->post('https://overpass-api.de/api/interpreter', ['data' => $query]);

            if (! $response->ok()) {
                return [];
            }

            $elements = $response->json('elements', []);
            if (! is_array($elements)) {
                return [];
            }

            $mapped = [];
            foreach (array_slice($elements, 0, 20) as $el) {
                $tags = $el['tags'] ?? [];
                $name = $tags['name'] ?? null;
                $pLat = $el['lat'] ?? ($el['center']['lat'] ?? null);
                $pLng = $el['lon'] ?? ($el['center']['lon'] ?? null);

                if (! $name || $pLat === null || $pLng === null) {
                    continue;
                }

                $rawType = $tags['shop'] ?? ($tags['amenity'] ?? ($tags['office'] ?? 'business'));
                $street = trim(($tags['addr:street'] ?? '') . ' ' . ($tags['addr:housenumber'] ?? ''));

                $mapped[] = [
                    'name' => (string) $name,
                    'category' => $this->mapOsmCategory((string) $rawType),
                    'category_label' => ucwords(str_replace('_', ' ', (string) $rawType)),
                    'rating' => null,
                    'reviews_count' => null,
                    'snippet' => $street !== '' ? $street : ($tags['addr:city'] ?? ''),
                    'lat' => (float) $pLat,
                    'lng' => (float) $pLng,
                ];
            }

            return $mapped;
        } catch (\Throwable) {
            return [];
        }
    }

    private function mapGoogleCategory(string $type): string
    {
        return match (true) {
            str_contains($type, 'cafe') || str_contains($type, 'coffee') => 'cafe',
            str_contains($type, 'restaurant') || str_contains($type, 'food') => 'food',
            str_contains($type, 'store') || str_contains($type, 'supermarket') || str_contains($type, 'mall') => 'store',
            default => 'business',
        };
    }

    private function mapOsmCategory(string $type): string
    {
        return match ($type) {
            'cafe' => 'cafe',
            'restaurant', 'fast_food', 'food_court' => 'food',
            'supermarket', 'convenience', 'mall', 'department_store', 'bakery' => 'store',
            default => 'business',
        };
    }
}
