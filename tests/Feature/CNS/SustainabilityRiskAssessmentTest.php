<?php

namespace Tests\Feature\CNS;

use App\Http\Controllers\CNS\SustainabilityRiskAssessmentController;
use App\Services\CNS\CnsPermissionService;
use App\Services\ExternalApi\ApipiApiClient;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class SustainabilityRiskAssessmentTest extends TestCase
{
    private $testSupplier = '__TEST_SUPPLIER_5TON__';
    private $testPeriodFrom = '2026-12-01';
    private $testPeriodTo = '2026-12-31';

    protected function tearDown(): void
    {
        try {
            if (Schema::hasTable('cns_sustainability_audit_subjects')) {
                DB::table('cns_sustainability_audit_subjects')
                    ->where('supplier_name', $this->testSupplier)
                    ->delete();
            }
        } catch (\Throwable $e) {
            // Ignore when DB is unreachable in sandboxed test runs
        }

        Mockery::close();
        parent::tearDown();
    }

    public function test_menu_and_permission_mapping_are_registered()
    {
        $menus = require base_path('database/seeds/data/menu_lists_cns.php');

        $this->assertArrayHasKey('SI00365', $menus);
        $this->assertSame(
            ['Sustainability Risk Assessment', 'cns-iscc-sustainability-risk-assessment', 'CNS', 4, 'SS00085', 9],
            $menus['SI00365']
        );
        $this->assertSame('sustainability_risk_assessment', CnsPermissionService::getSlug('SI00365'));
        $this->assertSame('SI00365', CnsPermissionService::getMenuId('sustainability_risk_assessment'));
    }

    public function test_routes_and_middleware_are_registered()
    {
        $routes = collect(Route::getRoutes()->getRoutes());

        $expected = [
            ['GET', 'cns-iscc-sustainability-risk-assessment', 'can:cns.sustainability_risk_assessment.view'],
            ['GET', 'xml-cns-iscc-sustainability-risk-assessment', 'can:cns.sustainability_risk_assessment.view'],
            ['GET', 'xml-cns-iscc-sustainability-risk-assessment-subjects', 'can:cns.sustainability_risk_assessment.view'],
            ['POST', 'cns-iscc-sustainability-risk-assessment/mark-audit-subject', 'can:cns.sustainability_risk_assessment.edit'],
        ];

        foreach ($expected as [$method, $uri, $middleware]) {
            $route = $routes->first(function ($r) use ($method, $uri) {
                return $r->uri() === $uri && in_array($method, $r->methods(), true);
            });
            $this->assertNotNull($route, "Route {$method} {$uri} not found");
            $this->assertContains($middleware, $route->gatherMiddleware());
        }
    }

    public function test_index_xml_filters_five_tons_and_marks_audit_subject()
    {
        try {
            DB::connection()->getPdo();
            if (!Schema::hasTable('cns_sustainability_audit_subjects')) {
                $this->artisan('migrate', [
                    '--path' => 'database/migrations/cns/2026_12_03_000002_create_cns_sustainability_risk_assessment.php',
                ]);
            }
        } catch (\Throwable $e) {
            $this->markTestSkipped('MySQL unavailable: ' . $e->getMessage());
        }

        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('declarationTracking')
            ->andReturn([
                'data' => [
                    [
                        'supplier_name' => $this->testSupplier,
                        'gudang_names'  => ['Gudang A'],
                        'total_sj'      => 3,
                        'total_qty_kg'  => 6250.5,
                        'latest_tgl'    => '2026-12-03',
                    ],
                    [
                        'supplier_name' => '__UNDER_5TON__',
                        'gudang_names'  => ['Gudang B'],
                        'total_sj'      => 1,
                        'total_qty_kg'  => 4999.99,
                        'latest_tgl'    => '2026-12-03',
                    ],
                ],
                'pagination' => [
                    'current_page'  => 1,
                    'has_next'      => false,
                    'total_pages'   => 1,
                    'total_records' => 2,
                ],
            ]);

        $user = Mockery::mock(User::class)->makePartial();
        $user->username = 'tester';
        $user->shouldReceive('can')->with('cns.sustainability_risk_assessment.edit')->andReturn(true);
        $this->be($user);

        $controller = new SustainabilityRiskAssessmentController($apipi);

        $xmlBefore = $controller->indexXml(Request::create('/xml-cns-iscc-sustainability-risk-assessment', 'GET', [
            'date_from' => $this->testPeriodFrom,
            'date_to'   => $this->testPeriodTo,
            'refresh'   => 1,
        ]))->getContent();

        $this->assertStringContainsString($this->testSupplier, $xmlBefore);
        $this->assertStringNotContainsString('__UNDER_5TON__', $xmlBefore);
        $this->assertStringContainsString('Subjek Audit', $xmlBefore);
        $this->assertStringContainsString('markAuditSubject(', $xmlBefore);

        $markResponse = $controller->markAuditSubject(Request::create('/cns-iscc-sustainability-risk-assessment/mark-audit-subject', 'POST', [
            'supplier_name' => $this->testSupplier,
            'gudang_names'  => 'Gudang A',
            'total_sj'      => 3,
            'total_qty_kg'  => 6250.5,
            'period_from'   => $this->testPeriodFrom,
            'period_to'     => $this->testPeriodTo,
        ]));

        $this->assertSame(200, $markResponse->getStatusCode());
        $this->assertDatabaseHas('cns_sustainability_audit_subjects', [
            'supplier_name' => $this->testSupplier,
            'period_from'   => $this->testPeriodFrom,
            'period_to'     => $this->testPeriodTo,
            'status'        => 'audit_subject',
            'marked_by'     => 'tester',
        ]);

        $xmlAfter = $controller->indexXml(Request::create('/xml-cns-iscc-sustainability-risk-assessment', 'GET', [
            'date_from' => $this->testPeriodFrom,
            'date_to'   => $this->testPeriodTo,
        ]))->getContent();

        $this->assertStringContainsString('audit_subject', $xmlAfter);
        $this->assertStringNotContainsString('markAuditSubject(', $xmlAfter);

        $subjectsXml = $controller->auditSubjectsXml(Request::create('/xml-cns-iscc-sustainability-risk-assessment-subjects', 'GET', [
            'q' => $this->testSupplier,
        ]))->getContent();

        $this->assertStringContainsString($this->testSupplier, $subjectsXml);
        $this->assertStringContainsString('audit_subject', $subjectsXml);
    }

    public function test_mark_audit_subject_rejects_qty_below_five_tons()
    {
        $apipi = Mockery::mock(ApipiApiClient::class);
        $controller = new SustainabilityRiskAssessmentController($apipi);

        $this->expectException(ValidationException::class);

        $controller->markAuditSubject(Request::create('/cns-iscc-sustainability-risk-assessment/mark-audit-subject', 'POST', [
            'supplier_name' => $this->testSupplier,
            'total_qty_kg'  => 4999.99,
            'period_from'   => $this->testPeriodFrom,
            'period_to'     => $this->testPeriodTo,
        ]));
    }
}
