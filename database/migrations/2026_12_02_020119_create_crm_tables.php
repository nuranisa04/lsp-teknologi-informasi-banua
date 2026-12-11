<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aktivitas_kontak', function (Blueprint $table) {
            $table->id('id_aktivitas');
            $table->foreignId('id_mitra')->constrained('data_mitra', 'id_mitra')->restrictOnDelete();
            $table->foreignId('id_pic')->constrained('pic_mitra', 'id_pic')->restrictOnDelete();
            $table->foreignId('id_user')->constrained('users', 'id_user')->restrictOnDelete();
            $table->date('tanggal_kontak');
            $table->time('waktu_kontak');
            $table->string('media', 100);
            $table->enum('status_kontak', ['Berhasil', 'Tidak Berhasil']);
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->index(['id_mitra', 'tanggal_kontak']);
        });

        Schema::create('riwayat_interaksi', function (Blueprint $table) {
            $table->id('id_interaksi');
            $table->foreignId('id_mitra')->constrained('data_mitra', 'id_mitra')->restrictOnDelete();
            $table->foreignId('id_pic')->constrained('pic_mitra', 'id_pic')->restrictOnDelete();
            $table->foreignId('id_user')->constrained('users', 'id_user')->restrictOnDelete();
            $table->foreignId('id_aktivitas')->nullable()->constrained('aktivitas_kontak', 'id_aktivitas')->nullOnDelete();
            $table->enum('jenis_interaksi', ['WhatsApp', 'Telepon', 'Email', 'Meeting']);
            $table->enum('arah_interaksi', ['Keluar', 'Masuk']);
            $table->text('isi_interaksi');
            $table->text('feedback')->nullable();
            $table->enum('hasil_interaksi', ['Tertarik', 'Menunggu', 'Diterima', 'Ditolak', 'Tidak Ada Respons']);
            $table->timestamps();
        });

        Schema::create('follow_up', function (Blueprint $table) {
            $table->id('id_follow_up');
            $table->foreignId('id_mitra')->constrained('data_mitra', 'id_mitra')->restrictOnDelete();
            $table->foreignId('id_pic')->constrained('pic_mitra', 'id_pic')->restrictOnDelete();
            $table->foreignId('id_user')->constrained('users', 'id_user')->restrictOnDelete();
            $table->foreignId('id_interaksi')->nullable()->constrained('riwayat_interaksi', 'id_interaksi')->nullOnDelete();
            $table->dateTime('tanggal_follow_up');
            $table->text('tujuan_follow_up');
            $table->enum('status_follow_up', ['Terjadwal', 'Dilakukan', 'Terlewat', 'Dibatalkan'])->default('Terjadwal');
            $table->text('hasil_follow_up')->nullable();
            $table->timestamps();
            $table->index(['status_follow_up', 'tanggal_follow_up']);
        });

        Schema::create('whatsapp_log', function (Blueprint $table) {
            $table->id('id_whatsapp_log');
            $table->foreignId('id_mitra')->constrained('data_mitra', 'id_mitra')->restrictOnDelete();
            $table->foreignId('id_pic')->constrained('pic_mitra', 'id_pic')->restrictOnDelete();
            $table->foreignId('id_interaksi')->nullable()->constrained('riwayat_interaksi', 'id_interaksi')->nullOnDelete();
            $table->foreignId('id_follow_up')->nullable()->constrained('follow_up', 'id_follow_up')->nullOnDelete();
            $table->string('no_tujuan', 30);
            $table->text('pesan');
            $table->string('file_dokumen')->nullable();
            $table->string('jenis_pesan', 100);
            $table->enum('status_pengiriman', ['Pending', 'Terkirim', 'Gagal'])->default('Pending');
            $table->dateTime('waktu_pengiriman')->nullable();
            $table->timestamps();
            $table->index(['id_mitra', 'created_at']);
        });

        Schema::create('jadwal_meeting', function (Blueprint $table) {
            $table->id('id_meeting');
            $table->foreignId('id_mitra')->constrained('data_mitra', 'id_mitra')->restrictOnDelete();
            $table->foreignId('id_pic')->constrained('pic_mitra', 'id_pic')->restrictOnDelete();
            $table->foreignId('id_user')->constrained('users', 'id_user')->restrictOnDelete();
            $table->date('tanggal_meeting');
            $table->time('waktu_mulai');
            $table->time('waktu_selesai');
            $table->string('lokasi');
            $table->text('agenda');
            $table->text('hasil_meeting')->nullable();
            $table->enum('status_meeting', ['Terjadwal', 'Selesai', 'Dibatalkan'])->default('Terjadwal');
            $table->timestamps();
            $table->index(['tanggal_meeting', 'status_meeting']);
        });

        Schema::create('google_calendar', function (Blueprint $table) {
            $table->id('id_sinkronisasi');
            $table->foreignId('id_meeting')->constrained('jadwal_meeting', 'id_meeting')->cascadeOnDelete();
            $table->string('google_event_id')->nullable();
            $table->string('calendar_id')->default('primary');
            $table->enum('status_sinkronisasi', ['Berhasil', 'Gagal', 'Belum Sinkron'])->default('Belum Sinkron');
            $table->dateTime('waktu_sinkronisasi')->nullable();
            $table->text('link_event')->nullable();
            $table->timestamps();
            $table->index(['id_meeting', 'status_sinkronisasi']);
        });

        Schema::create('status_calon_mitra', function (Blueprint $table) {
            $table->id('id_status');
            $table->foreignId('id_mitra')->constrained('data_mitra', 'id_mitra')->restrictOnDelete();
            $table->enum('status', ['Belum Dihubungi', 'Sudah Dihubungi', 'Merespons', 'Follow-up', 'Meeting', 'Diterima', 'Ditolak']);
            $table->text('catatan')->nullable();
            $table->dateTime('tanggal_status');
            $table->foreignId('id_user')->constrained('users', 'id_user')->restrictOnDelete();
            $table->timestamps();
            $table->index(['id_mitra', 'tanggal_status']);
        });

        Schema::create('pengajuan_kerja_sama', function (Blueprint $table) {
            $table->id('id_pengajuan');
            $table->foreignId('id_mitra')->constrained('data_mitra', 'id_mitra')->restrictOnDelete();
            $table->dateTime('tanggal_pengajuan');
            $table->text('tujuan_kerja_sama');
            $table->enum('status_pengajuan', ['Menunggu', 'Disetujui', 'Ditolak'])->default('Menunggu');
            $table->foreignId('id_user')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->dateTime('tanggal_keputusan')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->index(['status_pengajuan', 'tanggal_pengajuan']);
        });

        Schema::create('data_mou', function (Blueprint $table) {
            $table->id('id_mou');
            $table->foreignId('id_mitra')->constrained('data_mitra', 'id_mitra')->restrictOnDelete();
            $table->foreignId('id_pengajuan')->constrained('pengajuan_kerja_sama', 'id_pengajuan')->restrictOnDelete();
            $table->string('nomor_mou')->unique();
            $table->date('tanggal_mulai');
            $table->date('tanggal_berakhir');
            $table->enum('status_mou', ['Aktif', 'Berakhir', 'Diperpanjang'])->default('Aktif');
            $table->string('file_mou');
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->unique('id_pengajuan');
            $table->index(['id_mitra', 'status_mou']);
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id('id_notifikasi');
            $table->foreignId('id_user')->constrained('users', 'id_user')->cascadeOnDelete();
            $table->string('judul');
            $table->text('pesan');
            $table->string('jenis_notifikasi');
            $table->boolean('status_baca')->default(false);
            $table->dateTime('tanggal_notifikasi');
            $table->timestamps();
            $table->index(['id_user', 'status_baca', 'tanggal_notifikasi']);
        });

        Schema::create('akun_google', function (Blueprint $table) {
            $table->id('id_akun_google');
            $table->foreignId('id_user')->unique()->constrained('users', 'id_user')->cascadeOnDelete();
            $table->string('google_id')->unique();
            $table->string('email_google');
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->dateTime('token_expires_at')->nullable();
            $table->text('scope')->nullable();
            $table->enum('status_koneksi', ['Terhubung', 'Terputus'])->default('Terhubung');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'akun_google',
            'notifikasi',
            'data_mou',
            'pengajuan_kerja_sama',
            'status_calon_mitra',
            'google_calendar',
            'jadwal_meeting',
            'whatsapp_log',
            'follow_up',
            'riwayat_interaksi',
            'aktivitas_kontak',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
