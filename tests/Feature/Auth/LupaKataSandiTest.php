<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Reset kata sandi mandiri dihapus karena cukup dengan username + nama lengkap
 * siapa pun bisa mengganti kata sandi akun lain (audit S6).
 */
class LupaKataSandiTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_lupa_kata_sandi_tidak_ada(): void
    {
        $this->get('/forgot-password')->assertNotFound();
    }

    public function test_tamu_tidak_bisa_mengganti_kata_sandi_dengan_username_dan_nama(): void
    {
        $admin = User::factory()->superAdmin()->create([
            'username' => 'admin',
            'name' => 'Administrator Desa',
        ]);

        $this->post('/forgot-password', [
            'username' => 'admin',
            'name' => 'Administrator Desa',
            'password' => 'diambil-alih',
            'password_confirmation' => 'diambil-alih',
        ])->assertNotFound();

        $this->assertTrue(Hash::check('password', $admin->refresh()->password));
    }

    public function test_halaman_login_mengarahkan_ke_super_admin(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('/forgot-password', false)
            ->assertSee('hubungi Super Administrator');
    }
}
