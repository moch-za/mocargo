<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HttpsProxyTest extends TestCase
{
    use RefreshDatabase;

    public function test_urls_and_forms_use_https_behind_https_reverse_proxy(): void
    {
        $user = User::create([
            'name' => 'Proxy User',
            'email' => 'proxy@test.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this->actingAs($user)
            ->withHeaders([
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Host' => 'mocargo-production.up.railway.app',
            ])
            ->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('action="https://mocargo-production.up.railway.app/logout"', false);
        $response->assertDontSee('action="http://mocargo-production.up.railway.app/logout"', false);
    }
}
