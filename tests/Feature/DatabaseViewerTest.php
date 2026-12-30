<?php

use App\Models\User;

function viewerUser(string $role): User
{
    return User::create(['name' => 'Uji', 'email' => "$role@x.test", 'password' => 'password', 'role' => $role]);
}

it('hanya bisa dibuka admin', function () {
    $this->get('/admin/database')->assertRedirect('/masuk');
    $this->actingAs(viewerUser('resepsionis'))->get('/admin/database')->assertForbidden();
    $this->get('/admin/database/users')->assertForbidden();
});

it('menampilkan tabel dan menyamarkan kolom rahasia', function () {
    $admin = viewerUser('superadmin');

    $this->actingAs($admin)->get('/admin/database')->assertOk()->assertSee('users')->assertDontSee('password_reset_tokens');
    $this->get('/admin/database/users')->assertOk()->assertSee('admin@x.test')->assertSee('••••••')->assertDontSee($admin->password);
    $this->get('/admin/database/sessions')->assertNotFound();
    $this->get('/admin/database/tidak_ada')->assertNotFound();
});
