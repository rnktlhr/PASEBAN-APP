<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Revisi tampilan pasca-UAT: tombol aksesibilitas di halaman publik dan panel, serta foto hero.
 */
class TampilanRevisiUatTest extends TestCase
{
    use DatabaseTransactions;

    private const WIDGET = 'sienna-accessibility@';

    public function test_tombol_aksesibilitas_ada_di_publik_dan_panel(): void
    {
        foreach (['/', '/panduan', '/admin/login', '/dinas/login'] as $url) {
            $this->get($url)->assertOk()->assertSee(self::WIDGET, false);
        }
    }

    public function test_tombol_aksesibilitas_ada_di_dalam_panel_setelah_login(): void
    {
        $admin = \App\Models\User::where('role', \App\Enums\Role::ADMIN_BPS)->firstOrFail();
        $this->actingAs($admin, 'admin')->followingRedirects()->get('/admin')->assertOk()->assertSee(self::WIDGET, false);
    }

    public function test_login_admin_dan_dinas_memakai_logo_paseban_dan_keterangan_pengembang(): void
    {
        foreach (['/admin/login', '/dinas/login'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('images/logo-paseban.png', false)
                ->assertSee('images/logo-ti-umy.png', false)
                ->assertSee('Dikembangkan oleh mahasiswa Teknologi Informasi')
                ->assertSee('Universitas Muhammadiyah Yogyakarta')
                ->assertSee('Kembali ke beranda');
        }
    }

    public function test_navbar_dan_footer_publik_memakai_logo_dan_keterangan_pengembang(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('pb-brand', false)
            ->assertSee('images/logo-ti-umy.png', false)
            ->assertSee('Dikembangkan oleh mahasiswa Teknologi Informasi');
    }

    public function test_navbar_panel_memakai_logo_paseban(): void
    {
        $admin = \App\Models\User::where('role', \App\Enums\Role::ADMIN_BPS)->firstOrFail();
        $this->actingAs($admin, 'admin')->followingRedirects()->get('/admin')->assertOk()
            ->assertSee('pb-brand', false)
            ->assertSee('images/logo-paseban.png', false);
    }

    public function test_judul_dashboard_panel_dan_sapaan_peran(): void
    {
        $admin = \App\Models\User::where('role', \App\Enums\Role::ADMIN_BPS)->firstOrFail();
        $this->actingAs($admin, 'admin')->followingRedirects()->get('/admin')->assertOk()
            ->assertSee('Dashboard PASEBAN')
            ->assertSee('Selamat datang,');
    }

    public function test_panduan_menyebut_diskominfo_tanpa_walidata(): void
    {
        $this->get('/panduan')->assertOk()
            ->assertDontSee('Diskominfo (Walidata)')
            ->assertSee('Diskominfo');
    }

    public function test_foto_hero_gedung_bps_tampil_di_beranda(): void
    {
        $this->assertFileExists(public_path('images/hero-bps-bantul.jpg'));
        $this->get('/')->assertOk()->assertSee('images/hero-bps-bantul.jpg', false);
    }
}
