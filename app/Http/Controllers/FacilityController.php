<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsRecorder;
use App\Services\Facilities\FacilityService;
use App\Services\GeoIpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

/**
 * Searches use POST so positions and addresses stay out of URLs and access logs.
 * Neither is stored by the application.
 */
class FacilityController extends Controller
{
    public function __construct(
        private FacilityService $facilities,
        private GeoIpService $geoIp
    ) {}

    public function index()
    {
        return view('facilities');
    }

    /**
     * Resolve visitor coordinates from IP address (supports IPv4, IPv6, reverse proxies & Cloudflare).
     * Never invents or guesses a default city on failure.
     */
    public function locate(Request $request)
    {
        abort_unless(config('facilities.enabled'), 404);

        $geo = $this->geoIp->resolveGeo($request);
        $countryName = $geo['country'] ?? null;
        if (!$countryName && !empty($geo['country_code'])) {
            $countryName = config('facilities.countries')[strtolower($geo['country_code'])] ?? null;
        }
        $number = $countryName ? (config('triage.emergency_numbers')[$countryName] ?? null) : null;
        $emergency = [
            'number'  => $number ?? config('triage.default_emergency_number'),
            'country' => $number ? $countryName : null,
        ];

        if (!$geo || ($geo['lat'] === 0.0 && $geo['lon'] === 0.0)) {
            return response()->json([
                'success'       => false,
                'error'         => 'ip_unavailable',
                'ip_is_private' => $geo['ip_is_private'] ?? $this->geoIp->isPrivateOrReservedIp($this->geoIp->extractClientIp($request)),
                'emergency'     => $emergency,
            ], 200);
        }

        return response()->json([
            'success'   => true,
            'location'  => [
                'lat'           => $geo['lat'],
                'lon'           => $geo['lon'],
                'city'          => $geo['city'],
                'district'      => $geo['district'],
                'region'        => $geo['region'],
                'country'       => $geo['country'],
                'country_code'  => $geo['country_code'],
                'label'         => $geo['label'],
                'accuracy_km'   => $geo['accuracy_km'],
                'source'        => $geo['source'],
                'ip_is_private' => $geo['ip_is_private'],
            ],
            'emergency' => $emergency,
        ]);
    }

    public function geocode(Request $request)
    {
        abort_unless(config('facilities.enabled'), 404);
        $data = $request->validate(['query' => 'required|string|min:3|max:200', 'lang' => 'nullable|string|max:5']);

        try {
            return response()->json(['success' => true, 'places' => $this->facilities->geocode(trim($data['query']), $data['lang'] ?? 'en')]);
        } catch (\Throwable $e) {
            $busy = $e->getMessage() === 'busy';

            return response()->json(['success' => false, 'error' => $busy ? 'busy' : 'unavailable'], $busy ? 429 : 503);
        }
    }

    public function search(Request $request)
    {
        abort_unless(config('facilities.enabled'), 404);
        $startedAt = microtime(true);
        $data = $request->validate([
            'lat'         => 'required|numeric|between:-90,90',
            'lon'         => 'required|numeric|between:-180,180',
            'radius'      => ['nullable', Rule::in(config('facilities.radius_km'))],
            'category'    => ['nullable', Rule::in(FacilityService::CATEGORIES)],
            'country'     => 'nullable|string|size:2',
            'auto_expand' => 'nullable|boolean',
        ]);

        // Resolve local emergency number from explicit country code, or cached visitor GeoIP without network wait.
        $country = config('facilities.countries')[strtolower($data['country'] ?? '')] ?? null;
        if (!$country) {
            $clientIp = $this->geoIp->extractClientIp($request);
            $cachedLoc = (string) Cache::get('geoip_location_' . md5($clientIp), '');
            if ($cachedLoc !== '') {
                $parts = explode(',', $cachedLoc);
                $candidate = trim(end($parts));
                if (isset(config('triage.emergency_numbers')[$candidate])) {
                    $country = $candidate;
                }
            }
        }
        $number = config('triage.emergency_numbers')[$country] ?? null;
        $emergency = ['number' => $number ?? config('triage.default_emergency_number'), 'country' => $number ? $country : null];

        try {
            $found = $this->facilities->search(
                (float) $data['lat'], (float) $data['lon'],
                (int) ($data['radius'] ?? config('facilities.default_radius_km')),
                $data['category'] ?? 'care',
                (bool) ($data['auto_expand'] ?? false)
            );
        } catch (\RuntimeException $e) {
            AnalyticsRecorder::medicheck($request, 'nearby', ['success' => false, 'error_code' => 'map_unavailable']);

            return response()->json(['success' => false, 'error' => 'unavailable', 'emergency' => $emergency], 503);
        }

        AnalyticsRecorder::medicheck($request, 'nearby', [
            'providers_returned' => count($found['results']),
            'success'            => true,
            'duration_ms'        => (int) round((microtime(true) - $startedAt) * 1000),
        ]);

        return response()->json(['success' => true, 'emergency' => $emergency] + $found);
    }

    /**
     * Resolve real building/facility photos from Wikimedia/Wikipedia for displayed cards (cached).
     */
    public function photos(Request $request)
    {
        abort_unless(config('facilities.enabled'), 404);
        $data = $request->validate([
            'items'               => 'required|array|max:12',
            'items.*.id'          => 'required|string|max:80',
            'items.*.name'        => 'required|string|max:180',
            'items.*.lat'         => 'required|numeric|between:-90,90',
            'items.*.lon'         => 'required|numeric|between:-180,180',
            'items.*.wikidata'    => 'nullable|string|max:30',
            'items.*.wikipedia'   => 'nullable|string|max:180',
        ]);

        return response()->json([
            'success' => true,
            'photos'  => $this->facilities->resolvePhotos($data['items']),
        ]);
    }
}
