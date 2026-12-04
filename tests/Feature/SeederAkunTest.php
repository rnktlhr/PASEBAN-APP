<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Dinas;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Seeder akun: OPD Bappeda hanya punya satu akun (bappeda@domain, peran Bappeda).
 */
class SeederAkunTest extends TestCase
{
    use DatabaseTransactions;

    private function akunBappeda(): array
    {
        $dinas = Dinas::where('instansi_code', '10500')->firstOrFail();

        return [$dinas, User::where('id_dinas', $dinas->id)->get()];
    }

    public function test_seeder_membuat_satu_akun_bappeda(): void
    {
        $this->seed(DatabaseSeeder::class);

        [$dinas, $akun] = $this->akunBappeda();
        $domain = config('paseban.seed.email_domain');

        $this->assertSame('bappeda', $dinas->slug);
        $this->assertCount(1, $akun);
        $this->assertSame("bappeda@{$domain}", $akun->first()->email);
        $this->assertSame(Role::BAPPEDA, $akun->first()->role);
    }

    public function test_seeder_menghapus_akun_bappeda_lama(): void
    {
        $this->seed(DatabaseSeeder::class);
        [$dinas] = $this->akunBappeda();
        $domain = config('paseban.seed.email_domain');

        // Kondisi database lama: OPD Bappeda masih punya akun Dinas bppd-10500@.
        $dinas->update(['slug' => 'bppd-10500']);
        User::create([
            'email' => "bppd-10500@{$domain}",
            'nama' => $dinas->nama,
            'password' => 'rahasia-uji',
            'role' => Role::DINAS,
            'id_dinas' => $dinas->id,
        ]);

        $this->seed(DatabaseSeeder::class);

        [, $akun] = $this->akunBappeda();
        $this->assertSame(["bappeda@{$domain}"], $akun->pluck('email')->all());
        $this->assertFalse(User::where('email', "bppd-10500@{$domain}")->exists());
    }
}
