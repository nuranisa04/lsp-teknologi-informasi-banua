<?php

namespace App\Http\Controllers;

use App\Models\ContactActivity;
use App\Models\CrmNotification;
use App\Models\FollowUp;
use App\Models\GoogleAccount;
use App\Models\GoogleCalendarAccount;
use App\Models\GoogleCalendarSync;
use App\Models\InteractionHistory;
use App\Models\Meeting;
use App\Models\MemorandumOfUnderstanding;
use App\Models\Mitra;
use App\Models\PartnershipApplication;
use App\Models\PartnershipProspectStatus;
use App\Models\PicMitra;
use App\Models\User;
use App\Models\WhatsappLog;
use App\Services\GoogleCalendarService;
use App\Services\WhatsappGateway;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CrmController extends Controller
{
    private const PROSPECT_STATUSES = [
        'Belum Dihubungi', 'Sudah Dihubungi', 'Merespons', 'Follow-up',
        'Meeting', 'Diterima', 'Ditolak',
    ];

    private const INTERACTION_RESULTS = ['Menunggu', 'Diterima', 'Ditolak', 'Tidak Ada Respons'];

    public function dashboard(): View
    {
        $this->staffOnly();

        $latestStatuses = DB::table('status_kerja_sama_calon_mitra')
            ->select('id_mitra', DB::raw('MAX(id_status) as id_status'))
            ->groupBy('id_mitra');

        $statusCounts = DB::table('data_mitra')
            ->leftJoinSub($latestStatuses, 'latest_statuses', 'latest_statuses.id_mitra', '=', 'data_mitra.id_mitra')
            ->leftJoin('status_kerja_sama_calon_mitra as current_status', 'current_status.id_status', '=', 'latest_statuses.id_status')
            ->selectRaw("COALESCE(current_status.status, 'Belum Dihubungi') as crm_status_label, COUNT(*) as total")
            ->groupBy('crm_status_label')
            ->pluck('total', 'crm_status_label');

        $mitraStatuses = DB::table('data_mitra')
            ->leftJoinSub($latestStatuses, 'latest_statuses', 'latest_statuses.id_mitra', '=', 'data_mitra.id_mitra')
            ->leftJoin('status_kerja_sama_calon_mitra as current_status', 'current_status.id_status', '=', 'latest_statuses.id_status')
            ->leftJoin('jurusan_mitra', 'jurusan_mitra.id_jurusan_mitra', '=', 'current_status.id_jurusan_mitra')
            ->select(
                'data_mitra.id_mitra',
                'data_mitra.nama_mitra',
                'jurusan_mitra.nama_jurusan',
                'current_status.catatan',
                'current_status.tanggal_status'
            )
            ->selectRaw("COALESCE(current_status.status, 'Belum Dihubungi') as status")
            ->orderByRaw("CASE COALESCE(current_status.status, 'Belum Dihubungi')
                WHEN 'Belum Dihubungi' THEN 1
                WHEN 'Sudah Dihubungi' THEN 2
                WHEN 'Merespons' THEN 3
                WHEN 'Follow-up' THEN 4
                WHEN 'Meeting' THEN 5
                WHEN 'Diterima' THEN 6
                WHEN 'Ditolak' THEN 7
                ELSE 8
            END")
            ->orderBy('data_mitra.nama_mitra')
            ->paginate(15);

        $unreadNotifications = CrmNotification::query()
            ->where('id_user', auth()->id())
            ->where('status_baca', false)
            ->count();
        $mitras = Mitra::query()->with('jurusans')->orderBy('nama_mitra')->get();

        return view('crm.status-kerja-sama-calon-mitra', compact('statusCounts', 'unreadNotifications', 'mitras', 'mitraStatuses'));
    }

    public function partnerPortal(): View
    {
        $pic = $this->authenticatedPartnerPic();
        $pic->load(['jurusans', 'mitra']);
        $applications = PartnershipApplication::query()
            ->with('jurusan')
            ->where('id_mitra', $pic->id_mitra)
            ->latest('id_pengajuan')
            ->get();

        return view('crm.partner', compact('pic', 'applications'));
    }

    public function partnerDashboard(): View
    {
        $pic = $this->authenticatedPartnerPic();
        $pic->load(['jurusans', 'mitra.jurusans']);

        $mitra = $pic->mitra;
        abort_if($mitra === null, 404, 'Data mitra untuk PIC ini tidak ditemukan.');

        $currentStatus = PartnershipProspectStatus::query()
            ->where('id_mitra', $mitra->id_mitra)
            ->latest('id_status')
            ->value('status') ?? 'Belum Dihubungi';

        $applications = PartnershipApplication::query()
            ->with('jurusan')
            ->where('id_mitra', $mitra->id_mitra)
            ->latest('id_pengajuan')
            ->limit(5)
            ->get();

        $applicationCount = PartnershipApplication::query()
            ->where('id_mitra', $mitra->id_mitra)
            ->count();

        return view('crm.partner-dashboard', compact(
            'pic',
            'mitra',
            'currentStatus',
            'applications',
            'applicationCount',
        ));
    }

    public function interactions(): View
    {
        $this->adminOnly();
        $interactions = DB::table('riwayat_interaksi')
            ->join('data_mitra', 'data_mitra.id_mitra', '=', 'riwayat_interaksi.id_mitra')
            ->join('pic_mitra', 'pic_mitra.id_pic', '=', 'riwayat_interaksi.id_pic')
            ->join('users', 'users.id_user', '=', 'riwayat_interaksi.id_user')
            ->leftJoin('jurusan_mitra', 'jurusan_mitra.id_jurusan_mitra', '=', 'riwayat_interaksi.id_jurusan_mitra')
            ->leftJoin('aktivitas_kontak', 'aktivitas_kontak.id_aktivitas', '=', 'riwayat_interaksi.id_aktivitas')
            ->select(
                'riwayat_interaksi.*',
                'data_mitra.nama_mitra',
                'jurusan_mitra.nama_jurusan',
                'pic_mitra.nama_pic',
                'users.nama as nama_admin',
                'aktivitas_kontak.tanggal_kontak',
                'aktivitas_kontak.waktu_kontak'
            )
            ->orderByDesc('aktivitas_kontak.tanggal_kontak')
            ->orderByDesc('aktivitas_kontak.waktu_kontak')
            ->paginate(15);

        return view('riwayat-interaksi.data_riwayat_interaksi', compact('interactions'));
    }

    public function createInteraction(): View
    {
        $this->adminOnly();
        $mitras = Mitra::query()->with(['pics', 'jurusans'])->orderBy('nama_mitra')->get();

        return view('riwayat-interaksi.tambah_riwayat_interaksi', compact('mitras'));
    }

    public function storeInteraction(Request $request): RedirectResponse
    {
        $this->adminOnly();
        $data = $this->validateInteractionData($request);
        $this->ensurePicBelongsToMitra((int) $data['id_mitra'], (int) $data['id_pic']);
        $this->ensureJurusanBelongsToMitra($data['id_jurusan_mitra'] ?? null, (int) $data['id_mitra']);

        DB::transaction(function () use ($data): void {
            $activity = ContactActivity::query()->create([
                'id_mitra' => $data['id_mitra'],
                'id_pic' => $data['id_pic'],
                'id_user' => auth()->id(),
                'tanggal_kontak' => $data['tanggal_kontak'],
                'waktu_kontak' => $data['waktu_kontak'],
                'media' => $data['media'],
                'status_kontak' => $data['status_kontak'],
                'catatan' => $data['catatan'] ?? null,
            ]);

            InteractionHistory::query()->create([
                'id_mitra' => $data['id_mitra'],
                'id_jurusan_mitra' => $data['id_jurusan_mitra'] ?? null,
                'id_pic' => $data['id_pic'],
                'id_user' => auth()->id(),
                'id_aktivitas' => $activity->id_aktivitas,
                'jenis_interaksi' => $data['jenis_interaksi'],
                'arah_interaksi' => $data['arah_interaksi'],
                'isi_interaksi' => $data['isi_interaksi'],
                'feedback' => $data['feedback'] ?? null,
                'hasil_interaksi' => $data['hasil_interaksi'],
            ]);

            $this->recordPartnershipProspectStatus((int) $data['id_mitra'], match ($data['hasil_interaksi']) {
                'Diterima' => 'Diterima', 'Ditolak' => 'Ditolak', default => 'Merespons'
            }, $data['feedback'] ?? null, $data['id_jurusan_mitra'] ?? null);
        });

        return redirect()->route('crm.interactions')->with('success', 'Aktivitas dan feedback berhasil dicatat.');
    }

    public function editInteraction(InteractionHistory $interaction): View
    {
        $this->adminOnly();
        $mitras = Mitra::query()->with(['pics', 'jurusans'])->orderBy('nama_mitra')->get();
        $interaction->load(['activity', 'mitra', 'jurusan', 'pic']);
        $hasLinkedRecords = $interaction->followUps()->exists()
            || WhatsappLog::query()->where('id_interaksi', $interaction->id_interaksi)->exists();

        return view(
            'riwayat-interaksi.edit_riwayat_interaksi',
            compact('interaction', 'mitras', 'hasLinkedRecords')
        );
    }

    public function updateInteraction(Request $request, InteractionHistory $interaction): RedirectResponse
    {
        $this->adminOnly();
        $data = $this->validateInteractionData($request);
        $this->ensurePicBelongsToMitra((int) $data['id_mitra'], (int) $data['id_pic']);
        $this->ensureJurusanBelongsToMitra($data['id_jurusan_mitra'] ?? null, (int) $data['id_mitra']);

        DB::transaction(function () use ($data, $interaction): void {
            $lockedInteraction = InteractionHistory::query()
                ->with('activity')
                ->whereKey($interaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $previousMitraId = (int) $lockedInteraction->id_mitra;
            $previousResult = $lockedInteraction->hasil_interaksi;
            $hasLinkedRecords = $lockedInteraction->followUps()->exists()
                || WhatsappLog::query()->where('id_interaksi', $lockedInteraction->id_interaksi)->exists();

            if (
                $hasLinkedRecords &&
                (
                    (int) $data['id_mitra'] !== $previousMitraId ||
                    (int) $data['id_pic'] !== (int) $lockedInteraction->id_pic ||
                (int) ($data['id_jurusan_mitra'] ?? 0) !== (int) ($lockedInteraction->id_jurusan_mitra ?? 0)
                )
            ) {
                throw ValidationException::withMessages([
                    'id_mitra' => 'Mitra dan PIC tidak dapat diubah karena interaksi ini terhubung ke follow-up atau pesan WhatsApp.',
                ]);
            }

            $activityData = [
                'id_mitra' => $data['id_mitra'],
                'id_pic' => $data['id_pic'],
                'tanggal_kontak' => $data['tanggal_kontak'],
                'waktu_kontak' => $data['waktu_kontak'],
                'media' => $data['media'],
                'status_kontak' => $data['status_kontak'],
                'catatan' => $data['catatan'] ?? null,
            ];
            if ($lockedInteraction->activity instanceof ContactActivity) {
                $lockedInteraction->activity->update($activityData);
            } else {
                $activity = ContactActivity::query()->create([
                    ...$activityData,
                    'id_user' => $lockedInteraction->id_user,
                ]);
                $lockedInteraction->id_aktivitas = $activity->id_aktivitas;
            }

            $lockedInteraction->update([
                'id_mitra' => $data['id_mitra'],
                'id_jurusan_mitra' => $data['id_jurusan_mitra'] ?? null,
                'id_pic' => $data['id_pic'],
                'id_aktivitas' => $lockedInteraction->id_aktivitas,
                'jenis_interaksi' => $data['jenis_interaksi'],
                'arah_interaksi' => $data['arah_interaksi'],
                'isi_interaksi' => $data['isi_interaksi'],
                'feedback' => $data['feedback'] ?? null,
                'hasil_interaksi' => $data['hasil_interaksi'],
            ]);

            if (
                $previousMitraId !== (int) $data['id_mitra'] ||
                $previousResult !== $data['hasil_interaksi']
            ) {
                $this->recordStatusForResult(
                    (int) $data['id_mitra'],
                    $data['hasil_interaksi'],
                    $data['feedback'] ?? null
                );
            }
        });

        return redirect()->route('crm.interactions')->with('success', 'Riwayat interaksi berhasil diperbarui.');
    }

    public function confirmDeleteInteraction(InteractionHistory $interaction): View
    {
        $this->adminOnly();
        $interaction->load(['activity', 'mitra', 'jurusan', 'pic']);
        $linkedFollowUpCount = $interaction->followUps()->count();
        $linkedWhatsappCount = WhatsappLog::query()->where('id_interaksi', $interaction->id_interaksi)->count();

        return view(
            'riwayat-interaksi.hapus_riwayat_interaksi',
            compact('interaction', 'linkedFollowUpCount', 'linkedWhatsappCount')
        );
    }

    public function destroyInteraction(InteractionHistory $interaction): RedirectResponse
    {
        $this->adminOnly();
        DB::transaction(function () use ($interaction): void {
            $lockedInteraction = InteractionHistory::query()
                ->whereKey($interaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $activityId = $lockedInteraction->id_aktivitas;
            $lockedInteraction->delete();

            if (
                $activityId !== null &&
                ! InteractionHistory::query()->where('id_aktivitas', $activityId)->exists()
            ) {
                ContactActivity::query()->whereKey($activityId)->delete();
            }
        });

        return redirect()->route('crm.interactions')->with('success', 'Riwayat interaksi berhasil dihapus.');
    }

    public function followUps(): View
    {
        $this->adminOnly();
        $followUps = DB::table('follow_up')
            ->join('data_mitra', 'data_mitra.id_mitra', '=', 'follow_up.id_mitra')
            ->join('pic_mitra', 'pic_mitra.id_pic', '=', 'follow_up.id_pic')
            ->join('users', 'users.id_user', '=', 'follow_up.id_user')
            ->leftJoin('jurusan_mitra', 'jurusan_mitra.id_jurusan_mitra', '=', 'follow_up.id_jurusan_mitra')
            ->select('follow_up.*', 'data_mitra.nama_mitra', 'jurusan_mitra.nama_jurusan', 'pic_mitra.nama_pic', 'users.nama as nama_admin')
            ->orderBy('follow_up.tanggal_follow_up')
            ->paginate(15);

        return view('follow-up.data_follow_up', compact('followUps'));
    }

    public function createFollowUp(): View
    {
        $this->adminOnly();
        $mitras = Mitra::query()->with(['pics', 'jurusans'])->orderBy('nama_mitra')->get();

        return view('follow-up.tambah_follow_up', compact('mitras'));
    }

    public function storeFollowUp(Request $request): RedirectResponse
    {
        $this->adminOnly();
        $data = $request->validate([
            'id_mitra' => ['required', 'integer', 'exists:data_mitra,id_mitra'],
            'id_jurusan_mitra' => ['nullable', 'integer', 'exists:jurusan_mitra,id_jurusan_mitra'],
            'id_pic' => ['required', 'integer', 'exists:pic_mitra,id_pic'],
            'id_interaksi' => ['nullable', 'integer', 'exists:riwayat_interaksi,id_interaksi'],
            'tanggal_follow_up' => ['required', 'date', 'after:now'],
            'tujuan_follow_up' => ['required', 'string', 'max:5000'],
        ]);
        $this->ensurePicBelongsToMitra((int) $data['id_mitra'], (int) $data['id_pic']);
        $this->ensureJurusanBelongsToMitra($data['id_jurusan_mitra'] ?? null, (int) $data['id_mitra']);

        if (filled($data['id_interaksi'] ?? null) && ! InteractionHistory::query()
            ->where('id_interaksi', $data['id_interaksi'])
            ->where('id_mitra', $data['id_mitra'])
            ->exists()) {
            throw ValidationException::withMessages(['id_interaksi' => 'Interaksi harus berasal dari mitra yang dipilih.']);
        }

        DB::transaction(function () use ($data): void {
            FollowUp::query()->create([
                ...$data,
                'id_user' => auth()->id(),
                'status_follow_up' => 'Terjadwal',
            ]);
            $this->recordPartnershipProspectStatus((int) $data['id_mitra'], 'Follow-up', $data['tujuan_follow_up'], $data['id_jurusan_mitra'] ?? null);
        });

        return redirect()->route('crm.follow-ups')->with('success', 'Jadwal follow-up berhasil dibuat.');
    }

    public function editFollowUp(FollowUp $followUp): View
    {
        $this->adminOnly();
        $mitras = Mitra::query()->with(['pics', 'jurusans'])->orderBy('nama_mitra')->get();
        $followUp->load(['mitra', 'jurusan', 'pic']);

        return view('follow-up.edit_follow_up', compact('followUp', 'mitras'));
    }

    public function updateFollowUp(Request $request, FollowUp $followUp): RedirectResponse
    {
        $this->adminOnly();

        $rules = [
            'id_mitra' => ['required', 'integer', 'exists:data_mitra,id_mitra'],
            'id_jurusan_mitra' => ['nullable', 'integer', 'exists:jurusan_mitra,id_jurusan_mitra'],
            'id_pic' => ['required', 'integer', 'exists:pic_mitra,id_pic'],
            'tanggal_follow_up' => ['required', 'date'],
            'tujuan_follow_up' => ['required', 'string', 'max:5000'],
        ];
        if (in_array($followUp->status_follow_up, ['Terjadwal', 'Terlewat'], true)) {
            $rules['tanggal_follow_up'][] = 'after:now';
        }

        $data = $request->validate($rules);
        $this->ensurePicBelongsToMitra((int) $data['id_mitra'], (int) $data['id_pic']);
        $this->ensureJurusanBelongsToMitra($data['id_jurusan_mitra'] ?? null, (int) $data['id_mitra']);

        if (
            $followUp->id_interaksi !== null &&
            (
                (int) $data['id_mitra'] !== (int) $followUp->id_mitra ||
                (int) $data['id_pic'] !== (int) $followUp->id_pic ||
                (int) ($data['id_jurusan_mitra'] ?? 0) !== (int) ($followUp->id_jurusan_mitra ?? 0)
            )
        ) {
            throw ValidationException::withMessages([
                'id_mitra' => 'Mitra dan PIC tidak dapat diubah karena follow-up ini sudah tercatat sebagai interaksi.',
            ]);
        }

        DB::transaction(function () use ($data, $followUp): void {
            $lockedFollowUp = FollowUp::query()
                ->whereKey($followUp->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $previousMitraId = (int) $lockedFollowUp->id_mitra;
            $previousJurusanId = $lockedFollowUp->id_jurusan_mitra;
            $status = $lockedFollowUp->status_follow_up;

            if ($status === 'Terlewat' && Carbon::parse($data['tanggal_follow_up'])->isFuture()) {
                $status = 'Terjadwal';
            }

            $lockedFollowUp->update([
                'id_mitra' => $data['id_mitra'],
                'id_jurusan_mitra' => $data['id_jurusan_mitra'] ?? null,
                'id_pic' => $data['id_pic'],
                'tanggal_follow_up' => $data['tanggal_follow_up'],
                'tujuan_follow_up' => $data['tujuan_follow_up'],
                'status_follow_up' => $status,
            ]);

            if ($previousMitraId !== (int) $data['id_mitra'] || (int) ($previousJurusanId ?? 0) !== (int) ($data['id_jurusan_mitra'] ?? 0)) {
                $this->recordPartnershipProspectStatus(
                    (int) $data['id_mitra'],
                    'Follow-up',
                    $data['tujuan_follow_up'],
                    $data['id_jurusan_mitra'] ?? null
                );
            }
        });

        return redirect()->route('crm.follow-ups')->with('success', 'Jadwal follow-up berhasil diperbarui.');
    }

    public function confirmDeleteFollowUp(FollowUp $followUp): View
    {
        $this->adminOnly();
        $followUp->load(['mitra', 'jurusan', 'pic']);

        return view('follow-up.hapus_follow_up', compact('followUp'));
    }

    public function destroyFollowUp(FollowUp $followUp): RedirectResponse
    {
        $this->adminOnly();
        DB::transaction(function () use ($followUp): void {
            $lockedFollowUp = FollowUp::query()
                ->whereKey($followUp->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $lockedFollowUp->delete();
        });

        return redirect()->route('crm.follow-ups')->with('success', 'Jadwal follow-up berhasil dihapus.');
    }

    public function completeFollowUp(Request $request, FollowUp $followUp): RedirectResponse
    {
        $this->adminOnly();
        $data = $request->validate([
            'media' => ['required', Rule::in(['WhatsApp', 'Telepon', 'Email', 'Meeting'])],
            'hasil_interaksi' => ['required', Rule::in(self::INTERACTION_RESULTS)],
            'hasil_follow_up' => ['required', 'string', 'max:5000'],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ]);
        DB::transaction(function () use ($data, $followUp): void {
            $followUp = FollowUp::query()
                ->whereKey($followUp->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($followUp->status_follow_up, ['Terjadwal', 'Terlewat'], true)) {
                throw ValidationException::withMessages(['follow_up' => 'Follow-up ini sudah diproses atau dibatalkan.']);
            }

            $activity = ContactActivity::query()->create([
                'id_mitra' => $followUp->id_mitra,
                'id_pic' => $followUp->id_pic,
                'id_user' => auth()->id(),
                'tanggal_kontak' => now()->toDateString(),
                'waktu_kontak' => now()->format('H:i:s'),
                'media' => $data['media'] === 'Meeting' ? 'Lainnya' : $data['media'],
                'status_kontak' => $data['hasil_interaksi'] === 'Tidak Ada Respons' ? 'Tidak Berhasil' : 'Berhasil',
                'catatan' => $data['hasil_follow_up'],
            ]);
            $interaction = InteractionHistory::query()->create([
                'id_mitra' => $followUp->id_mitra,
                'id_pic' => $followUp->id_pic,
                'id_user' => auth()->id(),
                'id_aktivitas' => $activity->id_aktivitas,
                'jenis_interaksi' => $data['media'],
                'arah_interaksi' => 'Keluar',
                'isi_interaksi' => $data['hasil_follow_up'],
                'feedback' => $data['feedback'] ?? null,
                'hasil_interaksi' => $data['hasil_interaksi'],
            ]);
            $followUp->update([
                'id_interaksi' => $interaction->id_interaksi,
                'status_follow_up' => 'Dilakukan',
                'hasil_follow_up' => $data['hasil_follow_up'],
            ]);
            $this->recordStatusForResult($followUp->id_mitra, $data['hasil_interaksi'], $data['feedback'] ?? null);
        });

        return redirect()->route('crm.follow-ups')->with('success', 'Hasil follow-up berhasil dicatat.');
    }

    public function cancelFollowUp(FollowUp $followUp): RedirectResponse
    {
        $this->adminOnly();
        DB::transaction(function () use ($followUp): void {
            $followUp = FollowUp::query()
                ->whereKey($followUp->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($followUp->status_follow_up, ['Terjadwal', 'Terlewat'], true)) {
                throw ValidationException::withMessages(['follow_up' => 'Follow-up ini sudah diproses atau dibatalkan.']);
            }

            $followUp->update(['status_follow_up' => 'Dibatalkan']);
        });

        return redirect()->route('crm.follow-ups')->with('success', 'Follow-up berhasil dibatalkan.');
    }

    public function whatsapp(): View
    {
        $this->adminOnly();
        $mitras = Mitra::query()->with(['pics', 'jurusans'])->orderBy('nama_mitra')->get();
        $messages = WhatsappLog::query()->with('mitra', 'pic')->latest('id_whatsapp_log')->paginate(15);

        return view('whatsapp.whatsapp', compact('mitras', 'messages'));
    }

    public function sendWhatsapp(Request $request, WhatsappGateway $gateway): RedirectResponse
    {
        $this->adminOnly();
        $data = $request->validate([
            'id_mitra' => ['required', 'integer', 'exists:data_mitra,id_mitra'],
            'id_jurusan_mitra' => ['nullable', 'integer', 'exists:jurusan_mitra,id_jurusan_mitra'],
            'id_pic' => ['required', 'integer', 'exists:pic_mitra,id_pic'],
            'id_follow_up' => ['nullable', 'integer', 'exists:follow_up,id_follow_up'],
            'pesan' => ['required', 'string', 'max:4000'],
            'jenis_pesan' => ['required', Rule::in(['Penawaran', 'Follow-up', 'Informasi', 'Lainnya'])],
            'jenis_pesan_lainnya' => ['required_if:jenis_pesan,Lainnya', 'nullable', 'string', 'max:100'],
            'file_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:102400'],
        ]);
        if ($data['jenis_pesan'] === 'Lainnya') {
            $data['jenis_pesan'] = $data['jenis_pesan_lainnya'];
        }
        $this->ensurePicBelongsToMitra((int) $data['id_mitra'], (int) $data['id_pic']);
        $this->ensureJurusanBelongsToMitra($data['id_jurusan_mitra'] ?? null, (int) $data['id_mitra']);
        $pic = PicMitra::query()->findOrFail($data['id_pic']);

        if (blank($pic->no_whatsapp)) {
            throw ValidationException::withMessages(['id_pic' => 'PIC yang dipilih belum memiliki nomor WhatsApp.']);
        }
        $recipient = $this->normalizeWhatsAppNumber($pic->no_whatsapp);
        if (filled($data['id_follow_up'] ?? null) && ! FollowUp::query()
            ->where('id_follow_up', $data['id_follow_up'])
            ->where('id_mitra', $data['id_mitra'])
            ->where('id_pic', $data['id_pic'])
            ->exists()) {
            throw ValidationException::withMessages(['id_follow_up' => 'Follow-up tidak sesuai dengan mitra dan PIC yang dipilih.']);
        }

        $file = $request->file('file_pdf');
        $filePath = $file?->store('crm/whatsapp', 'local');
        $fileName = $file === null ? null : Str::limit(basename($file->getClientOriginalName()), 180, '');

        $log = DB::transaction(function () use ($data, $pic, $filePath): WhatsappLog {
            $activity = ContactActivity::query()->create([
                'id_mitra' => $data['id_mitra'],
                'id_pic' => $data['id_pic'],
                'id_user' => auth()->id(),
                'tanggal_kontak' => now()->toDateString(),
                'waktu_kontak' => now()->format('H:i:s'),
                'media' => 'WhatsApp',
                'status_kontak' => 'Tidak Berhasil',
                'catatan' => 'Pesan disiapkan untuk dikirim melalui WhatsApp Gateway.',
            ]);
            $interaction = InteractionHistory::query()->create([
                'id_mitra' => $data['id_mitra'],
                'id_jurusan_mitra' => $data['id_jurusan_mitra'] ?? null,
                'id_pic' => $data['id_pic'],
                'id_user' => auth()->id(),
                'id_aktivitas' => $activity->id_aktivitas,
                'jenis_interaksi' => 'WhatsApp',
                'arah_interaksi' => 'Keluar',
                'isi_interaksi' => $data['pesan'],
                'hasil_interaksi' => 'Tidak Ada Respons',
            ]);

            return WhatsappLog::query()->create([
                'id_mitra' => $data['id_mitra'],
                'id_pic' => $data['id_pic'],
                'id_interaksi' => $interaction->id_interaksi,
                'id_follow_up' => $data['id_follow_up'] ?? null,
                'no_tujuan' => $pic->no_whatsapp,
                'pesan' => $data['pesan'],
                'file_dokumen' => $filePath,
                'jenis_pesan' => $data['jenis_pesan'],
                'status_pengiriman' => 'Pending',
            ]);
        });

        try {
            $gateway->send($recipient, $log->pesan, $filePath, $fileName);
            $log->update(['status_pengiriman' => 'Terkirim', 'waktu_pengiriman' => now()]);
            ContactActivity::query()->where('id_aktivitas', $log->interaction?->id_aktivitas)->update(['status_kontak' => 'Berhasil']);
            $this->recordPartnershipProspectStatus((int) $data['id_mitra'], 'Sudah Dihubungi', 'Pesan manual berhasil dikirim melalui WhatsApp Gateway.', $data['id_jurusan_mitra'] ?? null);
        } catch (RequestException|ConnectionException|RuntimeException $exception) {
            report($exception);
            $log->update(['status_pengiriman' => 'Gagal']);

            return redirect()->route('crm.whatsapp')->withErrors([
                'whatsapp' => $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'WhatsApp Gateway menolak atau tidak dapat menerima pesan. Periksa koneksi dan konfigurasi.',
            ]);
        }

        return redirect()->route('crm.whatsapp')->with('success', 'Pesan WhatsApp diterima oleh Gateway dan dicatat.');
    }

    public function downloadWhatsappAttachment(int $logId): StreamedResponse
    {
        $this->adminOnly();
        $log = WhatsappLog::query()->findOrFail($logId);
        abort_if(blank($log->file_dokumen), 404);
        abort_unless(Storage::disk('local')->exists($log->file_dokumen), 404);

        return Storage::disk('local')->download($log->file_dokumen);
    }

    public function confirmDeleteWhatsapp(int $logId): View
    {
        $this->adminOnly();
        $message = WhatsappLog::query()
            ->with(['mitra', 'pic'])
            ->findOrFail($logId);

        return view('whatsapp.hapus_whatsapp', compact('message'));
    }

    public function destroyWhatsapp(int $logId): RedirectResponse
    {
        $this->adminOnly();
        $message = WhatsappLog::query()->findOrFail($logId);
        $filePath = $message->file_dokumen;
        $message->delete();

        if (filled($filePath) && Storage::disk('local')->exists($filePath) && ! Storage::disk('local')->delete($filePath)) {
            throw new RuntimeException('Log WhatsApp dihapus, tetapi lampiran PDF gagal dihapus dari penyimpanan.');
        }

        return redirect()->route('crm.whatsapp')->with('success', 'Riwayat WhatsApp berhasil dihapus.');
    }

    public function meetings(): View
    {
        $this->adminOnly();
        $meetings = Meeting::query()
            ->with(['mitra', 'jurusan', 'pic', 'synchronizations'])
            ->latest('tanggal_meeting')
            ->paginate(15);
        $calendarAccount = GoogleCalendarAccount::query()
            ->where('id_user', auth()->id())
            ->where('status_koneksi', 'Terhubung')
            ->first();

        return view('jadwal-meeting.jadwal_meeting', compact('meetings', 'calendarAccount'));
    }

    public function createMeeting(): View
    {
        $this->adminOnly();
        $mitras = Mitra::query()->with(['pics', 'jurusans'])->orderBy('nama_mitra')->get();

        return view('jadwal-meeting.tambah_jadwal_meeting', compact('mitras'));
    }

    public function storeMeeting(Request $request): RedirectResponse
    {
        $this->adminOnly();
        $data = $this->validateMeetingData($request);

        DB::transaction(function () use ($data): void {
            $meeting = Meeting::query()->create([
                ...$data,
                'id_user' => auth()->id(),
                'status_meeting' => 'Terjadwal',
            ]);
            GoogleCalendarSync::query()->create([
                'id_meeting' => $meeting->id_meeting,
                'calendar_id' => 'primary',
                'status_sinkronisasi' => 'Belum Sinkron',
            ]);
            $this->recordPartnershipProspectStatus((int) $data['id_mitra'], 'Meeting', 'Jadwal meeting dibuat.', $data['id_jurusan_mitra'] ?? null);
        });

        return redirect()->route('crm.meetings')->with('success', 'Jadwal meeting berhasil disimpan.');
    }

    public function editMeeting(Meeting $meeting): View
    {
        $this->adminOnly();
        $mitras = Mitra::query()->with(['pics', 'jurusans'])->orderBy('nama_mitra')->get();

        return view('jadwal-meeting.edit_jadwal_meeting', compact('meeting', 'mitras'));
    }

    public function updateMeeting(
        Request $request,
        Meeting $meeting,
        GoogleCalendarService $calendar
    ): RedirectResponse {
        $this->adminOnly();
        $data = $this->validateMeetingData($request, true);
        $latestSync = GoogleCalendarSync::query()
            ->where('id_meeting', $meeting->id_meeting)
            ->latest('id_sinkronisasi')
            ->first();

        if (
            filled($latestSync?->google_event_id) &&
            $latestSync?->id_akun_google_calendar !== null &&
            (int) $latestSync->id_akun_google_calendar !== (int) $this->connectedCalendarAccount()?->id_akun_google_calendar
        ) {
            return redirect()->route('crm.meetings')->withErrors([
                'calendar' => 'Event ini terhubung ke akun Google Calendar Admin lain. Perubahan harus dilakukan oleh pemilik koneksi tersebut.',
            ]);
        }

        $meeting->update($data);

        if (blank($latestSync?->google_event_id)) {
            return redirect()->route('crm.meetings')->with('success', 'Jadwal meeting berhasil diperbarui.');
        }

        $account = $this->connectedCalendarAccount();
        if ($account === null) {
            $latestSync->update(['status_sinkronisasi' => 'Gagal']);

            return redirect()->route('crm.meetings')->withErrors([
                'calendar' => 'Jadwal website diperbarui, tetapi akun Google Calendar belum terhubung. Hubungkan akun lalu sinkronkan kembali.',
            ]);
        }

        try {
            $event = $calendar->sync($meeting, $account, $latestSync);
            $latestSync->update([
                ...$event,
                'id_akun_google_calendar' => $account->id_akun_google_calendar,
                'status_sinkronisasi' => 'Berhasil',
                'waktu_sinkronisasi' => now(),
            ]);

            return redirect()->route('crm.meetings')->with('success', 'Jadwal dan event Google Calendar berhasil diperbarui.');
        } catch (RequestException|ConnectionException|RuntimeException $exception) {
            $latestSync->update([
                'status_sinkronisasi' => 'Gagal',
                'waktu_sinkronisasi' => now(),
            ]);

            return redirect()->route('crm.meetings')->withErrors([
                'calendar' => $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'Jadwal website diperbarui, tetapi event Google Calendar gagal diperbarui.',
            ]);
        }
    }

    public function deleteMeeting(Meeting $meeting, GoogleCalendarService $calendar): RedirectResponse
    {
        $this->adminOnly();
        $latestSync = GoogleCalendarSync::query()
            ->where('id_meeting', $meeting->id_meeting)
            ->latest('id_sinkronisasi')
            ->first();

        if (filled($latestSync?->google_event_id)) {
            $account = $this->connectedCalendarAccount();
            if ($account === null) {
                return redirect()->route('crm.meetings')->withErrors([
                    'calendar' => 'Jadwal belum dihapus. Hubungkan akun Google Calendar untuk menghapus event terkait terlebih dahulu.',
                ]);
            }

            if (
                $latestSync?->id_akun_google_calendar !== null &&
                (int) $latestSync->id_akun_google_calendar !== (int) $account->id_akun_google_calendar
            ) {
                return redirect()->route('crm.meetings')->withErrors([
                    'calendar' => 'Event ini terhubung ke akun Google Calendar Admin lain. Jadwal tidak dihapus.',
                ]);
            }

            try {
                $calendar->deleteEvent($account, $latestSync);
            } catch (RequestException|ConnectionException|RuntimeException) {
                return redirect()->route('crm.meetings')->withErrors([
                    'calendar' => 'Jadwal belum dihapus karena event Google Calendar gagal dihapus.',
                ]);
            }
        }

        $meeting->delete();

        return redirect()->route('crm.meetings')->with('success', 'Jadwal meeting dan event terkait berhasil dihapus.');
    }

    public function confirmDeleteMeeting(Meeting $meeting): View
    {
        $this->adminOnly();
        $meeting->load(['mitra', 'pic', 'synchronizations']);
        $latestSync = $meeting->synchronizations->sortByDesc('id_sinkronisasi')->first();

        return view('jadwal-meeting.hapus_jadwal_meeting', compact('meeting', 'latestSync'));
    }

    public function syncMeeting(Meeting $meeting, GoogleCalendarService $calendar): RedirectResponse
    {
        $this->adminOnly();
        $account = $this->connectedCalendarAccount();

        if ($account === null) {
            return redirect()->route('crm.meetings')->withErrors([
                'calendar' => 'Hubungkan akun Google Calendar terlebih dahulu.',
            ]);
        }

        $latestSync = GoogleCalendarSync::query()->where('id_meeting', $meeting->id_meeting)->latest('id_sinkronisasi')->first();

        if (
            filled($latestSync?->google_event_id) &&
            $latestSync?->id_akun_google_calendar !== null &&
            (int) $latestSync->id_akun_google_calendar !== (int) $account->id_akun_google_calendar
        ) {
            return redirect()->route('crm.meetings')->withErrors([
                'calendar' => 'Event ini terhubung ke akun Google Calendar Admin lain.',
            ]);
        }

        try {
            $event = $calendar->sync($meeting, $account, $latestSync);
            $syncData = [
                ...$event,
                'id_akun_google_calendar' => $account->id_akun_google_calendar,
                'status_sinkronisasi' => 'Berhasil',
                'waktu_sinkronisasi' => now(),
            ];
            if ($latestSync === null) {
                GoogleCalendarSync::query()->create([
                    'id_meeting' => $meeting->id_meeting,
                    ...$syncData,
                ]);
            } else {
                $latestSync->update($syncData);
            }

            return redirect()->route('crm.meetings')->with('success', 'Jadwal berhasil disinkronkan dengan Google Calendar.');
        } catch (RequestException|ConnectionException|RuntimeException $exception) {
            $syncData = [
                'calendar_id' => $latestSync?->calendar_id ?? 'primary',
                'google_event_id' => $latestSync?->google_event_id,
                'id_akun_google_calendar' => $latestSync?->id_akun_google_calendar,
                'status_sinkronisasi' => 'Gagal',
                'waktu_sinkronisasi' => now(),
            ];
            if ($latestSync === null) {
                GoogleCalendarSync::query()->create([
                    'id_meeting' => $meeting->id_meeting,
                    ...$syncData,
                ]);
            } else {
                $latestSync->update($syncData);
            }

            return redirect()->route('crm.meetings')->withErrors([
                'calendar' => $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'Google Calendar gagal menyimpan jadwal. Periksa koneksi dan izin akun.',
            ]);
        }
    }

    public function recordMeetingResult(Request $request, Meeting $meeting): RedirectResponse
    {
        $this->adminOnly();
        $data = $request->validate([
            'hasil_meeting' => ['required', 'string', 'max:5000'],
            'hasil_interaksi' => ['required', Rule::in(self::INTERACTION_RESULTS)],
            'status_meeting' => ['required', Rule::in(['Selesai', 'Dibatalkan'])],
        ]);

        DB::transaction(function () use ($data, $meeting): void {
            $meeting->update(['hasil_meeting' => $data['hasil_meeting'], 'status_meeting' => $data['status_meeting']]);
            $activity = ContactActivity::query()->create([
                'id_mitra' => $meeting->id_mitra,
                'id_pic' => $meeting->id_pic,
                'id_user' => auth()->id(),
                'tanggal_kontak' => now()->toDateString(),
                'waktu_kontak' => now()->format('H:i:s'),
                'media' => 'Lainnya',
                'status_kontak' => $data['status_meeting'] === 'Selesai' ? 'Berhasil' : 'Tidak Berhasil',
                'catatan' => $data['hasil_meeting'],
            ]);
            InteractionHistory::query()->create([
                'id_mitra' => $meeting->id_mitra,
                'id_pic' => $meeting->id_pic,
                'id_user' => auth()->id(),
                'id_aktivitas' => $activity->id_aktivitas,
                'jenis_interaksi' => 'Meeting',
                'arah_interaksi' => 'Keluar',
                'isi_interaksi' => $data['hasil_meeting'],
                'hasil_interaksi' => $data['hasil_interaksi'],
            ]);
            $this->recordStatusForResult($meeting->id_mitra, $data['hasil_interaksi'], $data['hasil_meeting']);
        });

        return redirect()->route('crm.meetings')->with('success', 'Hasil meeting berhasil dicatat.');
    }

    public function partnerships(): View
    {
        $this->decisionMakerOnly();
        $applications = PartnershipApplication::query()
            ->with(['mitra', 'jurusan'])
            ->latest('id_pengajuan')
            ->paginate(15);

        return view('crm.pengajuan-kerja-sama', compact('applications'));
    }

    public function mous(): View
    {
        $mous = $this->visibleMousQuery()
            ->with(['application.jurusan', 'mitra'])
            ->latest('id_mou')
            ->paginate(15);

        return view('mou.data_mou', compact('mous'));
    }

    public function createMou(): View
    {
        $this->adminOnly();
        $approvedApplications = PartnershipApplication::query()
            ->with(['mitra', 'jurusan'])
            ->where('status_pengajuan', 'Disetujui')
            ->whereDoesntHave('mou')
            ->latest('id_pengajuan')
            ->get();

        return view('mou.tambah_mou', compact('approvedApplications'));
    }

    public function showMou(int $mouId): View
    {
        $mou = $this->visibleMousQuery()
            ->with(['application.jurusan', 'mitra'])
            ->findOrFail($mouId);

        return view('mou.detail_mou', compact('mou'));
    }

    public function editMou(int $mouId): View
    {
        $this->adminOnly();
        $mou = MemorandumOfUnderstanding::query()
            ->with(['application.jurusan', 'mitra'])
            ->findOrFail($mouId);

        return view('mou.edit_mou', compact('mou'));
    }

    public function updateMou(Request $request, int $mouId): RedirectResponse
    {
        $this->adminOnly();
        $mou = MemorandumOfUnderstanding::query()->findOrFail($mouId);
        $data = $request->validate([
            'nomor_mou' => [
                'required',
                'string',
                'max:255',
                Rule::unique('data_mou', 'nomor_mou')->ignore($mou->id_mou, 'id_mou'),
            ],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_berakhir' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'status_mou' => ['required', Rule::in(['Aktif', 'Berakhir', 'Diperpanjang'])],
            'file_mou' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ]);

        $oldFilePath = $mou->file_mou;
        $newFilePath = $request->file('file_mou')?->store('crm/mou', 'local');
        if ($request->hasFile('file_mou') && ! is_string($newFilePath)) {
            throw new RuntimeException('Dokumen MoU gagal disimpan.');
        }

        $mou->update([
            'nomor_mou' => $data['nomor_mou'],
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_berakhir' => $data['tanggal_berakhir'],
            'status_mou' => $data['status_mou'],
            'file_mou' => $newFilePath ?? $oldFilePath,
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        if ($newFilePath !== null && Storage::disk('local')->exists($oldFilePath)) {
            if (! Storage::disk('local')->delete($oldFilePath)) {
                throw new RuntimeException('Dokumen MoU lama gagal dihapus setelah penggantian.');
            }
        }

        return redirect()->route('crm.mou.index')->with('success', 'Data MoU berhasil diperbarui.');
    }

    public function confirmDeleteMou(int $mouId): View
    {
        $this->adminOnly();
        $mou = MemorandumOfUnderstanding::query()
            ->with(['application.jurusan', 'mitra'])
            ->findOrFail($mouId);

        return view('mou.hapus_mou', compact('mou'));
    }

    public function destroyMou(int $mouId): RedirectResponse
    {
        $this->adminOnly();
        $mou = MemorandumOfUnderstanding::query()->findOrFail($mouId);
        $filePath = $mou->file_mou;
        $mou->delete();

        if (Storage::disk('local')->exists($filePath) && ! Storage::disk('local')->delete($filePath)) {
            throw new RuntimeException('Data MoU dihapus, tetapi dokumen PDF gagal dihapus dari penyimpanan.');
        }

        return redirect()->route('crm.mou.index')->with('success', 'Data MoU berhasil dihapus.');
    }

    public function storePartnership(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->role?->nama_role === 'PIC Mitra', 403);

        $pic = $this->authenticatedPartnerPic();
        $data = $request->validate([
            'id_jurusan_mitra' => ['required', 'integer', 'exists:jurusan_mitra,id_jurusan_mitra'],
            'tujuan_kerja_sama' => ['required', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($data, $pic): void {
            $mitra = Mitra::query()
                ->whereKey($pic->id_mitra)
                ->lockForUpdate()
                ->firstOrFail();
            $jurusan = $mitra->jurusans()
                ->whereKey($data['id_jurusan_mitra'])
                ->first();
            $unitLabel = $mitra->academicUnitLabel();

            if ($jurusan === null || ! $pic->jurusans()->whereKey($data['id_jurusan_mitra'])->exists()) {
                throw ValidationException::withMessages([
                    'id_jurusan_mitra' => "{$unitLabel} yang dipilih tidak terhubung dengan PIC Anda.",
                ]);
            }

            $hasCurrentApplication = PartnershipApplication::query()
                ->where('id_jurusan_mitra', $jurusan->id_jurusan_mitra)
                ->where(function ($query): void {
                    $query->where('status_pengajuan', 'Menunggu')
                        ->orWhere(function ($approvedQuery): void {
                            $approvedQuery->where('status_pengajuan', 'Disetujui')
                                ->where(function ($mouQuery): void {
                                    $mouQuery->whereDoesntHave('mou')
                                        ->orWhereHas('mou', function ($activeMouQuery): void {
                                            $activeMouQuery->whereIn('status_mou', ['Aktif', 'Diperpanjang']);
                                        });
                                });
                        });
                })
                ->exists();

            if ($hasCurrentApplication) {
                throw ValidationException::withMessages([
                    'id_jurusan_mitra' => "{$unitLabel} ini sudah memiliki pengajuan yang diproses atau MoU yang masih berlaku.",
                ]);
            }

            $application = PartnershipApplication::query()->create([
                'id_mitra' => $pic->id_mitra,
                'id_jurusan_mitra' => $jurusan->id_jurusan_mitra,
                'tanggal_pengajuan' => now(),
                'tujuan_kerja_sama' => $data['tujuan_kerja_sama'],
                'status_pengajuan' => 'Menunggu',
            ]);

            foreach (['Admin LSP', 'Pimpinan'] as $roleName) {
                $this->notifyRole(
                    $roleName,
                    'Pengajuan kerja sama baru',
                    "Pengajuan #{$application->id_pengajuan} untuk {$jurusan->nama_jurusan} ({$unitLabel}) menunggu keputusan.",
                    'pengajuan_kerja_sama'
                );
            }
        });

        return redirect()->route('crm.partner')->with('success', 'Pengajuan kerja sama berhasil dikirim.');
    }

    public function decidePartnership(Request $request, PartnershipApplication $application): RedirectResponse
    {
        $this->decisionMakerOnly();
        $data = $request->validate([
            'status_pengajuan' => ['required', Rule::in(['Disetujui', 'Ditolak'])],
            'catatan' => ['nullable', 'string', 'max:5000'],
        ]);
        DB::transaction(function () use ($application, $data): void {
            $application = PartnershipApplication::query()
                ->whereKey($application->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($application->status_pengajuan !== 'Menunggu') {
                throw ValidationException::withMessages(['status_pengajuan' => 'Pengajuan ini sudah diputuskan.']);
            }

            $application->update([
                ...$data,
                'id_user' => auth()->id(),
                'tanggal_keputusan' => now(),
            ]);
            if ($application->id_jurusan_mitra === null) {
                $this->recordPartnershipProspectStatus(
                    $application->id_mitra,
                    $data['status_pengajuan'] === 'Disetujui' ? 'Diterima' : 'Ditolak',
                    $data['catatan'] ?? null
                );
            }
            $this->notifyRole('Admin LSP', 'Keputusan pengajuan kerja sama', "Pengajuan #{$application->id_pengajuan} {$data['status_pengajuan']}.", 'pengajuan_kerja_sama');
            $this->notifyPartnershipApplicants(
                $application,
                "Pengajuan kerja sama {$data['status_pengajuan']}",
                "Pengajuan kerja sama #{$application->id_pengajuan} telah {$data['status_pengajuan']}."
            );
        });

        return redirect()->route('crm.partnerships')->with('success', 'Keputusan pengajuan berhasil disimpan.');
    }

    public function storeMou(Request $request): RedirectResponse
    {
        $this->adminOnly();
        $data = $request->validate([
            'id_pengajuan' => [
                'required',
                'integer',
                'exists:pengajuan_kerja_sama,id_pengajuan',
                Rule::unique('data_mou', 'id_pengajuan'),
            ],
            'nomor_mou' => ['required', 'string', 'max:255', 'unique:data_mou,nomor_mou'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_berakhir' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'file_mou' => ['required', 'file', 'mimes:pdf', 'max:20480'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ]);
        $application = PartnershipApplication::query()->findOrFail($data['id_pengajuan']);
        if ($application->status_pengajuan !== 'Disetujui') {
            throw ValidationException::withMessages(['id_pengajuan' => 'MoU hanya dapat dibuat dari pengajuan yang telah disetujui.']);
        }

        $filePath = $request->file('file_mou')->store('crm/mou', 'local');
        if (! is_string($filePath)) {
            throw new RuntimeException('Dokumen MoU gagal disimpan.');
        }

        MemorandumOfUnderstanding::query()->create([
            'id_mitra' => $application->id_mitra,
            'id_pengajuan' => $application->id_pengajuan,
            'nomor_mou' => $data['nomor_mou'],
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_berakhir' => $data['tanggal_berakhir'],
            'status_mou' => 'Aktif',
            'file_mou' => $filePath,
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        return redirect()->route('crm.mou.index')->with('success', 'Data dan dokumen MoU berhasil disimpan.');
    }

    public function updateMouStatus(Request $request, int $mouId): RedirectResponse
    {
        $this->decisionMakerOnly();
        $data = $request->validate([
            'status_mou' => ['required', Rule::in(['Aktif', 'Berakhir', 'Diperpanjang'])],
        ]);
        $mou = MemorandumOfUnderstanding::query()->findOrFail($mouId);
        $mou->update(['status_mou' => $data['status_mou']]);

        return redirect()->route('crm.mou.index')->with('success', 'Status MoU berhasil diperbarui.');
    }

    public function downloadMou(int $mouId): StreamedResponse
    {
        $mou = $this->visibleMousQuery()->findOrFail($mouId);
        abort_unless(Storage::disk('local')->exists($mou->file_mou), 404);

        return Storage::disk('local')->download($mou->file_mou);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $this->adminOnly();
        $data = $request->validate([
            'id_mitra' => ['required', 'integer', 'exists:data_mitra,id_mitra'],
            'id_jurusan_mitra' => ['nullable', 'integer', 'exists:jurusan_mitra,id_jurusan_mitra'],
            'status' => ['required', Rule::in(self::PROSPECT_STATUSES)],
            'catatan' => ['nullable', 'string', 'max:5000'],
        ]);
        $this->ensureJurusanBelongsToMitra($data['id_jurusan_mitra'] ?? null, (int) $data['id_mitra']);
        $this->recordPartnershipProspectStatus((int) $data['id_mitra'], $data['status'], $data['catatan'] ?? null, $data['id_jurusan_mitra'] ?? null);

        return redirect()->route('crm.dashboard')->with('success', 'Status kerja sama calon mitra berhasil diperbarui.');
    }

    public function notifications(): View
    {
        $notifications = CrmNotification::query()
            ->where('id_user', auth()->id())
            ->latest('tanggal_notifikasi')
            ->paginate(20);

        return view('crm.notifications', compact('notifications'));
    }

    public function markNotificationRead(CrmNotification $notification): RedirectResponse
    {
        abort_unless((int) $notification->id_user === (int) auth()->id(), 403);
        $notification->update(['status_baca' => true]);

        return redirect()->route('crm.notifications')->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function openNotification(CrmNotification $notification): RedirectResponse
    {
        abort_unless((int) $notification->id_user === (int) auth()->id(), 403);

        if (! $notification->status_baca) {
            $notification->update(['status_baca' => true]);
        }

        if ($notification->jenis_notifikasi === 'pengajuan_kerja_sama') {
            return auth()->user()->role?->nama_role === 'PIC Mitra'
                ? redirect()->route('crm.partner')
                : redirect()->route('crm.partnerships');
        }

        return redirect()->route('crm.notifications');
    }

    private function recordPartnershipProspectStatus(int $mitraId, string $status, ?string $note, ?int $jurusanId = null): void
    {
        PartnershipProspectStatus::query()->create([
            'id_mitra' => $mitraId,
            'id_jurusan_mitra' => $jurusanId,
            'status' => $status,
            'catatan' => $note,
            'tanggal_status' => now(),
            'id_user' => auth()->id(),
        ]);
    }

    private function recordStatusForResult(int $mitraId, string $result, ?string $note): void
    {
        $status = match ($result) {
            'Menunggu' => 'Merespons',
            'Diterima' => 'Diterima',
            'Ditolak' => 'Ditolak',
            default => 'Sudah Dihubungi',
        };
        $this->recordPartnershipProspectStatus($mitraId, $status, $note);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateInteractionData(Request $request): array
    {
        return $request->validate([
            'id_mitra' => ['required', 'integer', 'exists:data_mitra,id_mitra'],
            'id_jurusan_mitra' => ['nullable', 'integer', 'exists:jurusan_mitra,id_jurusan_mitra'],
            'id_pic' => ['required', 'integer', 'exists:pic_mitra,id_pic'],
            'tanggal_kontak' => ['required', 'date'],
            'waktu_kontak' => ['required', 'date_format:H:i'],
            'media' => ['required', Rule::in(['WhatsApp', 'Telepon', 'Email', 'Lainnya'])],
            'media_lainnya' => ['required_if:media,Lainnya', 'nullable', 'string', 'max:100'],
            'status_kontak' => ['required', Rule::in(['Berhasil', 'Tidak Berhasil'])],
            'jenis_interaksi' => ['required', Rule::in(['WhatsApp', 'Telepon', 'Email', 'Meeting'])],
            'arah_interaksi' => ['required', Rule::in(['Keluar', 'Masuk'])],
            'isi_interaksi' => ['required', 'string', 'max:10000'],
            'feedback' => ['nullable', 'string', 'max:10000'],
            'hasil_interaksi' => ['required', Rule::in(self::INTERACTION_RESULTS)],
            'catatan' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($data['media'] === 'Lainnya') {
            $data['media'] = $data['media_lainnya'];
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateMeetingData(Request $request, bool $allowPastDate = false): array
    {
        $dateRules = ['required', 'date'];
        if (! $allowPastDate) {
            $dateRules[] = 'after_or_equal:today';
        }

        $data = $request->validate([
            'id_mitra' => ['required', 'integer', 'exists:data_mitra,id_mitra'],
            'id_jurusan_mitra' => ['nullable', 'integer', 'exists:jurusan_mitra,id_jurusan_mitra'],
            'id_pic' => ['required', 'integer', 'exists:pic_mitra,id_pic'],
            'tanggal_meeting' => $dateRules,
            'waktu_mulai' => ['required', 'date_format:H:i'],
            'waktu_selesai' => ['required', 'date_format:H:i'],
            'lokasi' => ['required', 'string', 'max:255'],
            'agenda' => ['required', 'string', 'max:5000'],
        ]);
        $this->ensurePicBelongsToMitra((int) $data['id_mitra'], (int) $data['id_pic']);
        $this->ensureJurusanBelongsToMitra($data['id_jurusan_mitra'] ?? null, (int) $data['id_mitra']);

        if ($data['waktu_mulai'] >= $data['waktu_selesai']) {
            throw ValidationException::withMessages([
                'waktu_selesai' => 'Waktu selesai harus setelah waktu mulai.',
            ]);
        }

        return $data;
    }

    private function connectedCalendarAccount(): ?GoogleCalendarAccount
    {
        return GoogleCalendarAccount::query()
            ->where('id_user', auth()->id())
            ->where('status_koneksi', 'Terhubung')
            ->first();
    }

    private function ensureJurusanBelongsToMitra(?int $jurusanId, int $mitraId): void
    {
        if ($jurusanId !== null && ! DB::table('jurusan_mitra')->where('id_jurusan_mitra', $jurusanId)->where('id_mitra', $mitraId)->exists()) {
            $unitLabel = Mitra::query()->find($mitraId)?->academicUnitLabel() ?? 'Unit Mitra';

            throw ValidationException::withMessages([
                'id_jurusan_mitra' => "{$unitLabel} harus berasal dari mitra yang dipilih.",
            ]);
        }
    }

    private function ensurePicBelongsToMitra(int $mitraId, int $picId): void
    {
        if (! PicMitra::query()->where('id_pic', $picId)->where('id_mitra', $mitraId)->exists()) {
            throw ValidationException::withMessages(['id_pic' => 'PIC yang dipilih bukan milik mitra tersebut.']);
        }
    }

    private function normalizeWhatsAppNumber(string $phoneNumber): string
    {
        $normalized = preg_replace('/\D+/', '', $phoneNumber);

        if (! is_string($normalized) || $normalized === '') {
            throw ValidationException::withMessages(['id_pic' => 'Nomor WhatsApp PIC tidak valid.']);
        }

        if (str_starts_with($normalized, '0')) {
            $normalized = '62'.substr($normalized, 1);
        }

        if (strlen($normalized) < 8 || strlen($normalized) > 15) {
            throw ValidationException::withMessages(['id_pic' => 'Nomor WhatsApp PIC harus berupa nomor internasional yang valid.']);
        }

        return $normalized;
    }

    private function notifyRole(string $roleName, string $title, string $message, string $type): void
    {
        $userIds = User::query()
            ->whereHas('role', static fn (Builder $query) => $query->where('nama_role', $roleName))
            ->where('status', 'aktif')
            ->pluck('id_user');

        $this->notifyUsers($userIds, $title, $message, $type);
    }

    private function notifyPartnershipApplicants(
        PartnershipApplication $application,
        string $title,
        string $message
    ): void {
        $picEmails = PicMitra::query()
            ->where('id_mitra', $application->id_mitra)
            ->where('status', 'Aktif')
            ->whereNotNull('email')
            ->pluck('email')
            ->map(static fn (string $email): string => mb_strtolower($email))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($picEmails === []) {
            return;
        }

        $partnerUserIds = User::query()
            ->whereHas('role', static fn (Builder $query) => $query->where('nama_role', 'PIC Mitra'))
            ->where('status', 'aktif')
            ->where(static function (Builder $query) use ($picEmails): void {
                $query->whereIn(DB::raw('LOWER(email)'), $picEmails)
                    ->orWhereHas('googleAccount', static function (Builder $googleAccountQuery) use ($picEmails): void {
                        $googleAccountQuery
                            ->where('status_koneksi', 'Terhubung')
                            ->whereIn(DB::raw('LOWER(email_google)'), $picEmails);
                    });
            })
            ->pluck('id_user');

        $this->notifyUsers(
            $partnerUserIds,
            $title,
            $message,
            'pengajuan_kerja_sama'
        );
    }

    /**
     * @param  iterable<int, int|string>  $userIds
     */
    private function notifyUsers(iterable $userIds, string $title, string $message, string $type): void
    {
        foreach ($userIds as $userId) {
            CrmNotification::query()->create([
                'id_user' => $userId,
                'judul' => $title,
                'pesan' => $message,
                'jenis_notifikasi' => $type,
                'status_baca' => false,
                'tanggal_notifikasi' => now(),
            ]);
        }
    }

    private function authenticatedPartnerPic(): PicMitra
    {
        abort_unless(auth()->user()->role?->nama_role === 'PIC Mitra', 403);
        $googleEmail = GoogleAccount::query()
            ->where('id_user', auth()->id())
            ->where('status_koneksi', 'Terhubung')
            ->value('email_google');
        $picEmail = $googleEmail ?: auth()->user()->email;
        $pics = PicMitra::query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($picEmail)])
            ->where('status', 'Aktif')
            ->get();
        abort_unless($pics->count() === 1, 403, 'Email akun ini harus cocok dengan tepat satu PIC aktif di data mitra.');
        $pic = $pics->first();

        abort_if($pic === null, 403, 'Akun ini tidak terhubung dengan PIC mitra.');

        return $pic;
    }

    private function visibleMousQuery(): Builder
    {
        return MemorandumOfUnderstanding::query();
    }

    private function adminOnly(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
    }

    private function staffOnly(): void
    {
        abort_unless(auth()->user()->isAdmin() || auth()->user()->isPimpinan(), 403);
    }

    private function decisionMakerOnly(): void
    {
        $this->staffOnly();
    }
}
