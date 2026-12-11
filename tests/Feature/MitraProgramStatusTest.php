<?php

namespace Tests\Feature;

use App\Models\Mitra;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MitraProgramStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_educational_mitra_can_have_different_statuses_per_program(): void
    {
        $role = Role::query()->create(['nama_role' => 'Admin LSP']);
        $admin = User::query()->create([
            'id_role' => $role->id_role,
            'nama' => 'Admin Tes',
            'email' => 'admin@example.test',
            'password' => Hash::make('Password123!'),
            'status' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->post(route('mitra.store'), [
                'nama_mitra' => 'Universitas Banua',
                'kategori_mitra' => 'Perguruan Tinggi',
                'alamat' => 'Banjarmasin',
                'status' => 'Calon',
                'jurusans' => [
                    ['nama' => 'Teknik Informatika', 'status' => 'Aktif'],
                    ['nama' => 'Sistem Informasi', 'status' => 'Calon'],
                ],
            ])
            ->assertRedirect(route('mitra.index'));

        $mitra = Mitra::query()
            ->with('jurusans')
            ->where('nama_mitra', 'Universitas Banua')
            ->firstOrFail();

        $this->assertSame(1, Mitra::query()->where('nama_mitra', 'Universitas Banua')->count());
        $this->assertSame('Aktif', $mitra->status);
        $this->assertSame(
            [
                'Sistem Informasi' => 'Calon',
                'Teknik Informatika' => 'Aktif',
            ],
            $mitra->jurusans->sortBy('nama_jurusan')
                ->pluck('status', 'nama_jurusan')
                ->all()
        );

        $this->actingAs($admin)
            ->get(route('mitra.index'))
            ->assertOk()
            ->assertSee('Teknik Informatika')
            ->assertSee('Sistem Informasi')
            ->assertSee('Aktif')
            ->assertSee('Calon');

        $this->actingAs($admin)
            ->get(route('mitra.show', $mitra))
            ->assertOk()
            ->assertSee('Status Kerja Sama')
            ->assertSee('Teknik Informatika')
            ->assertSee('Sistem Informasi');
    }
}
