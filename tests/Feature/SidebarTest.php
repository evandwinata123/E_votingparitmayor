<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The admin dashboard renders the admin menu with the collapse toggle.
     */
    public function test_admin_dashboard_renders_the_admin_sidebar_with_the_collapse_toggle(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Menu Admin')
            ->assertSee('id="sb-collapse"', false)
            ->assertSee('title="Perkecil sidebar"', false)
            ->assertDontSee('Menu Super Admin');
    }

    /**
     * The super admin dashboard renders the super admin menu with the collapse toggle.
     */
    public function test_superadmin_dashboard_renders_the_super_admin_sidebar_with_the_collapse_toggle(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($superadmin)
            ->get('/superadmin/dashboard')
            ->assertOk()
            ->assertSee('Menu Super Admin')
            ->assertSee('id="sb-collapse"', false)
            ->assertSee('title="Perkecil sidebar"', false)
            ->assertDontSee('Menu Admin');
    }

    /**
     * The mobile hamburger button is rendered above the sticky page topbar.
     */
    public function test_dashboard_renders_the_mobile_hamburger_button_above_the_topbar(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('id="sb-hamburger"', false)
            ->assertSee('aria-controls="sb-sidebar"', false)
            ->assertSee('z-index: 48;', false);
    }

    /**
     * The current page is highlighted and unrouted entries are not links.
     */
    public function test_active_menu_entry_links_to_the_current_page_while_unrouted_entries_render_disabled(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('href="'.route('admin.dashboard').'"', false)
            ->assertSee('href="'.route('admin.kelola-pemilihan').'"', false)
            ->assertSee('href="'.route('admin.kelola-warga').'"', false)
            ->assertSee('href="'.route('admin.kelola-calon').'"', false)
            ->assertSee('href="'.route('admin.hasil-voting').'"', false)
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('admin/monitoring');

        $superadmin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($superadmin)
            ->get('/superadmin/dashboard')
            ->assertOk()
            ->assertSee('title="Halaman belum tersedia"', false)
            ->assertDontSee('superadmin/monitoring');
    }
}
