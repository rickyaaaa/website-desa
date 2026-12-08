<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_change_password_and_log_in_with_the_new_one(): void
    {
        $this->signInAdmin();

        $this->withoutVite()->get('/admin/akun')->assertOk()->assertSeeText('Ganti Password')->assertSee('href="'.route('admin.akun').'"', false)
            ->assertSee('aria-label="Tampilkan password saat ini"', false)->assertSee('aria-controls="akun-password_confirmation"', false)->assertSee('admin-eye__icon--on', false);
        $this->put('/admin/akun/password', [
            'current_password' => 'sandi-khusus-tes',
            'password' => 'sandi-baru-aman',
            'password_confirmation' => 'sandi-baru-aman',
        ])->assertRedirect('/admin/akun')->assertSessionHas('account_status');

        $admin = User::sole();
        $this->assertTrue(Hash::check('sandi-baru-aman', $admin->password));
        $this->withoutVite()->get('/admin/akun')->assertSeeText('Password berhasil diganti.');

        $this->post('/admin/logout');
        $this->post('/admin/login', ['username' => 'admin-uji', 'password' => 'sandi-khusus-tes'])->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->post('/admin/login', ['username' => 'admin-uji', 'password' => 'sandi-baru-aman'])->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_invalid_password_changes_are_rejected_without_changing_the_password(): void
    {
        $this->signInAdmin();
        $cases = [
            'current_password' => ['current_password' => 'salah', 'password' => 'sandi-baru-aman', 'password_confirmation' => 'sandi-baru-aman'],
            'password' => ['current_password' => 'sandi-khusus-tes', 'password' => 'pendek', 'password_confirmation' => 'pendek'],
        ];
        foreach ($cases as $field => $payload) {
            $this->from('/admin/akun')->put('/admin/akun/password', $payload)->assertRedirect('/admin/akun')->assertSessionHasErrors($field);
        }
        $this->put('/admin/akun/password', ['current_password' => 'sandi-khusus-tes', 'password' => 'sandi-baru-aman', 'password_confirmation' => 'beda-sendiri'])
            ->assertSessionHasErrors('password');
        $this->put('/admin/akun/password', ['current_password' => 'sandi-khusus-tes', 'password' => 'sandi-khusus-tes', 'password_confirmation' => 'sandi-khusus-tes'])
            ->assertSessionHasErrors('password');
        $this->put('/admin/akun/password', [])->assertSessionHasErrors(['current_password', 'password'])
            ->assertSessionMissing('_old_input.current_password');

        $this->assertTrue(Hash::check('sandi-khusus-tes', User::sole()->password));
    }

    public function test_guests_cannot_open_or_submit_the_account_page(): void
    {
        $this->get('/admin/akun')->assertRedirect('/admin/login');
        $this->put('/admin/akun/password', ['password' => 'sandi-baru-aman'])->assertRedirect('/admin/login');
    }
}
