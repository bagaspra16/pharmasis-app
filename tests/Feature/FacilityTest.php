<?php

namespace Tests\Feature;

use App\Services\Facilities\FacilityService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class FacilityTest extends TestCase
{
    private const HERE = ['lat' => -6.1751, 'lon' => 106.8272];

    private string $curated;

    protected function setUp(): void
    {
        parent::setUp();
        $this->curated = tempnam(sys_get_temp_dir(), 'fac');
        config([
            'cache.default' => 'array', 'facilities.enabled' => true, 'facilities.curated_path' => $this->curated,
            'facilities.overpass_urls' => ['https://map.test/api'], 'facilities.geocoder_url' => 'https://geo.test/search',
        ]);
        Cache::flush();
        RateLimiter::clear('geocoder');
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        @unlink($this->curated);
        parent::tearDown();
    }

    private function node(int $id, array $tags, float $north = 0.001, string $edited = '2026-01-01T00:00:00Z'): array
    {
        return ['type' => 'node', 'id' => $id, 'lat' => self::HERE['lat'] + $north, 'lon' => self::HERE['lon'], 'timestamp' => $edited, 'tags' => $tags];
    }

    private function fakeMap(array $elements, array $extra = []): void
    {
        Http::fake(['map.test/*' => Http::response(['elements' => $elements] + $extra)]);
    }

    private function find(string $category = 'all', int $radius = 5): array
    {
        return app(FacilityService::class)->search(self::HERE['lat'], self::HERE['lon'], $radius, $category)['results'];
    }

    public function test_missing_details_stay_empty_and_map_data_is_never_verified(): void
    {
        $this->fakeMap([$this->node(1, ['amenity' => 'pharmacy', 'name' => 'Apotek A'])]);

        $record = $this->find()[0];

        foreach (['address', 'phone', 'website', 'opening_hours', 'emergency', 'checked_on'] as $field) {
            $this->assertNull($record[$field], $field);
        }
        $this->assertSame('community', $record['status']);
        $this->assertSame('https://www.openstreetmap.org/node/1', $record['source_url']);
    }

    public function test_unusable_and_irrelevant_records_are_left_out(): void
    {
        $this->fakeMap([
            $this->node(1, ['amenity' => 'clinic']),
            $this->node(2, ['amenity' => 'clinic', 'name' => 'Klinik Hewan Sehat']),
            $this->node(3, ['amenity' => 'dentist', 'name' => 'Gigi Sehat']),
            $this->node(4, ['amenity' => 'clinic', 'name' => 'Far Clinic'], 0.2),
            $this->node(5, ['amenity' => 'clinic', 'name' => 'Near Clinic', 'website' => 'javascript:alert(1)', 'phone' => 'ask at desk']),
        ]);

        $found = $this->find('care');

        $this->assertSame(['Near Clinic'], array_column($found, 'name'));
        $this->assertNull($found[0]['website']);
        $this->assertNull($found[0]['phone']);
    }

    public function test_distance_order_categories_and_stale_flag(): void
    {
        $this->fakeMap([
            $this->node(1, ['amenity' => 'clinic', 'name' => 'Puskesmas Gambir'], 0.009, '2020-01-01T00:00:00Z'),
            $this->node(2, ['amenity' => 'hospital', 'name' => 'RS Dekat'], 0.001),
        ]);

        $all = $this->find();

        $this->assertSame(['RS Dekat', 'Puskesmas Gambir'], array_column($all, 'name'));
        $this->assertEqualsWithDelta(1.0, $all[1]['distance_km'], 0.02);
        $this->assertSame(['hospital', 'puskesmas'], array_column($all, 'category'));
        $this->assertTrue($all[1]['stale']);
        $this->assertFalse($all[0]['stale']);
    }

    public function test_emergency_search_puts_listed_departments_first_and_drops_those_without(): void
    {
        $this->fakeMap([
            $this->node(1, ['amenity' => 'hospital', 'name' => 'Closest Unknown'], 0.001),
            $this->node(2, ['amenity' => 'hospital', 'name' => 'Farther With ER', 'emergency' => 'yes'], 0.02),
            $this->node(3, ['amenity' => 'hospital', 'name' => 'No ER', 'emergency' => 'no'], 0.001),
            $this->node(4, ['amenity' => 'pharmacy', 'name' => 'Pharmacy'], 0.001),
        ]);

        $this->assertSame(['Farther With ER', 'Closest Unknown'], array_column($this->find('emergency'), 'name'));
    }

    public function test_duplicates_merge_but_distant_namesakes_stay(): void
    {
        $this->fakeMap([
            $this->node(1, ['amenity' => 'hospital', 'name' => 'RS Mitra']),
            $this->node(2, ['amenity' => 'hospital', 'name' => 'Rumah Sakit Mitra', 'phone' => '+62 21 123456'], 0.0015),
            $this->node(3, ['amenity' => 'pharmacy', 'name' => 'Apotek Chain'], 0.001),
            $this->node(4, ['amenity' => 'pharmacy', 'name' => 'Apotek Chain'], 0.02),
        ]);

        $found = $this->find();

        $this->assertCount(3, $found);
        $this->assertSame('+62 21 123456', collect($found)->firstWhere('category', 'hospital')['phone']);
    }

    public function test_verification_needs_a_source_and_a_recent_check(): void
    {
        $row = ['category' => 'clinic', 'lat' => self::HERE['lat'], 'lon' => self::HERE['lon'], 'status' => 'verified'];
        file_put_contents($this->curated, json_encode(['records' => [
            $row + ['name' => 'Proven', 'source_url' => 'https://example.org/a', 'checked_on' => date('Y-m-d')],
            ['name' => 'No Source', 'lat' => self::HERE['lat'] + 0.01] + $row + ['checked_on' => date('Y-m-d')],
            ['name' => 'Old Check', 'lat' => self::HERE['lat'] + 0.02] + $row + ['source_url' => 'https://example.org/b', 'checked_on' => '2020-01-01'],
        ]]));
        $this->fakeMap([]);

        $this->assertSame(
            ['Proven' => 'verified', 'No Source' => 'unverified', 'Old Check' => 'unverified'],
            array_column($this->find(), 'status', 'name')
        );
    }

    public function test_the_map_service_never_receives_the_exact_position_and_results_are_cached(): void
    {
        $this->fakeMap([]);
        $this->find();
        $this->find();

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => str_contains($request['data'], '-6.18,106.83')
            && !str_contains($request['data'], '6.1751'));
    }

    public function test_partial_map_answers_are_refused_and_an_old_copy_is_labelled(): void
    {
        Http::fake(['map.test/*' => Http::sequence()
            ->push(['elements' => [$this->node(1, ['amenity' => 'clinic', 'name' => 'A'])]])
            ->push(['elements' => [], 'remark' => 'runtime error: timeout'])]);
        $this->find();
        $this->travel(config('facilities.fresh_hours') + 1)->hours();

        $again = app(FacilityService::class)->search(self::HERE['lat'], self::HERE['lon'], 5, 'all');

        $this->assertTrue($again['meta']['old_copy']);
        $this->assertCount(1, $again['results']);
    }

    public function test_outage_says_unavailable_and_still_gives_an_emergency_number(): void
    {
        Http::fake(['map.test/*' => Http::response('', 504)]);

        $this->postJson('/facilities/search', self::HERE + ['country' => 'id'])
            ->assertStatus(503)
            ->assertJsonPath('error', 'unavailable')
            ->assertJsonPath('emergency.number', '119')
            ->assertJsonMissingPath('results');
    }

    public function test_search_rejects_bad_input_and_geocode_returns_choices(): void
    {
        $this->postJson('/facilities/search', ['lat' => 200, 'lon' => 0])->assertStatus(422);
        $this->postJson('/facilities/search', self::HERE + ['radius' => 500])->assertStatus(422);

        Http::fake(['geo.test/*' => Http::response([
            ['lat' => '-6.2', 'lon' => '106.8', 'display_name' => 'Menteng, Jakarta', 'boundingbox' => ['-6.21', '-6.18', '106.82', '106.85'], 'address' => ['country_code' => 'id']],
            ['lat' => '-6.9', 'lon' => '107.6', 'display_name' => 'Menteng, Bandung', 'boundingbox' => ['-6.901', '-6.899', '107.599', '107.601']],
        ])]);

        $this->postJson('/facilities/geocode', ['query' => 'Menteng'])->assertOk()
            ->assertJsonPath('places.0.country', 'id')
            ->assertJsonPath('places.0.wide', true)
            ->assertJsonPath('places.1.wide', false);
    }

    public function test_home_page_looks_up_the_visitor_address_only_with_consent(): void
    {
        Http::fake(['*' => Http::response(['status' => 'success', 'city' => 'Jakarta', 'regionName' => 'Jakarta', 'country' => 'Indonesia', 'results' => []])]);
        $lookup = fn ($request) => str_contains($request->url(), 'ip-api.com');

        $this->get('/')->assertOk();
        Http::assertNotSent($lookup);

        $this->withUnencryptedCookie('pharmasis_consent', 'accepted')->get('/')->assertOk();
        Http::assertSent($lookup);
    }

    public function test_pages_render_and_the_invented_list_route_is_gone(): void
    {
        $this->get('/facilities')->assertOk()->assertSee('facilityFinder', false);
        $this->post('/medicheck/nearby', ['location' => 'x'])->assertNotFound();

        config(['facilities.enabled' => false]);
        $this->postJson('/facilities/search', self::HERE)->assertNotFound();
    }

    public function test_geoip_extracts_client_ip_across_ipv4_ipv6_and_proxy_headers(): void
    {
        $geo = app(\App\Services\GeoIpService::class);

        $reqCf = \Illuminate\Http\Request::create('/', 'GET', [], [], [], [
            'REMOTE_ADDR'        => '172.16.0.10',
            'HTTP_CF_CONNECTING_IP' => '36.84.12.55',
            'HTTP_X_FORWARDED_FOR'  => '10.0.0.1, 36.84.12.55',
        ]);
        $this->assertSame('36.84.12.55', $geo->extractClientIp($reqCf));

        // IPv6 behind proxy & IPv4-mapped IPv6
        $reqV6 = \Illuminate\Http\Request::create('/', 'GET', [], [], [], [
            'REMOTE_ADDR'          => '::1',
            'HTTP_X_FORWARDED_FOR' => '192.168.1.5, [2404:6800:4003:c00::65]:443',
        ]);
        $this->assertSame('2404:6800:4003:c00::65', $geo->extractClientIp($reqV6));

        $reqMapped = \Illuminate\Http\Request::create('/', 'GET', [], [], [], [
            'REMOTE_ADDR' => '::ffff:114.79.10.5',
        ]);
        $this->assertSame('114.79.10.5', $geo->extractClientIp($reqMapped));
        $this->assertTrue($geo->isPrivateOrReservedIp('100.64.12.1')); // CGNAT
        $this->assertFalse($geo->isPrivateOrReservedIp('2404:6800:4003:c00::65'));
    }

    public function test_geoip_cascades_providers_and_locate_endpoint_returns_coordinates(): void
    {
        Http::fake([
            'ip-api.com/*' => Http::response(['status' => 'fail'], 200),
            'ipwho.is/*'   => Http::response([
                'success'      => true,
                'ip'           => '36.84.12.55',
                'latitude'     => -7.2575,
                'longitude'    => 112.7521,
                'city'         => 'Surabaya',
                'region'       => 'East Java',
                'country'      => 'Indonesia',
                'country_code' => 'ID',
            ]),
        ]);

        $this->withHeaders(['CF-Connecting-IP' => '36.84.12.55'])
            ->postJson('/facilities/locate')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('location.city', 'Surabaya')
            ->assertJsonPath('location.lat', -7.2575)
            ->assertJsonPath('location.lon', 112.7521)
            ->assertJsonPath('emergency.number', '119');
    }

    public function test_cloudflare_edge_geo_headers_resolve_without_external_calls(): void
    {
        $this->withHeaders([
            'CF-Connecting-IP' => '182.1.2.3',
            'CF-IPLatitude'    => '-6.9175',
            'CF-IPLongitude'   => '107.6191',
            'CF-IPCity'        => 'Bandung',
            'CF-IPCountry'     => 'ID',
        ])->postJson('/facilities/locate')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('location.city', 'Bandung')
            ->assertJsonPath('location.source', 'cloudflare_edge')
            ->assertJsonPath('emergency.number', '119');

        Http::assertNothingSent();
    }

    public function test_auto_expand_widens_radius_when_smaller_radius_has_no_matches_and_detects_puskesmas_tags(): void
    {
        Http::fake(['map.test/*' => Http::sequence()
            ->push(['elements' => []])
            ->push(['elements' => [
                $this->node(10, ['healthcare' => 'clinic', 'name' => 'Pustu Sukamaju'], 0.065),
                $this->node(11, ['amenity' => 'pharmacy', 'name' => 'Apotek Sehat'], 0.07),
            ]])]);

        $res = $this->postJson('/facilities/search', self::HERE + [
            'radius'      => 5,
            'category'    => 'all',
            'auto_expand' => true,
        ])->assertOk();

        $res->assertJsonPath('meta.expanded', true)
            ->assertJsonPath('meta.requested_radius_km', 5)
            ->assertJsonPath('meta.radius_km', 10)
            ->assertJsonPath('results.0.name', 'Pustu Sukamaju')
            ->assertJsonPath('results.0.category', 'puskesmas')
            ->assertJsonPath('results.1.category', 'pharmacy');
    }

    public function test_medicore_view_renders_context_aware_facility_finder_for_all_modes(): void
    {
        $html = view('partials.hero-medicheck-id')->render();

        $this->assertStringContainsString('recommendedFacilityCategory', $html);
        $this->assertStringContainsString('recommendedFacilityReason', $html);
        $this->assertStringContainsString("dossierClassification === 'medi_facts'", $html);
        $this->assertStringContainsString("facilityFinder('all', 'medicore')", str_replace(["\n", "  "], ' ', $html) ?: $html);
        $this->assertStringContainsString('scrollCarousel', $html);
        $this->assertStringContainsString('snap-x snap-mandatory', $html);
        $this->assertStringNotContainsString("phase === 'result' && !isDoctor && conclusion", $html);
    }

    public function test_facility_tags_extract_wikimedia_photo_and_photos_endpoint_resolves_from_internet(): void
    {
        $this->fakeMap([
            $this->node(1, ['amenity' => 'hospital', 'name' => 'RSUD Tarakan', 'wikimedia_commons' => 'File:RSUD_Tarakan.jpg']),
            $this->node(2, ['amenity' => 'hospital', 'name' => 'RSUPN Dr. Cipto Mangunkusumo', 'wikidata' => 'Q5304044']),
        ]);

        $results = $this->find('hospital');
        $tarakan = collect($results)->firstWhere('name', 'RSUD Tarakan');
        $this->assertStringContainsString('Special:FilePath/RSUD_Tarakan.jpg', (string) $tarakan['photo_url']);

        Http::fake([
            'wikidata.org/*' => Http::response([
                'entities' => [
                    'Q5304044' => [
                        'claims' => [
                            'P18' => [['mainsnak' => ['datavalue' => ['value' => 'RSCM_Jakarta.jpg']]]],
                        ],
                    ],
                ],
            ]),
        ]);

        $this->postJson('/facilities/photos', [
            'items' => [[
                'id'       => 'osm-node-2',
                'name'     => 'RSUPN Dr. Cipto Mangunkusumo',
                'lat'      => self::HERE['lat'],
                'lon'      => self::HERE['lon'],
                'wikidata' => 'Q5304044',
            ]],
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('photos.osm-node-2', 'https://commons.wikimedia.org/wiki/Special:FilePath/RSCM_Jakarta.jpg?width=480');
    }
}
