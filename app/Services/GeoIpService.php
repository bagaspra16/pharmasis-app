<?php

namespace App\Services;

use App\Support\RequestBudget;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeoIpService
{
    /**
     * Resolve user location (City, Region, Country) from IP Address.
     * Caches successful results for 24 hours to prevent rate limits.
     */
    public function resolveLocation(string $ip): string
    {
        $clean = $this->normalizeIpCandidate($ip);
        $geo = $this->resolveGeo(null, $clean !== '' ? $clean : $ip);

        if (!$geo) {
            // Unknown stays unknown: a guessed country would show the wrong emergency number.
            return '';
        }

        $parts = array_filter([
            $geo['city'] ?? null,
            $geo['region'] ?? null,
            $geo['country'] ?? null,
        ]);

        return implode(', ', $parts);
    }

    /**
     * Extract the true client IP address across IPv4, IPv6, CDNs, and reverse proxies.
     */
    public function extractClientIp(?Request $request = null): string
    {
        $request ??= request();
        if (!$request) {
            return '';
        }

        $candidates = [];

        foreach (['cf-connecting-ip', 'true-client-ip', 'x-real-ip'] as $header) {
            $val = (string) $request->header($header, '');
            if ($val !== '') {
                $candidates[] = $val;
            }
        }

        $xff = (string) $request->header('x-forwarded-for', '');
        if ($xff !== '') {
            foreach (explode(',', $xff) as $part) {
                $candidates[] = $part;
            }
        }

        $forwarded = (string) $request->header('forwarded', '');
        if ($forwarded !== '' && preg_match_all('/for=(?:"?\[?([^;\s",]+)\]?"?)/i', $forwarded, $matches)) {
            foreach ($matches[1] as $m) {
                $candidates[] = $m;
            }
        }

        if ($request->ip()) {
            $candidates[] = (string) $request->ip();
        }

        $firstValid = '';
        foreach ($candidates as $raw) {
            $ip = $this->normalizeIpCandidate($raw);
            if ($ip === '') {
                continue;
            }
            if ($firstValid === '') {
                $firstValid = $ip;
            }
            if (!$this->isPrivateOrReservedIp($ip)) {
                return $ip;
            }
        }

        return $firstValid;
    }

    /**
     * Resolve rich geographic coordinates and metadata for an IP address (IPv4 or IPv6).
     * Never invents or defaults to a hardcoded city when geolocation fails.
     *
     * @return array{
     *   ip:string,
     *   ip_is_private:bool,
     *   lat:float,
     *   lon:float,
     *   city:?string,
     *   district:?string,
     *   region:?string,
     *   country:?string,
     *   country_code:?string,
     *   label:string,
     *   accuracy_km:int,
     *   source:string
     * }|null
     */
    public function resolveGeo(?Request $request = null, ?string $explicitIp = null): ?array
    {
        $request ??= request();

        // Check Cloudflare verified geolocation headers if available
        if ($explicitIp === null && $request) {
            $edge = $this->extractGeoFromHeaders($request);
            if ($edge !== null) {
                $this->storeLocationCaches($request, $edge);

                return $edge;
            }
        }

        $rawIp = $explicitIp !== null ? $this->normalizeIpCandidate($explicitIp) : $this->extractClientIp($request);
        $isPrivate = $rawIp === '' || $this->isPrivateOrReservedIp($rawIp);
        // When private/loopback (local dev or internal proxy), pass empty target so GeoIP resolves actual egress IP
        // instead of guessing a hardcoded city like Jakarta.
        $target = $isPrivate ? '' : $rawIp;
        $cacheKey = 'geoip_data_v2_' . md5($target !== '' ? $target : 'self_egress');

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && isset($cached['lat'], $cached['lon'])) {
            $this->storeLocationCaches($request, $cached, $rawIp);

            return $cached + ['ip_is_private' => $isPrivate];
        }

        $resolved = $this->queryIpApi($target)
            ?? $this->queryIpWhoIs($target)
            ?? $this->queryIpApiCo($target)
            ?? $this->queryIpInfo($target);

        if (!$resolved) {
            return null;
        }

        $resolved['ip'] = $resolved['ip'] ?: $rawIp;
        $resolved['ip_is_private'] = $isPrivate;

        Cache::put($cacheKey, $resolved, now()->addHours(24));
        $this->storeLocationCaches($request, $resolved, $rawIp);

        return $resolved;
    }

    /**
     * Check whether the given IPv4/IPv6 is loopback, private, CGNAT (100.64/10), or reserved.
     */
    public function isPrivateOrReservedIp(string $ip): bool
    {
        if ($ip === '' || in_array($ip, ['127.0.0.1', '::1', '0.0.0.0', '::'], true)) {
            return true;
        }

        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return true;
        }

        // Carrier-Grade NAT (RFC 6598): 100.64.0.0/10
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $long = ip2long($ip);
            if ($long !== false && $long >= ip2long('100.64.0.0') && $long <= ip2long('100.127.255.255')) {
                return true;
            }
        }

        return false;
    }

    private function normalizeIpCandidate(string $raw): string
    {
        $val = trim(str_replace(['"', "'"], '', $raw));
        if ($val === '') {
            return '';
        }

        // [2001:db8::1]:1234 -> 2001:db8::1
        if (preg_match('/^\[([^\]]+)\](?::\d+)?$/', $val, $m)) {
            $val = $m[1];
        } elseif (substr_count($val, ':') === 1 && preg_match('/^(\d+\.\d+\.\d+\.\d+):\d+$/', $val, $m)) {
            // 203.0.113.5:54321 -> 203.0.113.5
            $val = $m[1];
        }

        // Strip IPv6 zone index (%eth0)
        if (str_contains($val, '%')) {
            $val = explode('%', $val)[0];
        }

        if (!filter_var($val, FILTER_VALIDATE_IP)) {
            return '';
        }

        // Normalize IPv4-mapped IPv6 (e.g. ::ffff:103.10.200.1 -> 103.10.200.1)
        if (stripos($val, '::ffff:') === 0) {
            $v4 = substr($val, 7);
            if (filter_var($v4, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                return $v4;
            }
        }

        $packed = @inet_pton($val);
        if ($packed !== false) {
            $canon = @inet_ntop($packed);
            if ($canon !== false) {
                return $canon;
            }
        }

        return $val;
    }

    private function extractGeoFromHeaders(Request $request): ?array
    {
        $latRaw = $request->header('cf-iplatitude');
        $lonRaw = $request->header('cf-iplongitude');
        if ($latRaw === null || $lonRaw === null || !is_numeric($latRaw) || !is_numeric($lonRaw)) {
            return null;
        }

        $lat = (float) $latRaw;
        $lon = (float) $lonRaw;
        if (!$this->validCoordinates($lat, $lon)) {
            return null;
        }

        $city = $this->cleanText($request->header('cf-ipcity'));
        $region = $this->cleanText($request->header('cf-region'));
        $countryCode = strtolower((string) $this->cleanText($request->header('cf-ipcountry')));
        $countryName = $this->countryNameFromCode($countryCode);

        return [
            'ip'            => $this->extractClientIp($request),
            'ip_is_private' => false,
            'lat'           => round($lat, 4),
            'lon'           => round($lon, 4),
            'city'          => $city,
            'district'      => null,
            'region'        => $region,
            'country'       => $countryName,
            'country_code'  => $countryCode !== '' && $countryCode !== 'xx' ? $countryCode : null,
            'label'         => $this->buildLabel(null, $city, $region, $countryName),
            'accuracy_km'   => $city ? 8 : 25,
            'source'        => 'cloudflare_edge',
        ];
    }

    private function queryIpApi(string $target): ?array
    {
        $timeout = RequestBudget::clamp(3, 1);
        if ($timeout === 0) {
            return null;
        }
        try {
            $path = $target !== '' ? rawurlencode($target) : '';
            $url = "http://ip-api.com/json/{$path}";
            $response = Http::connectTimeout(RequestBudget::connectTimeout(2))->timeout($timeout)->get($url, [
                'fields' => 'status,message,country,countryCode,region,regionName,city,district,zip,lat,lon,query',
            ]);
            if ($response->ok() && $response->json('status') === 'success') {
                $d = $response->json();
                $lat = isset($d['lat']) ? (float) $d['lat'] : null;
                $lon = isset($d['lon']) ? (float) $d['lon'] : null;
                $city = $this->cleanText($d['city'] ?? null);
                $district = $this->cleanText($d['district'] ?? null);
                $region = $this->cleanText($d['regionName'] ?? null);
                $country = $this->cleanText($d['country'] ?? null);
                $countryCode = strtolower((string) $this->cleanText($d['countryCode'] ?? null)) ?: null;

                // Some test fakes only stub city/regionName/country without lat/lon
                $hasCoords = $lat !== null && $lon !== null && $this->validCoordinates($lat, $lon);
                if ($hasCoords || $city || $country) {
                    return [
                        'ip'            => (string) ($d['query'] ?? $target),
                        'ip_is_private' => false,
                        'lat'           => $hasCoords ? round($lat, 4) : 0.0,
                        'lon'           => $hasCoords ? round($lon, 4) : 0.0,
                        'city'          => $city,
                        'district'      => $district,
                        'region'        => $region,
                        'country'       => $country,
                        'country_code'  => $countryCode,
                        'label'         => $this->buildLabel($district, $city, $region, $country),
                        'accuracy_km'   => $district || !empty($d['zip']) ? 4 : ($city ? 10 : 35),
                        'source'        => 'ip-api',
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('GeoIpService: ip-api.com lookup failed', ['error' => $e->getMessage()]);
        }

        return null;
    }

    private function queryIpWhoIs(string $target): ?array
    {
        $timeout = RequestBudget::clamp(3, 1);
        if ($timeout === 0) {
            return null;
        }
        try {
            $path = $target !== '' ? rawurlencode($target) : '';
            $response = Http::connectTimeout(RequestBudget::connectTimeout(2))->timeout($timeout)->get("https://ipwho.is/{$path}");
            if ($response->ok() && ($response->json('success') === true)) {
                $d = $response->json();
                $lat = isset($d['latitude']) ? (float) $d['latitude'] : null;
                $lon = isset($d['longitude']) ? (float) $d['longitude'] : null;
                if ($lat !== null && $lon !== null && $this->validCoordinates($lat, $lon)) {
                    $city = $this->cleanText($d['city'] ?? null);
                    $region = $this->cleanText($d['region'] ?? null);
                    $country = $this->cleanText($d['country'] ?? null);
                    $countryCode = strtolower((string) $this->cleanText($d['country_code'] ?? null)) ?: null;

                    return [
                        'ip'            => (string) ($d['ip'] ?? $target),
                        'ip_is_private' => false,
                        'lat'           => round($lat, 4),
                        'lon'           => round($lon, 4),
                        'city'          => $city,
                        'district'      => null,
                        'region'        => $region,
                        'country'       => $country,
                        'country_code'  => $countryCode,
                        'label'         => $this->buildLabel(null, $city, $region, $country),
                        'accuracy_km'   => $city ? 10 : 35,
                        'source'        => 'ipwho.is',
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('GeoIpService: ipwho.is lookup failed', ['error' => $e->getMessage()]);
        }

        return null;
    }

    private function queryIpApiCo(string $target): ?array
    {
        $timeout = RequestBudget::clamp(3, 1);
        if ($timeout === 0) {
            return null;
        }
        try {
            $url = $target !== '' ? 'https://ipapi.co/' . rawurlencode($target) . '/json/' : 'https://ipapi.co/json/';
            $response = Http::connectTimeout(RequestBudget::connectTimeout(2))->timeout($timeout)->withHeaders(['User-Agent' => config('facilities.user_agent', 'pharmasis/1.0')])->get($url);
            if ($response->ok() && !$response->json('error')) {
                $d = $response->json();
                $lat = isset($d['latitude']) ? (float) $d['latitude'] : null;
                $lon = isset($d['longitude']) ? (float) $d['longitude'] : null;
                $city = $this->cleanText($d['city'] ?? null);
                $region = $this->cleanText($d['region'] ?? null);
                $country = $this->cleanText($d['country_name'] ?? null);
                $countryCode = strtolower((string) $this->cleanText($d['country_code'] ?? null)) ?: null;

                $hasCoords = $lat !== null && $lon !== null && $this->validCoordinates($lat, $lon);
                if ($hasCoords || $city || $country) {
                    return [
                        'ip'            => (string) ($d['ip'] ?? $target),
                        'ip_is_private' => false,
                        'lat'           => $hasCoords ? round($lat, 4) : 0.0,
                        'lon'           => $hasCoords ? round($lon, 4) : 0.0,
                        'city'          => $city,
                        'district'      => null,
                        'region'        => $region,
                        'country'       => $country,
                        'country_code'  => $countryCode,
                        'label'         => $this->buildLabel(null, $city, $region, $country),
                        'accuracy_km'   => $city ? 12 : 35,
                        'source'        => 'ipapi.co',
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('GeoIpService: ipapi.co lookup failed', ['error' => $e->getMessage()]);
        }

        return null;
    }

    private function queryIpInfo(string $target): ?array
    {
        $timeout = RequestBudget::clamp(3, 1);
        if ($timeout === 0) {
            return null;
        }
        try {
            $url = $target !== '' ? 'https://ipinfo.io/' . rawurlencode($target) . '/json' : 'https://ipinfo.io/json';
            $response = Http::connectTimeout(RequestBudget::connectTimeout(2))->timeout($timeout)->get($url);
            if ($response->ok() && is_string($response->json('loc'))) {
                $d = $response->json();
                $coords = explode(',', $d['loc']);
                if (count($coords) === 2 && is_numeric($coords[0]) && is_numeric($coords[1])) {
                    $lat = (float) $coords[0];
                    $lon = (float) $coords[1];
                    if ($this->validCoordinates($lat, $lon)) {
                        $city = $this->cleanText($d['city'] ?? null);
                        $region = $this->cleanText($d['region'] ?? null);
                        $countryCode = strtolower((string) $this->cleanText($d['country'] ?? null)) ?: null;
                        $country = $this->countryNameFromCode($countryCode);

                        return [
                            'ip'            => (string) ($d['ip'] ?? $target),
                            'ip_is_private' => false,
                            'lat'           => round($lat, 4),
                            'lon'           => round($lon, 4),
                            'city'          => $city,
                            'district'      => null,
                            'region'        => $region,
                            'country'       => $country,
                            'country_code'  => $countryCode,
                            'label'         => $this->buildLabel(null, $city, $region, $country),
                            'accuracy_km'   => $city ? 15 : 40,
                            'source'        => 'ipinfo.io',
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('GeoIpService: ipinfo.io lookup failed', ['error' => $e->getMessage()]);
        }

        return null;
    }

    private function storeLocationCaches(?Request $request, array $geo, ?string $rawIp = null): void
    {
        $summary = implode(', ', array_filter([
            $geo['city'] ?? null,
            $geo['region'] ?? null,
            $geo['country'] ?? null,
        ]));
        if ($summary === '') {
            return;
        }

        $keys = [];
        if ($rawIp !== null && $rawIp !== '') {
            $keys[] = $rawIp;
        }
        if ($request) {
            if ($request->ip()) {
                $keys[] = trim(explode(',', (string) $request->ip())[0]);
            }
            $extracted = $this->extractClientIp($request);
            if ($extracted !== '') {
                $keys[] = $extracted;
            }
        }

        foreach (array_unique(array_filter($keys)) as $ipKey) {
            Cache::put('geoip_location_' . md5($ipKey), $summary, now()->addHours(24));
        }
    }

    private function validCoordinates(float $lat, float $lon): bool
    {
        if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
            return false;
        }

        return !(abs($lat) < 0.0001 && abs($lon) < 0.0001);
    }

    private function cleanText(mixed $v): ?string
    {
        $s = trim((string) $v);

        return $s !== '' ? $s : null;
    }

    private function buildLabel(?string $district, ?string $city, ?string $region, ?string $country): string
    {
        $parts = [];
        foreach ([$district, $city, $region, $country] as $part) {
            if ($part && !in_array($part, $parts, true)) {
                $parts[] = $part;
            }
        }

        return implode(', ', $parts);
    }

    private function countryNameFromCode(?string $code): ?string
    {
        if (!$code) {
            return null;
        }
        $map = config('facilities.countries', []);

        return $map[strtolower($code)] ?? strtoupper($code);
    }
}
