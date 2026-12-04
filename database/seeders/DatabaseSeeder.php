<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Dinas;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Data awal: daftar dinas, 1 akun Admin BPS, dan 1 akun untuk tiap dinas
     * (akun Diskominfo berperan Kominfo, akun Bappeda berperan Bappeda).
     * Password seluruh akun diambil dari SEED_DEFAULT_PASSWORD di .env.
     */
    public function run(): void
    {
        $password = config('paseban.seed.default_password');
        $domain = config('paseban.seed.email_domain');
        $kominfoSlug = config('paseban.seed.kominfo_slug');
        $bappedaSlug = config('paseban.seed.bappeda_slug');

        if (blank($password)) {
            throw new RuntimeException('SEED_DEFAULT_PASSWORD belum diisi di file .env.');
        }

        $this->call([
            SettingSeeder::class,
            DinasSeeder::class,
        ]);

        User::updateOrCreate(
            ['email' => "admin@{$domain}"],
            [
                'nama' => Role::ADMIN_BPS->label(),
                'password' => $password,
                'role' => Role::ADMIN_BPS,
                'id_dinas' => null,
            ],
        );

        foreach (Dinas::all() as $dinas) {
            $akun = User::updateOrCreate(
                ['email' => "{$dinas->slug}@{$domain}"],
                [
                    'nama' => $dinas->nama,
                    'password' => $password,
                    // Kominfo dan Bappeda tetap terikat ke dinasnya, dengan hak akses sesuai perannya.
                    'role' => match ($dinas->slug) {
                        $kominfoSlug => Role::KOMINFO,
                        $bappedaSlug => Role::BAPPEDA,
                        default => Role::DINAS,
                    },
                    'id_dinas' => $dinas->id,
                ],
            );

            // Satu OPD satu akun: akun Dinas lama milik OPD Bappeda (mis. bppd-10500@) dihapus.
            if ($dinas->slug === $bappedaSlug) {
                User::where('id_dinas', $dinas->id)
                    ->where('role', Role::DINAS)
                    ->whereKeyNot($akun->getKey())
                    ->delete();
            }
        }
    }
}
