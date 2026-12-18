<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_instalasi_baru_punya_super_admin_yang_bisa_mengelola_user(): void
    {
        $this->seed();

        $admin = User::where('username', 'admin')->firstOrFail();

        $this->assertSame('super_admin', $admin->role);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk();
    }

    public function test_seeder_ulang_tidak_menurunkan_role_super_admin(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(
            'super_admin',
            User::where('username', 'admin')->value('role')
        );
    }
}
