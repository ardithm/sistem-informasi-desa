<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public static function roleProvider(): array
    {
        return [
            'admin' => ['admin'],
            'super admin' => ['super_admin'],
        ];
    }

    #[DataProvider('roleProvider')]
    public function test_halaman_ubah_kata_sandi_bisa_dibuka_dari_sidebar(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.password.edit'), false);

        $this->actingAs($user)
            ->get(route('admin.password.edit'))
            ->assertOk()
            ->assertSee('Ubah Kata Sandi');
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('admin.password.edit'))->assertRedirect(route('login'));
        $this->put(route('admin.password.update'))->assertRedirect(route('login'));
    }

    #[DataProvider('roleProvider')]
    public function test_kata_sandi_bisa_diperbarui(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)
            ->from(route('admin.password.edit'))
            ->put(route('admin.password.update'), [
                'current_password' => 'password',
                'password' => 'kata-sandi-baru',
                'password_confirmation' => 'kata-sandi-baru',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.password.edit'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('kata-sandi-baru', $user->refresh()->password));
    }

    public function test_kata_sandi_lama_harus_benar(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('admin.password.edit'))
            ->put(route('admin.password.update'), [
                'current_password' => 'salah',
                'password' => 'kata-sandi-baru',
                'password_confirmation' => 'kata-sandi-baru',
            ])
            ->assertSessionHasErrors(['current_password' => 'Kata sandi saat ini salah.'])
            ->assertRedirect(route('admin.password.edit'));

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    public function test_kata_sandi_baru_divalidasi(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('admin.password.edit'))
            ->put(route('admin.password.update'), [
                'current_password' => 'password',
                'password' => 'pendek',
                'password_confirmation' => 'beda',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }
}
