<?php

namespace Tests\Feature\CNS;

use App\BuyerContract;
use App\CnsMonthlyVolumeAllocation;
use App\CnsProductAllocation;
use App\Http\Controllers\CNS\OpsPlanningController;
use App\Http\Controllers\CNS\ProductAllocationController;
use App\Services\CNS\CnsPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductAllocationTest extends TestCase
{
    public function test_menu_and_permission_mapping_are_registered()
    {
        $menus = require base_path('database/seeds/data/menu_lists_cns.php');

        $this->assertArrayHasKey('SI00352', $menus);
        $this->assertSame(
            ['Product Allocation & Volume Planning', 'cns-product-allocation', 'CNS', 4, 'SS00084', 6],
            $menus['SI00352']
        );
        $this->assertSame('product_allocation', CnsPermissionService::getSlug('SI00352'));
        $this->assertSame('SI00352', CnsPermissionService::getMenuId('product_allocation'));

        $this->assertArrayHasKey('SI00357', $menus);
        $this->assertSame(
            ['OPS Stuffing & Production Planning', 'cns-ops-planning', 'CNS', 4, 'SS00081', 2],
            $menus['SI00357']
        );
        $this->assertSame('ops_planning', CnsPermissionService::getSlug('SI00357'));
        $this->assertSame('SI00357', CnsPermissionService::getMenuId('ops_planning'));
    }

    public function test_product_allocation_routes_and_middleware_are_registered()
    {
        $routes = collect(Route::getRoutes()->getRoutes());

        $expected = [
            ['GET', 'cns-product-allocation', 'can:cns.product_allocation.view'],
            ['GET', 'cns-product-allocation-data', 'can:cns.product_allocation.view'],
            ['GET', 'xml-cns-product-allocation', 'can:cns.product_allocation.view'],
            ['GET', 'xml-cns-upcoming-export', 'can:cns.product_allocation.view'],
            ['GET', 'cns-product-allocation-excel', 'can:cns.product_allocation.view'],
            ['POST', 'cns-product-allocation', 'can:cns.product_allocation.create'],
            ['POST', 'cns-product-allocation/monthly-quota', 'can:cns.product_allocation.create'],
            ['POST', 'cns-product-allocation/{id}/update', 'can:cns.product_allocation.edit'],
            ['POST', 'cns-product-allocation/{id}/delete', 'can:cns.product_allocation.delete'],
            ['GET', 'cns-ops-planning', 'can:cns.ops_planning.view'],
            ['GET', 'cns-ops-planning-data', 'can:cns.ops_planning.view'],
            ['GET', 'xml-cns-ops-planning', 'can:cns.ops_planning.view'],
            ['GET', 'xml-cns-ops-planning-quota', 'can:cns.ops_planning.view'],
        ];

        foreach ($expected as [$method, $uri, $middleware]) {
            $route = $routes->first(function ($r) use ($method, $uri) {
                return $r->uri() === $uri && in_array($method, $r->methods(), true);
            });
            $this->assertNotNull($route, "Route {$method} {$uri} not found");
            $this->assertContains($middleware, $route->gatherMiddleware());
        }
    }

    public function test_model_and_view_exist_and_blade_compiles()
    {
        $this->assertSame('cns_monthly_volume_allocations', (new CnsMonthlyVolumeAllocation())->getTable());
        $this->assertSame('cns_product_allocations', (new CnsProductAllocation())->getTable());
        $this->assertTrue(view()->exists('cns.sales.product-allocation'));
        $this->assertTrue(view()->exists('cns.vs.ops-planning'));

        $compiled = app('blade.compiler')->compileString(
            file_get_contents(resource_path('views/cns/sales/product-allocation.blade.php'))
        );

        $this->assertStringContainsString('Product Allocation & Volume Planning', $compiled);
        $this->assertStringContainsString('Monthly Volume Allocation', $compiled);
        $this->assertStringContainsString('Upcoming Export Volume', $compiled);
        $this->assertStringContainsString('AllocationGrid', $compiled);
        $this->assertStringContainsString('UpcomingGrid', $compiled);
        $this->assertStringContainsString('quota_achieved_label', $compiled);
        $this->assertStringContainsString('quota_progress_bar', $compiled);

        $opsCompiled = app('blade.compiler')->compileString(
            file_get_contents(resource_path('views/cns/vs/ops-planning.blade.php'))
        );
        $this->assertStringContainsString('OPS Stuffing & Production Planning', $opsCompiled);
        $this->assertStringContainsString('Sisa Belum Dialokasikan (MT)', $opsCompiled);
        $this->assertStringContainsString('MonthlyQuotaGrid', $opsCompiled);
        $this->assertStringContainsString('OpsPlanningGrid', $opsCompiled);
        $this->assertStringContainsString('name="contract_id"', $opsCompiled);
        $this->assertStringContainsString('name="booking_id"', $opsCompiled);
    }

    public function test_store_rejects_invalid_payload_before_db()
    {
        $this->expectException(ValidationException::class);

        $controller = new ProductAllocationController();
        $controller->store(Request::create('/cns-product-allocation', 'POST', [
            'product_name' => 'UCO',
            'period_month' => 'invalid-month',
            'planned_mt'   => -5,
        ]));
    }

    public function test_save_monthly_quota_rejects_invalid_period()
    {
        $this->expectException(ValidationException::class);

        $controller = new ProductAllocationController();
        $controller->saveMonthlyQuota(Request::create('/cns-product-allocation/monthly-quota', 'POST', [
            'period_month'    => '2026-13',
            'total_volume_mt' => 1000,
        ]));
    }

    public function test_store_requires_bc_and_stuffing_schedule()
    {
        $controller = new ProductAllocationController();

        try {
            $controller->store(Request::create('/cns-product-allocation', 'POST', [
                'product_name' => 'UCO',
                'period_month' => '2026-11',
                'planned_mt'   => 100,
            ]));
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('booking_id', $errors);
            $this->assertArrayHasKey('stuffing_month', $errors);
            $this->assertArrayHasKey('stuffing_week', $errors);
        }
    }

    public function test_ops_api_requires_valid_x_api_key()
    {
        $controller = \Mockery::mock(OpsPlanningController::class)->makePartial();

        config(['services.ops.api_token' => '']);
        $res503 = $controller->apiIndex(Request::create('/api/cns/ops-planning', 'GET'));
        $this->assertSame(503, $res503->getStatusCode());

        config(['services.ops.api_token' => 'secret-ops-key']);
        $res401 = $controller->apiIndex(Request::create('/api/cns/ops-planning', 'GET'));
        $this->assertSame(401, $res401->getStatusCode());

        $controller->shouldReceive('buildOpsPlanningData')
            ->once()
            ->andReturn([
                'summary'        => ['monthly_quota_mt' => 1000, 'total_required_mt' => 300, 'total_containers' => 15, 'stuffing_plan_count' => 2],
                'monthly_quotas' => [],
                'stuffing_plans' => [],
            ]);

        $req = Request::create('/api/cns/ops-planning', 'GET');
        $req->headers->set('X-API-Key', 'secret-ops-key');
        $res200 = $controller->apiIndex($req);
        $this->assertSame(200, $res200->getStatusCode());

        $payload = $res200->getData(true);
        $this->assertArrayHasKey('summary', $payload);
        $this->assertArrayHasKey('monthly_quotas', $payload);
        $this->assertArrayHasKey('stuffing_plans', $payload);
    }
}
