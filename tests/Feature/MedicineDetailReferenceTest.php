<?php
namespace Tests\Feature;

use App\DTOs\DrugDTO;
use App\Models\Drug;
use App\Services\OpenFdaService;
use Tests\TestCase;

final class MedicineDetailReferenceTest extends TestCase
{
    public function test_shared_catalog_and_fda_template_renders_all_controls_and_escaped_payload(): void
    {
        $data = ['id'=>'synthetic-reference','name'=>'Synthetic "reference" </script>','generic_name'=>'Synthetic ingredient','drug_class'=>'Test class','uses'=>'Synthetic uses &amp; notes.','warnings'=>'Synthetic warnings.','dosage'=>'Synthetic dosage.','side_effects'=>'Synthetic side effects.','interactions'=>'Synthetic interactions.','before_taking'=>'Synthetic condition applies.','source'=>'Synthetic','translated'=>true];
        foreach ([new Drug($data), DrugDTO::fromArray($data)] as $drug) {
            $html = view('drugs.show',['drug'=>$drug,'fdaMode'=>$drug instanceof DrugDTO])->render();
            $this->assertStringContainsString('AI Humanized &amp; Translated', $html);
            $this->assertStringContainsString('data-ref-bookmark', $html);
            $this->assertStringContainsString('data-ref-check', $html);
            $this->assertStringContainsString('Translated entry', $html);
            $this->assertStringNotContainsString('>Verified<', $html);
            $this->assertStringNotContainsString('Synthetic "reference" </script>', $html);
            $dom = new \DOMDocument();
            $prior = libxml_use_internal_errors(true);
            try {$dom->loadHTML($html);} finally {libxml_clear_errors(); libxml_use_internal_errors($prior);}
            $xpath = new \DOMXPath($dom);
            $this->assertCount(6,$xpath->query('//*[@data-ref-section]'));
            $this->assertCount(0,$xpath->query('//*[@data-ref-language]'));
            $this->assertCount(0,$xpath->query('//*[@id="drug-reference"]//button//select'));
            $this->assertCount(5,$xpath->query('//*[@data-ref-original and @open]'));
            $this->assertCount(6,$xpath->query('//*[@data-ref-jump]'));
        }
    }

    public function test_all_eleven_locales_have_complete_reference_copy(): void
    {
        $copy=config('pharmasis_drug_reference');
        $this->assertCount(11,$copy);
        foreach ($copy as $locale=>$labels) {
            $this->assertSame(array_keys($copy['en']),array_keys($labels));
            foreach ($labels as $label) $this->assertNotSame('',trim($label));
            app()->setLocale($locale);
            $html=view('drugs.show',['drug'=>new Drug(['id'=>'synthetic','name'=>'Synthetic','uses'=>'Synthetic reference.','before_taking'=>'Synthetic condition for checking.']),'fdaMode'=>false])->render();
            $this->assertStringContainsString(e($labels['uses']),$html);
            $this->assertStringContainsString(e($labels['before']),$html);
        }
    }

    public function test_batch_humanizer_validates_checklist_and_caches_complete_language_specific_results(): void
    {
        config(['services.groq.key'=>'test-only','services.groq.base'=>'https://synthetic.example/v1']);
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        \Illuminate\Support\Facades\Http::fake(['https://synthetic.example/v1/chat/completions'=>\Illuminate\Support\Facades\Http::sequence()
            ->push(['choices'=>[['message'=>['content'=>json_encode(['uses'=>'Versi sederhana','before_taking'=>['Kondisi satu','Kondisi dua']])]]]])
            ->push(['choices'=>[['message'=>['content'=>json_encode(['uses'=>'Texte simple','before_taking'=>['Seulement un']])]]]])]);
        $service = new \App\Services\AiSimplifierService();
        $source = ['uses'=>'Synthetic text','before_taking'=>['Synthetic condition one','Synthetic condition two']];
        $result = $service->humanizeDrug('synthetic-qa','Synthetic medicine',$source,'Indonesian');
        $this->assertTrue($result['success']);
        $this->assertSame(['Kondisi satu','Kondisi dua'],$result['sections']['before_taking']);
        $this->assertTrue($service->humanizeDrug('synthetic-qa','Synthetic medicine',$source,'Indonesian')['cached']);
        $partial = $service->humanizeDrug('synthetic-qa','Synthetic medicine',$source,'French');
        $this->assertTrue($partial['success']);
        $this->assertNull($partial['sections']['before_taking']);
        \Illuminate\Support\Facades\Http::assertSentCount(2);
    }

    public function test_fda_route_uses_shared_detail_template(): void
    {
        $this->mock(OpenFdaService::class)->shouldReceive('getBySlug')->with('synthetic-reference')->once()->andReturn(['id'=>'synthetic-reference','name'=>'Synthetic reference','uses'=>'Synthetic reference only.']);
        $this->get('/drugs/fda/synthetic-reference?lang=en')->assertOk()->assertSee('Synthetic reference')->assertSee('data-ref-section="uses"',false);
    }
}
