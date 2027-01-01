<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use App\Models\Drug;
use Tests\TestCase;

class DrugLookupVoiceProtectionTest extends TestCase
{
    use DatabaseTransactions;
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'botguard.mode' => 'adaptive',
            'botguard.turnstile.enabled' => false,
            'cache.default' => 'array',
            'session.driver' => 'array',
        ]);
        Cache::flush();
        Http::preventStrayRequests();
    }

    public function test_read_only_drug_lookup_has_rate_limits_but_no_challenge_per_keystroke(): void
    {
        config(['botguard.classes.drug_lookup.client' => [[2, 60]], 'botguard.classes.drug_lookup.address' => [[20, 60]]]);
        $headers=['User-Agent'=>'curl/8.5.0','Accept-Language'=>''];
        // Input is deliberately too short; should not hit any source.
        $this->getJson('/api/v1/search/instant?q=a',$headers)->assertOk()->assertJsonPath('data',[]);
        $this->getJson('/api/v1/search/instant?q=b',$headers)->assertOk()->assertJsonPath('data',[]);
        // SSR results are protected by the same scoped lookup limit.
        $this->getJson('/search?q=aspirin',$headers)->assertStatus(429)->assertHeader('Retry-After')->assertJsonMissingPath('bot_challenge');
        Http::assertNothingSent();
    }

    public function test_catalog_input_is_bounded_and_does_not_query_for_punctuation_only(): void
    {
        $headers=['User-Agent'=>'Mozilla/5.0','Accept-Language'=>'id'];
        $this->getJson('/api/v1/search/instant?q=%25%5F',$headers)->assertOk()->assertJsonPath('data',[]);
        $this->getJson('/api/v1/search/instant?q[]='.$this->encode('aspirin'),$headers)->assertStatus(422);
        $this->getJson('/api/v1/search/instant?q='.str_repeat('a',121),$headers)->assertStatus(422);
        $this->getJson('/api/v1/search?q[]=aspirin',$headers)->assertStatus(422);
        $this->getJson('/search?q[]=aspirin',$headers)->assertStatus(422);
        Http::assertNothingSent();
    }

    private function encode(string $term): string { return rawurlencode($term); }

    public function test_voice_has_separate_rate_limit_and_validates_upload_before_provider(): void
    {
        config(['botguard.classes.voice.client'=>[[2,60]],'botguard.classes.voice.address'=>[[20,60]]]);
        // Mirror a normal same-origin browser on the dedicated QA host.
        $origin = rtrim((string) config('app.url'), '/');
        $headers=['User-Agent'=>'Mozilla/5.0','Accept-Language'=>'id','Origin'=>$origin,'Referer'=>$origin.'/','Sec-Fetch-Site'=>'same-origin'];
        $this->postJson('/medicheck/transcribe',[],$headers)->assertStatus(422)->assertJsonValidationErrors('audio');
        $this->postJson('/medicheck/transcribe',[],$headers)->assertStatus(422)->assertJsonValidationErrors('audio');
        $this->postJson('/medicheck/transcribe',[],$headers)->assertStatus(429)->assertHeader('Retry-After')->assertJsonMissingPath('bot_challenge');
        Http::assertNothingSent();
    }

    public function test_risky_voice_request_is_challenged_before_controller_or_provider(): void
    {
        $headers=['User-Agent'=>'curl/8.5.0','Accept-Language'=>'','Origin'=>'','Referer'=>''];
        $this->postJson('/medicheck/transcribe',[],$headers)->assertStatus(429)->assertJsonStructure(['bot_challenge'=>['id']]);
        Http::assertNothingSent();
    }

    public function test_real_catalog_queries_match_literal_wildcards_and_return_normal_drug_names(): void
    {
        $headers=['User-Agent'=>'Mozilla/5.0','Accept-Language'=>'id'];
        Drug::create(['id'=>(string)Str::uuid(),'name'=>'Fixture%Aspirin','generic_name'=>'Fixture ingredient A','drug_class'=>'Synthetic class','source'=>'synthetic','alpha_index'=>'f','is_deleted'=>false]);
        Drug::create(['id'=>(string)Str::uuid(),'name'=>'FixtureXAspirin','generic_name'=>'Fixture ingredient B','drug_class'=>'Synthetic class','source'=>'synthetic','alpha_index'=>'f','is_deleted'=>false]);
        $this->getJson('/api/v1/search/instant?q=Fixture',$headers)->assertOk()->assertJsonCount(2,'data');
        $this->getJson('/api/v1/search/instant?q=Fixture%25',$headers)->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.name','Fixture%Aspirin');
        $this->getJson('/api/v1/search?q=Fixture%25',$headers)->assertOk()->assertJsonCount(1,'data');
        $this->get('/search?q=Fixture',$headers)->assertOk()->assertSee('Fixture%Aspirin')->assertSee('FixtureXAspirin');
        Http::assertNothingSent();
    }
}
