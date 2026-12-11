<?php

namespace App\Http\Controllers;

use App\Models\Mitra;
use App\Models\PicMitra;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PicMitraController extends Controller
{
    private function adminOnly(): void
    {
        abort_unless(
            auth()->user()->isAdmin(),
            403
        );
    }

    /*
    |--------------------------------------------------------------------------
    | INDEX - READ
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $query = PicMitra::with([
            'mitra',
            'jurusans:id_jurusan_mitra,nama_jurusan',
        ]);

        if ($request->filled('search')) {

            $search = $request->search;

            $query->where(function ($q) use ($search) {

                $q->where(
                    'nama_pic',
                    'like',
                    "%{$search}%"
                )
                    ->orWhere(
                        'jabatan',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'no_whatsapp',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhereHas(
                        'mitra',
                        function ($mitra) use ($search) {

                            $mitra->where(
                                'nama_mitra',
                                'like',
                                "%{$search}%"
                            );

                        }
                    );

            });

        }

        $pics = $query
            ->latest('id_pic')
            ->paginate(10)
            ->withQueryString();

        return view(
            'pic.data_pic',
            compact('pics')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $this->adminOnly();

        $mitra = Mitra::with('jurusans')
            ->orderBy('nama_mitra')
            ->get();

        return view(
            'pic.tambah_data_pic',
            compact('mitra')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | STORE - CREATE
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $this->adminOnly();

        $data = $this->validateData($request);

        DB::transaction(function () use ($data): void {
            $mitra = Mitra::with('jurusans')
                ->whereKey($data['mitra_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $pic = $mitra->pics()->create([
                'nama_pic' => $data['nama_pic'],
                'jabatan' => $data['jabatan'],
                'email' => $data['email'] ?? null,
                'no_whatsapp' => $data['no_whatsapp'],
                'status' => $data['status'],
            ]);

            $pic->jurusans()->sync($data['jurusan_assignments']);
        });

        return redirect()
            ->route('pic.index')
            ->with(
                'success',
                'Data PIC berhasil ditambahkan.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | EDIT - UPDATE FORM
    |--------------------------------------------------------------------------
    */

    public function edit(
        PicMitra $pic
    ) {

        $this->adminOnly();

        $mitra = Mitra::with('jurusans')
            ->orderBy('nama_mitra')
            ->get();
        $pic->load('jurusans');
        $mitraJurusanIds = $mitra
            ->firstWhere('id_mitra', $pic->id_mitra)
            ?->jurusans
            ->pluck('id_jurusan_mitra')
            ->map(static fn ($id): string => (string) $id)
            ->all() ?? [];
        $linkedJurusanIds = $pic->jurusans
            ->pluck('id_jurusan_mitra')
            ->map(static fn ($id): string => (string) $id)
            ->all();
        $handlesAllJurusans = $mitraJurusanIds !== []
            && array_diff($mitraJurusanIds, $linkedJurusanIds) === []
            && array_diff($linkedJurusanIds, $mitraJurusanIds) === [];
        $selectedJurusanIds = $handlesAllJurusans
            ? ['all']
            : $linkedJurusanIds;

        return view(
            'pic.edit_data_pic',
            compact(
                'pic',
                'mitra',
                'selectedJurusanIds'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        PicMitra $pic
    ) {

        $this->adminOnly();

        $data = $this->validateData(
            $request
        );

        DB::transaction(function () use ($data, $pic): void {
            $mitra = Mitra::with('jurusans')
                ->whereKey($data['mitra_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $pic->update([
                'id_mitra' => $mitra->id_mitra,
                'nama_pic' => $data['nama_pic'],
                'jabatan' => $data['jabatan'],
                'email' => $data['email'] ?? null,
                'no_whatsapp' => $data['no_whatsapp'],
                'status' => $data['status'],
            ]);

            $pic->jurusans()->sync($data['jurusan_assignments']);
        });

        return redirect()
            ->route('pic.index')
            ->with(
                'success',
                'Data PIC berhasil diperbarui.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | KONFIRMASI HAPUS
    |--------------------------------------------------------------------------
    */

    public function confirmDelete(
        PicMitra $pic
    ) {

        $this->adminOnly();

        $pic->load('mitra');

        return view(
            'pic.hapus_data_pic',
            compact('pic')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE
    |--------------------------------------------------------------------------
    */

    public function destroy(
        PicMitra $pic
    ) {

        $this->adminOnly();

        DB::transaction(function () use ($pic): void {
            $mitra = Mitra::query()
                ->whereKey($pic->id_mitra)
                ->lockForUpdate()
                ->firstOrFail();

            $pic->delete();

        });

        return redirect()
            ->route('pic.index')
            ->with(
                'success',
                'Data PIC berhasil dihapus.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDATION
    |--------------------------------------------------------------------------
    */

    private function validateData(
        Request $request
    ): array {

        $data = $request->validate([
            'mitra_id' => ['required', 'integer', 'exists:data_mitra,id_mitra'],
            'jurusans' => ['nullable', 'array'],
            'jurusans.*' => ['required', 'string'],
            'nama_pic' => [
                'required',
                'string',
                'max:255',
            ],
            'jabatan' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
            ],
            'no_whatsapp' => [
                'required',
                'regex:/\A[0-9]{1,13}\z/',
            ],
            'status' => [
                'required',
                Rule::in(['Aktif', 'Tidak Aktif']),
            ],
        ], [
            'mitra_id.required' => 'Pilih Mitra.',
            'mitra_id.exists' => 'Mitra yang dipilih tidak ditemukan.',
            'nama_pic.required' => 'Nama PIC wajib diisi.',
            'jabatan.required' => 'Jabatan wajib diisi.',
            'email.email' => 'Format email PIC tidak valid.',
            'email.max' => 'Email PIC maksimal 255 karakter.',
            'no_whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'no_whatsapp.regex' => 'Nomor WhatsApp hanya boleh berisi angka dan maksimal 13 digit.',
        ]);

        $mitra = Mitra::with('jurusans')
            ->whereKey($data['mitra_id'])
            ->firstOrFail();
        $selectedScopes = array_map(
            'strval',
            $data['jurusans'] ?? []
        );
        $availableJurusanIds = $mitra->jurusans
            ->pluck('id_jurusan_mitra')
            ->map(static fn ($id): string => (string) $id)
            ->all();
        $unitLabel = $mitra->academicUnitLabel();

        if (count($selectedScopes) !== count(array_unique($selectedScopes))) {
            throw ValidationException::withMessages([
                'jurusans' => "{$unitLabel} yang sama tidak boleh dipilih lebih dari sekali.",
            ]);
        }

        if (in_array('all', $selectedScopes, true)) {
            if (count($selectedScopes) !== 1) {
                throw ValidationException::withMessages([
                    'jurusans' => "Seluruh {$unitLabel} tidak dapat dipilih bersama pilihan tertentu.",
                ]);
            }

            $data['jurusan_assignments'] = $mitra->jurusans
                ->pluck('id_jurusan_mitra')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            return $data;
        }

        if (array_diff($selectedScopes, $availableJurusanIds) !== []) {
            throw ValidationException::withMessages([
                'jurusans' => "Pilihan {$unitLabel} tidak sesuai dengan Mitra.",
            ]);
        }

        $data['jurusan_assignments'] = array_map('intval', $selectedScopes);

        return $data;
    }
}
