<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Host;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_cabang(): void
    {
        $admin = User::create(['name' => 'S', 'email' => 's@b.test', 'password' => 'password', 'role' => 'superadmin']);
        $this->actingAs($admin)->post('/admin/cabang', ['name' => 'Cabang C', 'slug' => 'c'])->assertRedirect();
        $branch = Branch::where('slug', 'c')->firstOrFail();
        $this->put("/admin/cabang/{$branch->id}", ['name' => 'Cabang C2'])->assertRedirect();
        $this->get('/admin/cabang')->assertOk()->assertSee('Cabang C2');
        $this->post("/admin/cabang/{$branch->id}/status")->assertRedirect();
        $this->get('/?cabang=c')->assertNotFound();
        $user = User::create(['name' => 'R', 'email' => 'r@c.test', 'password' => 'password', 'role' => 'resepsionis']);
        $this->actingAs($user)->get('/admin/cabang')->assertForbidden();
    }

    public function test_data_cabang_terpisah(): void
    {
        $other = Branch::create(['name' => 'Cabang B', 'slug' => 'b']);
        Host::create(['name' => 'Orang Pusat']);
        $host = Host::create(['name' => 'Orang B', 'branch_id' => $other->id]);
        $user = User::create(['name' => 'R', 'email' => 'r@b.test', 'password' => 'password', 'role' => 'resepsionis']);

        $this->actingAs($user);
        $this->assertSame(['Orang Pusat'], Host::pluck('name')->all());
        $this->assertNull(Host::find($host->id));

        auth()->logout();
        $this->get('/kunjungan?cabang=b')->assertOk()->assertSee('Orang B')->assertDontSee('Orang Pusat');
    }
}
