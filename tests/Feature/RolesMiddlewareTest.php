<?php

namespace Tests\Feature;

use App\Http\Middleware\RolesMiddleware;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class RolesMiddlewareTest extends TestCase
{
    private function makeUserWithRole(string $roleName): User
    {
        $user = new User([
            'name' => "{$roleName} User",
            'email' => strtolower($roleName).'@example.test',
            'status' => 1,
        ]);
        $user->id = 999;
        $user->setRelation('role', new Role(['name' => $roleName]));

        return $user;
    }

    public function test_roles_middleware_allows_any_listed_role(): void
    {
        $middleware = new RolesMiddleware;

        foreach (['Admin', 'Manager'] as $roleName) {
            $request = Request::create('/jobs', 'GET');
            $request->setUserResolver(fn (): User => $this->makeUserWithRole($roleName));

            $response = $middleware->handle(
                $request,
                static fn (): Response => response('ok', 200),
                'admin',
                'manager',
            );

            $this->assertSame(200, $response->getStatusCode());
        }
    }

    public function test_roles_middleware_forbids_unlisted_roles(): void
    {
        $middleware = new RolesMiddleware;
        $request = Request::create('/jobs', 'GET');
        $request->setUserResolver(fn (): User => $this->makeUserWithRole('Employee'));

        $this->expectException(HttpException::class);

        $middleware->handle(
            $request,
            static fn (): Response => response('ok', 200),
            'admin',
            'manager',
        );
    }

    public function test_other_roles_are_forbidden_from_shared_jobs_api_route(): void
    {
        foreach (['Employee', 'Customer', 'Supplier'] as $roleName) {
            $user = $this->makeUserWithRole($roleName);

            $this->actingAs($user)
                ->getJson('/jobs')
                ->assertForbidden();
        }
    }

    public function test_unauthenticated_users_cannot_access_shared_jobs_api_route(): void
    {
        $this->get('/jobs')
            ->assertRedirect('/login');
    }

    public function test_existing_single_role_middleware_routes_still_work(): void
    {
        $admin = $this->makeUserWithRole('Admin');
        $manager = $this->makeUserWithRole('Manager');

        $this->actingAs($admin)->get('/manager/dashboard')->assertForbidden();
        $this->actingAs($manager)->get('/manager/dashboard')->assertOk();
        $this->actingAs($manager)->get('/admin/dashboard')->assertForbidden();
    }
}
