<?php

namespace Tests\Feature;

use App\Services\Flood\FloodRepository;
use Tests\TestCase;

class FloodApplicationTest extends TestCase
{
    public function test_all_pages_render_tuban_research_data_without_slop_artifacts(): void
    {
        foreach (['/', '/perbandingan', '/data-sampel', '/analisis', '/metodologi'] as $url) {
            $response = $this->get($url);
            $response->assertOk()->assertSee('Tuban');
            $html = $response->getContent();
            $this->assertStringNotContainsString("\u{2014}", $html, "Em dash detected on {$url}");
        }
    }

    public function test_filters_select_correct_method_transition_and_disagreement_points(): void
    {
        $repo = app(FloodRepository::class);

        $transitions = $repo->points(['method' => 'fcm', 'transition' => 1]);
        $this->assertCount(678, $transitions);
        foreach ($transitions as $point) {
            $this->assertTrue($point['transition']);
            $this->assertLessThan(85, $point['certainty']);
        }

        $disagreements = $repo->points(['disagree' => 1]);
        $this->assertCount(18, $disagreements);
        foreach ($disagreements as $point) {
            $this->assertNotSame($point['kmeans'], $point['fcm']);
        }

        $fcmSedangTrans = $repo->points(['method' => 'fcm', 'risk' => 'Sedang', 'transition' => 1]);
        $this->assertNotEmpty($fcmSedangTrans);
        $this->getJson('/api/titik?method=fcm&risk=Sedang&transition=1')
            ->assertOk()
            ->assertJsonCount(count($fcmSedangTrans), 'data');

        $this->getJson('/api/titik?method=invalid')->assertUnprocessable();
        $this->getJson('/api/titik?risk=Ekstrem')->assertUnprocessable();
        $this->getJson('/api/titik?page=0')->assertUnprocessable();
    }

    public function test_dataset_search_xss_escaping_pagination_and_empty_state(): void
    {
        $this->get('/data-sampel?q=tidak-ada-kecocokan')
            ->assertOk()
            ->assertSee('Tidak ada titik yang cocok');

        $xss = '<script>alert(1)</script>';
        $this->get('/data-sampel?q='.urlencode($xss))
            ->assertOk()
            ->assertDontSee($xss, false);

        $this->get('/data-sampel')
            ->assertOk()
            ->assertSee('Berikutnya');

        $this->get('/data-sampel?page=2&risk=Tinggi')
            ->assertOk()
            ->assertSee('risk=Tinggi');

        // Extreme page number clamps safely instead of crashing or returning empty ghost page
        $this->get('/data-sampel?page=999999&disagree=1')
            ->assertOk()
            ->assertSee('1 / 1');
    }

    public function test_csv_export_matches_filtered_records(): void
    {
        $points = app(FloodRepository::class)->points(['disagree' => 1]);
        $response = $this->get('/ekspor?disagree=1');
        $response->assertOk()->assertDownload('kerawanan-banjir-tuban.csv');
        $lines = preg_split('/\r?\n/', trim($response->streamedContent()));
        $this->assertCount(count($points) + 1, $lines);
    }

    public function test_prediction_executes_real_ninit20_models_and_rejects_extreme_invalid_inputs(): void
    {
        // Reject negative slope, missing required fields, unmapped landuse, and overflow bounds
        $this->postJson('/api/analisis', ['slope' => -1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['rainfall', 'elevation', 'slope', 'distance', 'landuse']);

        $this->postJson('/api/analisis', [
            'rainfall' => 20000,
            'elevation' => -999,
            'slope' => 95,
            'distance' => -5,
            'landuse' => 'Permukiman Palu Tidak Ada',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['rainfall', 'elevation', 'slope', 'distance', 'landuse']);

        // Reject string / SQLi / NaN payload
        $this->postJson('/api/analisis', [
            'rainfall' => 'NaN',
            'elevation' => '1; DROP TABLE users;',
            'slope' => 'Infinity',
            'distance' => 'abc',
            'landuse' => 'Sawah',
        ])->assertUnprocessable();

        // Real notebook Cell 28 test point
        $response = $this->postJson('/api/analisis', [
            'rainfall' => 2000,
            'elevation' => 12,
            'slope' => 2.0,
            'distance' => 50,
            'landuse' => 'Sawah',
        ]);
        $response->assertOk()
            ->assertJsonPath('data.kmeans', 'Tinggi')
            ->assertJsonPath('data.fcm', 'Tinggi')
            ->assertJsonStructure([
                'data' => [
                    'kmeans', 'fcm', 'membership' => ['Tinggi', 'Sedang', 'Rendah'],
                    'certainty', 'transition', 'disagree', 'pca' => ['pc1', 'pc2'],
                    'center_distances' => ['Tinggi', 'Sedang', 'Rendah'],
                ],
            ]);
        $this->assertEqualsWithDelta(100.0, array_sum($response->json('data.membership')), 0.002);

        // Extreme valid physical bounds remain finite and normalized
        $extreme = $this->postJson('/api/analisis', [
            'rainfall' => 0,
            'elevation' => -500,
            'slope' => 0,
            'distance' => 0,
            'landuse' => 'Vegetasi Non Budidaya Lainnya',
        ]);
        $extreme->assertOk();
        $this->assertEqualsWithDelta(100.0, array_sum($extreme->json('data.membership')), 0.002);
    }

    public function test_missing_prepared_data_returns_actionable_503(): void
    {
        config(['flood.results' => storage_path('app/flood/not-prepared.json')]);
        $this->get('/')->assertStatus(503)->assertSee('flood:prepare');
        $this->get('/data-sampel')->assertStatus(503)->assertSee('flood:prepare');
        $this->getJson('/api/titik')->assertStatus(503)->assertJsonStructure(['message']);
    }
}
