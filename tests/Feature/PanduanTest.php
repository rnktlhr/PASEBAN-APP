<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use App\Support\PanduanPeran;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Halaman Panduan publik: langkah per peran, alur status, FAQ, dan tautan dari panel.
 */
class PanduanTest extends TestCase
{
    use DatabaseTransactions;

    public function test_halaman_panduan_dapat_dibuka_tanpa_login(): void
    {
        $this->get(route('public.panduan'))
            ->assertOk()
            ->assertSee('Panduan Penggunaan')
            ->assertSeeInOrder(['Pengunjung Umum', 'Dinas / OPD', 'Bappeda', 'Diskominfo', 'Admin BPS'])
            ->assertSee('Alur Status')
            ->assertSee('Pertanyaan yang Sering Diajukan');
    }

    public function test_parameter_peran_memilih_tab_awal(): void
    {
        $this->get(route('public.panduan', ['peran' => 'kominfo']))
            ->assertOk()
            ->assertSee("peran: 'kominfo'", false);

        // Nilai tidak dikenal atau bukan teks kembali ke tab Pengunjung Umum.
        $this->get(route('public.panduan', ['peran' => 'tidak-ada']))->assertOk()->assertSee("peran: 'publik'", false);
        $this->get('/panduan?peran[]=admin')->assertOk()->assertSee("peran: 'publik'", false);
    }

    public function test_menu_panduan_ada_di_navbar_publik(): void
    {
        $this->get(route('home'))->assertOk()->assertSee(route('public.panduan'), false);
    }

    public function test_tautan_panel_membuka_panduan_sesuai_peran(): void
    {
        $peran = [
            'admin' => Role::ADMIN_BPS,
            'kominfo' => Role::KOMINFO,
            'bappeda' => Role::BAPPEDA,
            'dinas' => Role::DINAS,
        ];

        foreach ($peran as $kunci => $role) {
            $user = new User(['role' => $role]);
            $this->assertSame($kunci, PanduanPeran::kunci($user));
            $this->assertStringEndsWith('/panduan?peran=' . $kunci, PanduanPeran::url($user));
        }

        $this->assertSame('publik', PanduanPeran::kunci(null));
    }
}
