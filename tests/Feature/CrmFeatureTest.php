<?php

namespace Tests\Feature;

use App\Models\CrmNotification;
use App\Models\FollowUp;
use App\Models\GoogleAccount;
use App\Models\InteractionHistory;
use App\Models\Meeting;
use App\Models\MemorandumOfUnderstanding;
use App\Models\Mitra;
use App\Models\PartnershipApplication;
use App\Models\PicMitra;
use App\Models\Role;
use App\Models\User;
use App\Models\WhatsappLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CrmFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_crm_tables_are_added_without_changing_the_pkl_mitra_record(): void
    {
        $admin = $this->createUser('Admin LSP', 'admin@example.test');
        $mitra = $this->createMitra();

        $response = $this->actingAs($admin)->get(route('crm.dashboard'));

        $response->assertOk()
            ->assertSee('Status Kerja Sama Calon Mitra')
            ->assertSee($mitra->nama_mitra)
            ->assertDontSee('Jadwal Follow-up')
            ->assertDontSee('Interaksi Terbaru')
            ->assertDontSee('Siap Mendaftar')
            ->assertDontSee('Tertarik');

        $this->actingAs($admin)
            ->post(route('crm.status.update'), [
                'id_mitra' => $mitra->id_mitra,
                'status' => 'Tertarik',
            ])
            ->assertSessionHasErrors('status');
        foreach ([
            'aktivitas_kontak',
            'riwayat_interaksi',
            'follow_up',
            'whatsapp_log',
            'jadwal_meeting',
            'google_calendar',
            'status_kerja_sama_calon_mitra',
            'pengajuan_kerja_sama',
            'data_mou',
            'notifikasi',
            'akun_google',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing CRM table: {$table}");
        }

        $this->assertSame('Calon', $mitra->fresh()->status);
        $this->assertTrue(Schema::hasColumn('data_mitra', 'nama_mitra'));
    }

    public function test_status_dashboard_lists_each_mitra_with_its_latest_status_and_note(): void
    {
        $admin = $this->createUser('Admin LSP', 'admin@example.test');
        $mitra = $this->createMitra();

        $this->actingAs($admin)
            ->post(route('crm.status.update'), [
                'id_mitra' => $mitra->id_mitra,
                'status' => 'Merespons',
                'catatan' => 'Meminta jadwal pertemuan.',
            ])
            ->assertRedirect(route('crm.dashboard'));

        $this->actingAs($admin)
            ->get(route('crm.dashboard'))
            ->assertOk()
            ->assertSee($mitra->nama_mitra)
            ->assertSee('Merespons')
            ->assertSee('Meminta jadwal pertemuan.');
    }

    public function test_admin_can_record_interaction_and_feedback_without_changing_pkl_status(): void
    {
        $admin = $this->createUser('Admin LSP', 'admin@example.test');
        $mitra = $this->createMitra();
        $pic = $this->createPic($mitra);

        $response = $this->actingAs($admin)->post(route('crm.interactions.store'), [
            'id_mitra' => $mitra->id_mitra,
            'id_pic' => $pic->id_pic,
            'tanggal_kontak' => now()->toDateString(),
            'waktu_kontak' => '10:15',
            'media' => 'Telepon',
            'status_kontak' => 'Berhasil',
            'jenis_interaksi' => 'Telepon',
            'arah_interaksi' => 'Masuk',
            'isi_interaksi' => 'Mitra meminta proposal kerja sama.',
            'feedback' => 'Mohon kirimkan informasi lebih lanjut.',
            'hasil_interaksi' => 'Menunggu',
            'catatan' => 'Kontak awal',
        ]);

        $response->assertRedirect(route('crm.interactions'));
        $this->assertDatabaseHas('riwayat_interaksi', [
            'id_mitra' => $mitra->id_mitra,
            'feedback' => 'Mohon kirimkan informasi lebih lanjut.',
            'hasil_interaksi' => 'Menunggu',
        ]);
        $this->assertDatabaseHas('status_kerja_sama_calon_mitra', [
            'id_mitra' => $mitra->id_mitra,
            'status' => 'Merespons',
        ]);
        $this->assertSame('Calon', $mitra->fresh()->status);
    }

    public function test_custom_contact_media_can_be_saved_and_edited(): void
    {
        $admin = $this->createUser('Admin LSP', 'admin@example.test');
        $mitra = $this->createMitra();
        $pic = $this->createPic($mitra);

        $this->actingAs($admin)
            ->get(route('crm.interactions.create'))
            ->assertOk()
            ->assertSee('Sebutkan media kontak')
            ->assertSee('media_lainnya');

        $this->post(route('crm.interactions.store'), [
            'id_mitra' => $mitra->id_mitra,
            'id_pic' => $pic->id_pic,
            'tanggal_kontak' => now()->toDateString(),
            'waktu_kontak' => '10:15',
            'media' => 'Lainnya',
            'media_lainnya' => 'Tatap muka',
            'status_kontak' => 'Berhasil',
            'jenis_interaksi' => 'Meeting',
            'arah_interaksi' => 'Masuk',
            'isi_interaksi' => 'Pembahasan kerja sama langsung.',
            'hasil_interaksi' => 'Menunggu',
        ])->assertRedirect(route('crm.interactions'));

        $interaction = InteractionHistory::query()->firstOrFail();
        $this->assertDatabaseHas('aktivitas_kontak', [
            'id_aktivitas' => $interaction->id_aktivitas,
            'media' => 'Tatap muka',
        ]);

        $this->get(route('crm.interactions.edit', $interaction))
            ->assertOk()
            ->assertSee('value="Tatap muka"', false);
    }

    public function test_admin_can_create_update_and_delete_interaction_from_separate_pages(): void
    {
        $admin = $this->createUser('Admin LSP', 'admin@example.test');
        $mitra = $this->createMitra();
        $pic = $this->createPic($mitra);

        $this->actingAs($admin)
            ->get(route('crm.interactions'))
            ->assertOk()
            ->assertSee('Riwayat Interaksi')
            ->assertSee('Tambah Interaksi')
            ->assertDontSee('Catat Aktivitas Kontak');

        $this->get(route('crm.interactions.create'))
            ->assertOk()
            ->assertSee('Tambah Aktivitas dan Interaksi');

        $interactionData = [
            'id_mitra' => $mitra->id_mitra,
            'id_pic' => $pic->id_pic,
            'tanggal_kontak' => now()->toDateString(),
            'waktu_kontak' => '10:15',
            'media' => 'WhatsApp',
            'status_kontak' => 'Berhasil',
            'jenis_interaksi' => 'WhatsApp',
            'arah_interaksi' => 'Keluar',
            'isi_interaksi' => 'Mengirim informasi kerja sama.',
            'feedback' => 'Akan ditinjau.',
            'hasil_interaksi' => 'Menunggu',
            'catatan' => 'Kontak awal.',
        ];

        $this->post(route('crm.interactions.store'), $interactionData)
            ->assertRedirect(route('crm.interactions'));

        $interaction = InteractionHistory::query()->firstOrFail();
        $this->get(route('crm.interactions.edit', $interaction))
            ->assertOk()
            ->assertSee('Edit Aktivitas dan Interaksi');

        $updatedInteractionData = [
            ...$interactionData,
            'media' => 'Email',
            'status_kontak' => 'Tidak Berhasil',
            'jenis_interaksi' => 'Email',
            'arah_interaksi' => 'Masuk',
            'isi_interaksi' => 'Mitra meminta pengiriman ulang informasi.',
            'feedback' => 'Informasi belum diterima.',
            'hasil_interaksi' => 'Ditolak',
            'catatan' => 'Hubungi kembali bulan depan.',
        ];

        $this->put(route('crm.interactions.update', $interaction), $updatedInteractionData)
            ->assertRedirect(route('crm.interactions'));

        $this->assertDatabaseHas('riwayat_interaksi', [
            'id_interaksi' => $interaction->id_interaksi,
            'jenis_interaksi' => 'Email',
            'isi_interaksi' => 'Mitra meminta pengiriman ulang informasi.',
            'hasil_interaksi' => 'Ditolak',
        ]);
        $this->assertDatabaseHas('aktivitas_kontak', [
            'id_aktivitas' => $interaction->id_aktivitas,
            'media' => 'Email',
            'status_kontak' => 'Tidak Berhasil',
            'catatan' => 'Hubungi kembali bulan depan.',
        ]);

        $linkedFollowUp = FollowUp::query()->create([
            'id_mitra' => $mitra->id_mitra,
            'id_pic' => $pic->id_pic,
            'id_user' => $admin->id_user,
            'id_interaksi' => $interaction->id_interaksi,
            'tanggal_follow_up' => now()->addDay(),
            'tujuan_follow_up' => 'Tindak lanjuti hasil interaksi.',
            'status_follow_up' => 'Terjadwal',
        ]);

        $this->get(route('crm.interactions.delete.confirm', $interaction))
            ->assertOk()
            ->assertSee('Hapus Riwayat Interaksi?')
            ->assertSee('1 follow-up terkait');

        $this->delete(route('crm.interactions.destroy', $interaction))
            ->assertRedirect(route('crm.interactions'));

        $this->assertDatabaseMissing('riwayat_interaksi', [
            'id_interaksi' => $interaction->id_interaksi,
        ]);
        $this->assertDatabaseMissing('aktivitas_kontak', [
            'id_aktivitas' => $interaction->id_aktivitas,
        ]);
        $this->assertDatabaseHas('follow_up', [
            'id_follow_up' => $linkedFollowUp->id_follow_up,
            'id_interaksi' => null,
        ]);
    }

    public function test_non_admin_cannot_access_administrative_crm_pages(): void
    {
        $partner = $this->createUser('PIC Mitra', 'pic@example.test');

        $this->actingAs($partner)->get(route('crm.interactions'))->assertForbidden();
    }

    public function test_partner_role_cannot_access_legacy_pkl_routes(): void
    {
        $partner = $this->createUser('PIC Mitra', 'pic@example.test');
        $admin = $this->createUser('Admin LSP', 'admin@example.test');

        $this->actingAs($partner)->get(route('dashboard'))->assertRedirect(route('crm.partner'));
        $this->actingAs($partner)->get(route('mitra.index'))->assertForbidden();
        $this->actingAs($partner)->get(route('profile.show'))->assertOk();
        $this->actingAs($partner)->put(route('profile.password.update'), [])->assertSessionHasErrors('password_baru');
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
    }

    public function test_partner_portal_uses_google_identity_and_does_not_expose_internal_interactions(): void
    {
        $partner = $this->createUser('PIC Mitra', 'changed@example.test');
        $mitra = $this->createMitra();
        $pic = $this->createPic($mitra);
        GoogleAccount::query()->create([
            'id_user' => $partner->id_user,
            'google_id' => 'google-pic-123',
            'email_google' => $pic->email,
            'status_koneksi' => 'Terhubung',
        ]);
        InteractionHistory::query()->create([
            'id_mitra' => $mitra->id_mitra,
            'id_pic' => $pic->id_pic,
            'id_user' => $this->createUser('Admin LSP', 'admin@example.test')->id_user,
            'jenis_interaksi' => 'Email',
            'arah_interaksi' => 'Keluar',
            'isi_interaksi' => 'Catatan internal admin.',
            'hasil_interaksi' => 'Menunggu',
        ]);

        $this->actingAs($partner)
            ->get(route('crm.partner'))
            ->assertOk()
            ->assertSee('Pengajuan Kerja Sama')
            ->assertDontSee('Catatan internal admin.');
    }

    public function test_pic_mitra_role_is_available_on_user_create_and_edit_forms(): void
    {
        $admin = $this->createUser('Admin LSP', 'admin@example.test');
        $managedUser = $this->createUser('Pimpinan', 'pimpinan@example.test');
        $partnerRole = Role::query()->where('nama_role', 'PIC Mitra')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('users.create'))
            ->assertOk()
            ->assertSee('PIC Mitra')
            ->assertSee('value="'.$partnerRole->id_role.'"', false)
            ->assertSee('name="nama"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="id_role"', false)
            ->assertSee('name="no_whatsapp"', false)
            ->assertSee('name="status"', false);

        $this->actingAs($admin)
            ->get(route('users.edit', $managedUser))
            ->assertOk()
            ->assertSee('PIC Mitra')
            ->assertSee('value="'.$partnerRole->id_role.'"', false);
    }

    public function test_admin_can_create_user_with_same_fields_as_edit_form(): void
    {
        $admin = $this->createUser('Admin LSP', 'admin@example.test');
        $pimpinanRole = Role::query()->firstOrCreate(['nama_role' => 'Pimpinan']);

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'nama' => 'Budi Santoso',
                'email' => 'budi@example.test',
                'id_role' => $pimpinanRole->id_role,
                'no_whatsapp' => '08123456789',
                'status' => 'aktif',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'nama' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'id_role' => $pimpinanRole->id_role,
            'no_whatsapp' => '08123456789',
            'status' => 'aktif',
        ]);
    }

    public function test_pic_user_can_login_and_reach_the_partner_portal_with_matching_pic_email(): void
    {
        $partner = $this->createUser('PIC Mitra', 'pic@example.test');
        $this->createPic($this->createMitra());

        $this->post(route('login.process'), [
            'email' => 'pic@example.test',
            'password' => 'Password123!',
        ])->assertRedirect(route('crm.partner'));

        $this->get(route('crm.partner'))
            ->assertOk()
            ->assertSee('Pengajuan Kerja Sama')
            ->assertSee('Data MoU')
            ->assertDontSee('Portal Mitra');
    }

    public function test_admin_can_promote_a_pic_user_and_the_user_can_access_admin_dashboard(): void
    {
        $admin = $this->createUser('Admin LSP', 'admin@example.test');
        $picUser = $this->createUser('PIC Mitra', 'pic@example.test');
        $this->createPic($this->createMitra(), 'pic@example.test');
        $adminRole = Role::query()->firstOrCreate(['nama_role' => 'Admin LSP']);

        $this->actingAs($admin)
            ->put(route('users.update', $picUser), [
                'id_role' => $adminRole->id_role,
                'nama' => $picUser->nama,
                'email' => $picUser->email,
                'password' => '',
                'no_whatsapp' => null,
                'status' => 'aktif',
            ])
            ->assertRedirect(route('users.index'));

        $promotedUser = $picUser->fresh();
        $this->assertSame('Admin LSP', $promotedUser->role?->nama_role);

        $this->actingAs($promotedUser)
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_google_login_auto_registers_only_an_active_pic(): void
    {
        $this->createPic($this->createMitra());
        $this->prepareGoogleLogin('pic@example.test', 'google-pic-123');

        $response = $this->requestGoogleCallback();

        $response->assertRedirect(route('google.password.setup'));
        $this->assertGuest();
        $user = User::query()->where('email', 'pic@example.test')->firstOrFail();
        $this->assertSame('PIC Mitra', $user->role?->nama_role);
        $this->assertFalse($user->hasAppPassword());
        $this->assertDatabaseHas('akun_google', [
            'id_user' => $user->id_user,
            'google_id' => 'google-pic-123',
            'email_google' => 'pic@example.test',
        ]);

        $this->post(route('google.password.store'), [
            'password' => 'PartnerPass123!',
            'password_confirmation' => 'PartnerPass123!',
        ])->assertRedirect(route('crm.partner'));

        $this->assertAuthenticatedAs($user->fresh());
        $this->assertTrue($user->fresh()->hasAppPassword());
    }

    public function test_google_login_rejects_an_email_not_registered_as_an_active_pic(): void
    {
        $this->prepareGoogleLogin('not-a-pic@example.test', 'google-unregistered-123');

        $this->requestGoogleCallback()
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertDatabaseMissing('users', ['email' => 'not-a-pic@example.test']);
        $this->assertGuest();
    }

    public function test_promoted_pic_can_log_in_with_google_as_an_admin(): void
    {
        $email = 'admin@example.test';
        $user = $this->createUser('PIC Mitra', $email);
        $this->createPic($this->createMitra(), $email);
        $adminRole = Role::query()->firstOrCreate(['nama_role' => 'Admin LSP']);
        $user->update(['id_role' => $adminRole->id_role]);
        $this->prepareGoogleLogin($email, 'google-admin-123');

        $this->requestGoogleCallback()->assertRedirect(route('dashboard'));

        $this->assertSame('Admin LSP', $user->fresh()->role?->nama_role);
        $this->assertAuthenticatedAs($user->fresh());
        $this->assertDatabaseHas('akun_google', [
            'id_user' => $user->id_user,
            'google_id' => 'google-admin-123',
        ]);
    }

    public function test_google_login_rejects_an_existing_pic_role_user_without_an_active_pic_record(): void
    {
        $email = 'unregistered-pic@example.test';
        $this->createUser('PIC Mitra', $email);
        $this->prepareGoogleLogin($email, 'google-unregistered-pic-123');

        $this->requestGoogleCallback()
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertDatabaseMissing('akun_google', ['email_google' => $email]);
        $this->assertGuest();
    }

    public function test_missing_whatsapp_configuration_is_logged_as_failed_not_successful(): void
    {
        Storage::fake('local');
        config([
            'services.whatsapp.access_token' => null,
            'services.whatsapp.phone_number_id' => null,
            'services.whatsapp.graph_api_version' => 'v27.0',
        ]);
        $admin = $this->createUser('Admin LSP', 'admin@example.test');
        $mitra = $this->createMitra();
        $pic = $this->createPic($mitra);

        $this->actingAs($admin)->get(route('crm.whatsapp'))
            ->assertOk()
            ->assertSee('Sebutkan jenis pesan')
            ->assertSee('jenis_pesan_lainnya');

        $response = $this->actingAs($admin)->post(route('crm.whatsapp.send'), [
            'id_mitra' => $mitra->id_mitra,
            'id_pic' => $pic->id_pic,
            'pesan' => 'Informasi kerja sama.',
            'jenis_pesan' => 'Lainnya',
            'jenis_pesan_lainnya' => 'Undangan acara',
        ]);

        $response->assertRedirect(route('crm.whatsapp'))->assertSessionHasErrors('whatsapp');
        $this->assertDatabaseHas('whatsapp_log', [
            'id_mitra' => $mitra->id_mitra,
            'jenis_pesan' => 'Undangan acara',
            'status_pengiriman' => 'Gagal',
        ]);
    }

    public function test_admin_can_delete_whatsapp_log_and_its_attachment(): void
    {
        Storage::fake('local');
        $admin = $this->createUser('Admin LSP', 'admin@example.test');
        $mitra = $this->createMitra();
        $pic = $this->createPic($mitra);
        $filePath = UploadedFile::fake()
            ->create('lampiran.pdf', 100, 'application/pdf')
            ->store('crm/whatsapp', 'local');
        $message = WhatsappLog::query()->create([
            'id_mitra' => $mitra->id_mitra,
            'id_pic' => $pic->id_pic,
            'no_tujuan' => $pic->no_whatsapp,
            'pesan' => 'Informasi kerja sama.',
            'file_dokumen' => $filePath,
            'jenis_pesan' => 'Informasi',
            'status_pengiriman' => 'Gagal',
        ]);

        $this->actingAs($admin)
            ->get(route('crm.whatsapp.delete.confirm', $message->id_whatsapp_log))
            ->assertOk()
            ->assertSee('Hapus Riwayat WhatsApp?');

        $this->delete(route('crm.whatsapp.destroy', $message->id_whatsapp_log))
            ->assertRedirect(route('crm.whatsapp'));

        $this->assertDatabaseMissing('whatsapp_log', [
            'id_whatsapp_log' => $message->id_whatsapp_log,
        ]);
        Storage::disk('local')->assertMissing($filePath);
    }

    public function test_admin_can_create_edit_and_delete_meeting_from_separate_pages(): void
    {
        $admin = $this->createUser('Admin LSP', 'admin@example.test');
        $mitra = $this->createMitra();
        $pic = $this->createPic($mitra);

        $this->actingAs($admin)
            ->get(route('crm.meetings'))
            ->assertOk()
            ->assertSee('Akun Google Calendar belum terhubung.')
            ->assertSee('Tambah Jadwal');

        $this->get(route('crm.meetings.create'))
            ->assertOk()
            ->assertSee('Tambah Jadwal Meeting');

        $this->post(route('crm.meetings.store'), [
            'id_mitra' => $mitra->id_mitra,
            'id_pic' => $pic->id_pic,
            'tanggal_meeting' => now()->addDays(3)->toDateString(),
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:00',
            'lokasi' => 'Ruang Meeting LSP',
            'agenda' => 'Pembahasan kerja sama.',
        ])->assertRedirect(route('crm.meetings'));

        $meeting = Meeting::query()->firstOrFail();
        $this->get(route('crm.meetings'))
            ->assertOk()
            ->assertSee('Pembahasan kerja sama.');

        $this->get(route('crm.meetings.edit', $meeting))
            ->assertOk()
            ->assertSee('Edit Jadwal Meeting');

        $this->put(route('crm.meetings.update', $meeting), [
            'id_mitra' => $mitra->id_mitra,
            'id_pic' => $pic->id_pic,
            'tanggal_meeting' => now()->addDays(4)->toDateString(),
            'waktu_mulai' => '10:00',
            'waktu_selesai' => '11:00',
            'lokasi' => 'Ruang Rapat',
            'agenda' => 'Pembahasan kerja sama lanjutan.',
        ])->assertRedirect(route('crm.meetings'));

        $this->get(route('crm.meetings.delete.confirm', $meeting))
            ->assertOk()
            ->assertSee('Hapus Jadwal Meeting?')
            ->assertSee('Pembahasan kerja sama lanjutan.');

        $this->delete(route('crm.meetings.delete', $meeting))
            ->assertRedirect(route('crm.meetings'));

        $this->assertDatabaseMissing('jadwal_meeting', ['id_meeting' => $meeting->id_meeting]);
        $this->assertDatabaseMissing('google_calendar', ['id_meeting' => $meeting->id_meeting]);
    }

    public function test_due_follow_up_notifies_admin_once_and_marks_follow_up_overdue(): void
    {
        $admin = $this->createUser('Admin LSP', 'admin@example.test');
        $mitra = $this->createMitra();
        $pic = $this->createPic($mitra);
        $followUp = FollowUp::query()->create([
            'id_mitra' => $mitra->id_mitra,
            'id_pic' => $pic->id_pic,
            'id_user' => $admin->id_user,
            'tanggal_follow_up' => now()->subMinute(),
            'tujuan_follow_up' => 'Menanyakan keputusan proposal.',
            'status_follow_up' => 'Terjadwal',
        ]);

        Artisan::call('app:notify-due-follow-ups');
        Artisan::call('app:notify-due-follow-ups');

        $this->assertSame('Terlewat', $followUp->fresh()->status_follow_up);
        $this->assertDatabaseCount('notifikasi', 1);
    }

    public function test_admin_can_create_update_and_delete_follow_up_from_separate_pages(): void
    {
        $admin = $this->createUser('Admin LSP', 'admin@example.test');
        $mitra = $this->createMitra();
        $pic = $this->createPic($mitra);

        $this->actingAs($admin)
            ->get(route('crm.follow-ups'))
            ->assertOk()
            ->assertSee('Daftar Follow-up')
            ->assertSee('Tambah Follow-up')
            ->assertDontSee('Buat Jadwal Follow-up');

        $this->get(route('crm.follow-ups.create'))
            ->assertOk()
            ->assertSee('Tambah Jadwal Follow-up');

        $this->post(route('crm.follow-ups.store'), [
            'id_mitra' => $mitra->id_mitra,
            'id_pic' => $pic->id_pic,
            'tanggal_follow_up' => now()->addDay()->format('Y-m-d\TH:i'),
            'tujuan_follow_up' => 'Menanyakan keputusan proposal.',
        ])->assertRedirect(route('crm.follow-ups'));

        $followUp = FollowUp::query()->firstOrFail();
        $this->get(route('crm.follow-ups.edit', $followUp))
            ->assertOk()
            ->assertSee('Edit Jadwal Follow-up');

        $this->put(route('crm.follow-ups.update', $followUp), [
            'id_mitra' => $mitra->id_mitra,
            'id_pic' => $pic->id_pic,
            'tanggal_follow_up' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'tujuan_follow_up' => 'Menindaklanjuti proposal terbaru.',
        ])->assertRedirect(route('crm.follow-ups'));

        $this->assertDatabaseHas('follow_up', [
            'id_follow_up' => $followUp->id_follow_up,
            'tujuan_follow_up' => 'Menindaklanjuti proposal terbaru.',
            'status_follow_up' => 'Terjadwal',
        ]);

        $this->get(route('crm.follow-ups.delete.confirm', $followUp))
            ->assertOk()
            ->assertSee('Hapus Jadwal Follow-up?');

        $this->delete(route('crm.follow-ups.destroy', $followUp))
            ->assertRedirect(route('crm.follow-ups'));

        $this->assertDatabaseMissing('follow_up', [
            'id_follow_up' => $followUp->id_follow_up,
        ]);
    }

    public function test_only_partner_can_submit_an_application_and_admin_can_record_its_decision(): void
    {
        $admin = $this->createUser('Admin LSP', 'admin@example.test');
        $pimpinan = $this->createUser('Pimpinan', 'pimpinan@example.test');
        $partner = $this->createUser('PIC Mitra', 'pic@example.test');
        $mitra = $this->createMitra();
        $pic = $this->createPic($mitra);
        $jurusan = $mitra->jurusans()->create(['nama_jurusan' => 'Sistem Informasi']);
        $pic->jurusans()->attach($jurusan->id_jurusan_mitra);

        $this->actingAs($admin)
            ->get(route('crm.partnerships'))
            ->assertOk()
            ->assertDontSee('Catat Pengajuan');

        $this->actingAs($admin)
            ->get(route('crm.mou.index'))
            ->assertOk()
            ->assertSee('Data MoU')
            ->assertSee('Tambah MoU')
            ->assertDontSee('Unggah MoU yang Disetujui');

        $this->actingAs($admin)
            ->post(route('crm.partnerships.store'), [
                'id_mitra' => $mitra->id_mitra,
                'tujuan_kerja_sama' => 'Pengajuan dari admin tidak diperbolehkan.',
            ])
            ->assertForbidden();
        $this->assertDatabaseCount('pengajuan_kerja_sama', 0);

        $this->actingAs($partner)
            ->post(route('crm.partnerships.store'), [
                'id_jurusan_mitra' => $jurusan->id_jurusan_mitra,
                'tujuan_kerja_sama' => 'Pengajuan kerja sama oleh mitra.',
            ])
            ->assertRedirect(route('crm.partner'));

        $this->actingAs($partner)
            ->post(route('crm.partnerships.store'), [
                'id_jurusan_mitra' => $jurusan->id_jurusan_mitra,
                'tujuan_kerja_sama' => 'Pengajuan duplikat untuk jurusan yang sama.',
            ])
            ->assertSessionHasErrors('id_jurusan_mitra');

        foreach ([$admin, $pimpinan] as $recipient) {
            $this->assertDatabaseHas('notifikasi', [
                'id_user' => $recipient->id_user,
                'judul' => 'Pengajuan kerja sama baru',
                'jenis_notifikasi' => 'pengajuan_kerja_sama',
            ]);
        }

        $this->actingAs($pimpinan)
            ->get(route('crm.notifications'))
            ->assertOk()
            ->assertSee('Pengajuan kerja sama baru');

        $application = PartnershipApplication::query()->firstOrFail();
        $this->actingAs($admin)
            ->post(route('crm.partnerships.decide', $application), [
                'status_pengajuan' => 'Disetujui',
                'catatan' => 'Disetujui pimpinan.',
            ])
            ->assertRedirect(route('crm.partnerships'));

        $this->assertDatabaseHas('pengajuan_kerja_sama', [
            'id_pengajuan' => $application->id_pengajuan,
            'id_jurusan_mitra' => $jurusan->id_jurusan_mitra,
            'status_pengajuan' => 'Disetujui',
        ]);
        $this->assertDatabaseMissing('status_kerja_sama_calon_mitra', [
            'id_mitra' => $application->id_mitra,
            'status' => 'Diterima',
        ]);

        $partnerNotification = CrmNotification::query()
            ->where('id_user', $partner->id_user)
            ->where('judul', 'Pengajuan kerja sama Disetujui')
            ->firstOrFail();

        $this->actingAs($partner)
            ->get(route('crm.partner'))
            ->assertOk()
            ->assertSee('topbar-notifications-count')
            ->assertSee('1');

        $this->actingAs($partner)
            ->get(route('crm.notifications.open', $partnerNotification))
            ->assertRedirect(route('crm.partner'));

        $this->assertDatabaseHas('notifikasi', [
            'id_notifikasi' => $partnerNotification->id_notifikasi,
            'status_baca' => true,
        ]);

        $this->actingAs($partner)
            ->get(route('crm.partner'))
            ->assertOk()
            ->assertDontSee('topbar-notifications-count');
    }

    public function test_contact_times_are_used_for_interaction_history_display(): void
    {
        config(['app.display_timezone' => 'Asia/Makassar']);
        $admin = $this->createUser('Admin LSP', 'admin@example.test');
        $mitra = $this->createMitra();
        $pic = $this->createPic($mitra);

        $this->actingAs($admin)
            ->get(route('crm.interactions'))
            ->assertOk()
            ->assertDontSee('Tertarik');

        $this->actingAs($admin)
            ->from(route('crm.interactions'))
            ->post(route('crm.interactions.store'), [
                'id_mitra' => $mitra->id_mitra,
                'id_pic' => $pic->id_pic,
                'tanggal_kontak' => '2026-12-07',
                'waktu_kontak' => '13:00',
                'media' => 'Telepon',
                'status_kontak' => 'Berhasil',
                'jenis_interaksi' => 'Telepon',
                'arah_interaksi' => 'Keluar',
                'isi_interaksi' => 'Tes hasil interaksi yang dihapus.',
                'hasil_interaksi' => 'Tertarik',
            ])
            ->assertSessionHasErrors('hasil_interaksi');

        $this->actingAs($admin)
            ->post(route('crm.interactions.store'), [
                'id_mitra' => $mitra->id_mitra,
                'id_pic' => $pic->id_pic,
                'tanggal_kontak' => '2026-12-07',
                'waktu_kontak' => '13:00',
                'media' => 'Telepon',
                'status_kontak' => 'Berhasil',
                'jenis_interaksi' => 'Telepon',
                'arah_interaksi' => 'Keluar',
                'isi_interaksi' => 'Tes waktu interaksi.',
                'hasil_interaksi' => 'Menunggu',
            ])
            ->assertRedirect(route('crm.interactions'));

        $this->assertDatabaseHas('aktivitas_kontak', [
            'tanggal_kontak' => '2026-12-07',
            'waktu_kontak' => '13:00:00',
        ]);
        $this->assertDatabaseHas('status_kerja_sama_calon_mitra', [
            'id_mitra' => $mitra->id_mitra,
            'status' => 'Merespons',
        ]);

        $this->actingAs($admin)
            ->get(route('crm.interactions'))
            ->assertOk()
            ->assertSee('07/12/2026 13:00');
    }

    public function test_pimpinan_can_decide_directly_but_cannot_store_a_mou(): void
    {
        $pimpinan = $this->createUser('Pimpinan', 'pimpinan@example.test');
        $mitra = $this->createMitra();
        $application = PartnershipApplication::query()->create([
            'id_mitra' => $mitra->id_mitra,
            'tanggal_pengajuan' => now(),
            'tujuan_kerja_sama' => 'Pengajuan kerja sama.',
            'status_pengajuan' => 'Menunggu',
        ]);

        $this->actingAs($pimpinan)
            ->get(route('crm.partnerships'))
            ->assertOk()
            ->assertSee('Setujui')
            ->assertDontSee('Simpan MoU yang Disetujui');

        $this->actingAs($pimpinan)
            ->get(route('crm.mou.index'))
            ->assertOk()
            ->assertSee('Data MoU')
            ->assertDontSee('Tambah MoU');

        $this->actingAs($pimpinan)
            ->post(route('crm.partnerships.decide', $application), [
                'status_pengajuan' => 'Disetujui',
                'catatan' => 'Disetujui langsung oleh pimpinan.',
            ])
            ->assertRedirect(route('crm.partnerships'));

        $this->assertDatabaseHas('pengajuan_kerja_sama', [
            'id_pengajuan' => $application->id_pengajuan,
            'status_pengajuan' => 'Disetujui',
        ]);

        $this->actingAs($pimpinan)
            ->post(route('crm.mou.store'), [])
            ->assertForbidden();
    }

    public function test_pic_can_only_view_mous_for_assigned_programs(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('crm/mou/assigned.pdf', 'assigned');
        Storage::disk('local')->put('crm/mou/unassigned.pdf', 'unassigned');

        $partner = $this->createUser('PIC Mitra', 'pic@example.test');
        $mitra = Mitra::query()->create([
            'nama_mitra' => 'Universitas Contoh',
            'bidang_usaha' => 'Perguruan Tinggi',
            'alamat' => 'Banjarmasin',
            'status' => 'Aktif',
        ]);
        $pic = $this->createPic($mitra);
        $assignedJurusan = $mitra->jurusans()->create(['nama_jurusan' => 'Sistem Informasi']);
        $unassignedJurusan = $mitra->jurusans()->create(['nama_jurusan' => 'Teknik Informatika']);
        $pic->jurusans()->attach($assignedJurusan->id_jurusan_mitra);

        $assignedApplication = PartnershipApplication::query()->create([
            'id_mitra' => $mitra->id_mitra,
            'id_jurusan_mitra' => $assignedJurusan->id_jurusan_mitra,
            'tanggal_pengajuan' => now(),
            'tujuan_kerja_sama' => 'Kerja sama Sistem Informasi.',
            'status_pengajuan' => 'Disetujui',
        ]);
        $unassignedApplication = PartnershipApplication::query()->create([
            'id_mitra' => $mitra->id_mitra,
            'id_jurusan_mitra' => $unassignedJurusan->id_jurusan_mitra,
            'tanggal_pengajuan' => now(),
            'tujuan_kerja_sama' => 'Kerja sama Teknik Informatika.',
            'status_pengajuan' => 'Disetujui',
        ]);
        $assignedMou = MemorandumOfUnderstanding::query()->create([
            'id_mitra' => $mitra->id_mitra,
            'id_pengajuan' => $assignedApplication->id_pengajuan,
            'nomor_mou' => 'MOU-SI-001',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_berakhir' => '2027-12-01',
            'status_mou' => 'Aktif',
            'file_mou' => 'crm/mou/assigned.pdf',
        ]);
        $unassignedMou = MemorandumOfUnderstanding::query()->create([
            'id_mitra' => $mitra->id_mitra,
            'id_pengajuan' => $unassignedApplication->id_pengajuan,
            'nomor_mou' => 'MOU-TI-001',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_berakhir' => '2027-12-01',
            'status_mou' => 'Aktif',
            'file_mou' => 'crm/mou/unassigned.pdf',
        ]);

        $this->actingAs($partner)
            ->get(route('crm.mou.index'))
            ->assertOk()
            ->assertSee('MOU-SI-001')
            ->assertDontSee('MOU-TI-001');

        $this->get(route('crm.mou.show', $assignedMou->id_mou))->assertOk();
        $this->get(route('crm.mou.show', $unassignedMou->id_mou))->assertNotFound();
        $this->get(route('crm.mou.download', $assignedMou->id_mou))->assertOk();
        $this->get(route('crm.mou.download', $unassignedMou->id_mou))->assertNotFound();
    }

    public function test_admin_can_create_update_view_and_delete_mou_from_separate_pages(): void
    {
        Storage::fake('local');
        $admin = $this->createUser('Admin LSP', 'admin@example.test');
        $mitra = $this->createMitra();
        $sistemInformasi = $mitra->jurusans()->create(['nama_jurusan' => 'Sistem Informasi']);
        $teknikInformatika = $mitra->jurusans()->create(['nama_jurusan' => 'Teknik Informatika']);
        $application = PartnershipApplication::query()->create([
            'id_mitra' => $mitra->id_mitra,
            'id_jurusan_mitra' => $sistemInformasi->id_jurusan_mitra,
            'tanggal_pengajuan' => now(),
            'tujuan_kerja_sama' => 'Kerja sama sertifikasi kompetensi.',
            'status_pengajuan' => 'Disetujui',
        ]);
        $secondApplication = PartnershipApplication::query()->create([
            'id_mitra' => $mitra->id_mitra,
            'id_jurusan_mitra' => $teknikInformatika->id_jurusan_mitra,
            'tanggal_pengajuan' => now(),
            'tujuan_kerja_sama' => 'Kerja sama sertifikasi Teknik Informatika.',
            'status_pengajuan' => 'Disetujui',
        ]);

        $this->actingAs($admin)
            ->get(route('crm.mou.create'))
            ->assertOk()
            ->assertSee('Tambah Data MoU')
            ->assertSee($mitra->nama_mitra)
            ->assertSee('Sistem Informasi')
            ->assertSee('Teknik Informatika');

        $this->post(route('crm.mou.store'), [
            'id_pengajuan' => $application->id_pengajuan,
            'nomor_mou' => 'MOU-001/2026',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_berakhir' => '2027-12-01',
            'file_mou' => UploadedFile::fake()->create('mou-lama.pdf', 100, 'application/pdf'),
            'keterangan' => 'Kerja sama tahap pertama.',
        ])->assertRedirect(route('crm.mou.index'));

        $this->post(route('crm.mou.store'), [
            'id_pengajuan' => $secondApplication->id_pengajuan,
            'nomor_mou' => 'MOU-TEK-001/2026',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_berakhir' => '2027-12-01',
            'file_mou' => UploadedFile::fake()->create('mou-teknik.pdf', 100, 'application/pdf'),
            'keterangan' => 'Kerja sama khusus Teknik Informatika.',
        ])->assertRedirect(route('crm.mou.index'));

        $mou = MemorandumOfUnderstanding::query()->firstOrFail();
        $oldFilePath = $mou->file_mou;
        Storage::disk('local')->assertExists($oldFilePath);

        $this->get(route('crm.mou.index'))
            ->assertOk()
            ->assertSee('MOU-001/2026')
            ->assertSee('Sistem Informasi')
            ->assertSee('Teknik Informatika');

        $this->get(route('crm.mou.show', $mou->id_mou))
            ->assertOk()
            ->assertSee('Detail MoU')
            ->assertSee('Kerja sama sertifikasi kompetensi.');

        $this->put(route('crm.mou.update', $mou->id_mou), [
            'nomor_mou' => 'MOU-002/2026',
            'tanggal_mulai' => '2026-12-15',
            'tanggal_berakhir' => '2027-12-15',
            'status_mou' => 'Diperpanjang',
            'file_mou' => UploadedFile::fake()->create('mou-baru.pdf', 100, 'application/pdf'),
            'keterangan' => 'Masa kerja sama diperpanjang.',
        ])->assertRedirect(route('crm.mou.index'));

        $mou->refresh();
        $newFilePath = $mou->file_mou;
        $this->assertSame('MOU-002/2026', $mou->nomor_mou);
        $this->assertSame('Diperpanjang', $mou->status_mou);
        Storage::disk('local')->assertMissing($oldFilePath);
        Storage::disk('local')->assertExists($newFilePath);

        $this->get(route('crm.mou.delete.confirm', $mou->id_mou))
            ->assertOk()
            ->assertSee('Hapus Data MoU?')
            ->assertSee('MOU-002/2026');

        $this->delete(route('crm.mou.destroy', $mou->id_mou))
            ->assertRedirect(route('crm.mou.index'));

        $this->assertDatabaseMissing('data_mou', ['id_mou' => $mou->id_mou]);
        Storage::disk('local')->assertMissing($newFilePath);
        $this->assertDatabaseHas('pengajuan_kerja_sama', [
            'id_pengajuan' => $application->id_pengajuan,
        ]);
    }

    public function test_mou_entry_form_is_visible_when_no_approved_application_exists(): void
    {
        $admin = $this->createUser('Admin LSP', 'admin@example.test');

        $this->actingAs($admin)
            ->get(route('crm.mou.create'))
            ->assertOk()
            ->assertSee('Nomor MoU')
            ->assertSee('Tanggal mulai')
            ->assertSee('Dokumen MoU (PDF)')
            ->assertSee('Belum ada pengajuan disetujui')
            ->assertSee('disabled', false);
    }

    private function prepareGoogleLogin(string $email, string $googleId): void
    {
        config([
            'services.google.client_id' => 'test-google-client',
            'services.google.client_secret' => 'test-google-secret',
            'services.google.redirect' => 'http://127.0.0.1:8000/auth/google/callback',
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'test-google-access-token',
                'expires_in' => 3600,
                'scope' => 'openid email profile',
            ]),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => $googleId,
                'email' => $email,
                'email_verified' => true,
                'name' => 'Pengguna Tes',
            ]),
        ]);
    }

    private function requestGoogleCallback(): TestResponse
    {
        $state = 'test-google-state';

        return $this->withSession(['google_oauth_state' => $state])
            ->get(route('google.callback', [
                'state' => $state,
                'code' => 'test-authorization-code',
            ]));
    }

    private function createUser(string $roleName, string $email): User
    {
        $role = Role::query()->firstOrCreate(['nama_role' => $roleName]);

        $user = User::query()->create([
            'id_role' => $role->id_role,
            'nama' => $roleName,
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'status' => 'aktif',
        ]);

        $user->forceFill(['password_set_at' => now()])->save();

        return $user;
    }

    private function createMitra(): Mitra
    {
        return Mitra::query()->create([
            'nama_mitra' => 'Contoh Mitra',
            'bidang_usaha' => 'Teknologi Informasi',
            'alamat' => 'Banjarmasin',
            'website' => null,
            'email' => 'mitra@example.test',
            'no_telepon' => '0511000000',
            'sumber_data' => 'Pengujian',
            'status' => 'Calon',
        ]);
    }

    private function createPic(Mitra $mitra, string $email = 'pic@example.test'): PicMitra
    {
        return PicMitra::query()->create([
            'id_mitra' => $mitra->id_mitra,
            'nama_pic' => 'PIC Contoh',
            'jabatan' => 'Manajer',
            'email' => $email,
            'no_whatsapp' => '081234567890',
            'status' => 'Aktif',
        ]);
    }
}
