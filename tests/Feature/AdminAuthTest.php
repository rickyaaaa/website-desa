<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_model_hashes_passwords_and_has_unique_usernames(): void
    {
        $data = ['name' => 'Admin Uji', 'username' => 'admin-uji', 'password' => 'sandi-contoh-uji'];
        $admin = User::create($data)->refresh();

        $this->assertNotSame($data['password'], $admin->password);
        $this->assertTrue(Hash::check($data['password'], $admin->password));
        $this->assertArrayNotHasKey('password', $admin->toArray());

        $this->expectException(QueryException::class);
        User::create(array_replace($data, ['username' => 'ADMIN-UJI']));
    }

    public function test_login_restores_the_intended_page_and_logout_revokes_local_access(): void
    {
        $admin = User::create(['name' => 'Admin Uji', 'username' => 'admin-uji', 'password' => 'sandi-khusus-tes']);

        $this->get('/admin/kontak')->assertRedirect('/admin/login');
        $this->from('/admin/login')->post('/admin/login', ['username' => 'admin-uji', 'password' => 'salah'])
            ->assertSessionHasErrors('username')->assertSessionMissing('_old_input.password');
        $this->assertGuest();
        $this->post('/admin/login', ['username' => 'ADMIN-UJI', 'password' => 'sandi-khusus-tes'])->assertRedirect('/admin/kontak');
        $this->assertAuthenticatedAs($admin);
        $this->withoutVite()->get('/admin/dashboard')->assertOk()->assertSeeText('Admin Uji');
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
    }
}
