<?php

namespace Tests\Feature\Staffing;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class StaffingRecruiterRoutesTest extends TestCase
{
    /** [method, uri, expectedCapability, requiresAdminPanel] */
    private const ROUTES = [
        ['GET', 'api/staffing-recruitments', 'staffing.crm', false],
        ['GET', 'api/staffing-recruitments/recruiters', 'staffing.crm', false],
        ['GET', 'api/staffing-recruitments/workers', 'staffing.crm', false],
        ['GET', 'api/staffing-recruitments/companies', 'staffing.crm', false],
        ['GET', 'api/staffing-recruitments/my-commissions', 'staffing.crm', false],
        ['POST', 'api/staffing-recruitments', 'staffing.crm', false],
        ['PUT', 'api/staffing-recruitments/{id}', 'staffing.crm', false],
        ['DELETE', 'api/staffing-recruitments/{id}', 'staffing.crm', false],
        ['GET', 'api/staffing-recruiter-commissions', 'staffing.timesheets', true],
        ['POST', 'api/staffing-recruiter-commissions/mark-paid', 'staffing.timesheets', true],
        ['DELETE', 'api/staffing-recruiter-commissions/payouts/{id}', 'staffing.timesheets', true],
    ];

    public function test_every_recruiter_route_resolves_to_a_real_controller_with_expected_middleware(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes());

        foreach (self::ROUTES as [$method, $uri, $capability, $requiresAdminPanel]) {
            $route = $routes->first(fn ($r) => $r->uri() === $uri && in_array($method, $r->methods(), true));
            $this->assertNotNull($route, "Missing route {$method} {$uri}");

            $action = $route->getAction('uses');
            [$class, $fn] = explode('@', $action);
            $this->assertTrue(class_exists($class), "Missing controller: {$class}");
            $this->assertTrue(method_exists($class, $fn), "Missing method: {$class}@{$fn}");

            $middleware = $route->gatherMiddleware();
            $this->assertContains("capability:{$capability}", $middleware, "{$method} {$uri} missing capability:{$capability}");
            if ($requiresAdminPanel) {
                $this->assertContains('admin-panel', $middleware, "{$method} {$uri} missing admin-panel");
            }
        }
    }

    public function test_recruiter_routes_require_authentication(): void
    {
        foreach (self::ROUTES as [$method, $uri]) {
            $url = '/' . str_replace('{id}', '00000000-0000-0000-0000-000000000001', $uri);
            $this->json($method, $url)->assertStatus(401);
        }
    }
}
