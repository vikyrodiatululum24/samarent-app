<?php

namespace App\Http\Controllers;

use App\Helpers\BastkHelper;
use App\Http\Controllers\Controller;
use App\Models\Bastk;
use App\Models\BastkDokumentasi;
use App\Models\Unit;
use App\Models\User;
use App\Services\CompressImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PublicBastkController extends Controller
{
    protected $compressImage;

    /** Maksimal ukuran satu file dokumentasi (10 MB) */
    private const MAX_FILE_KB = 10240;

    /** Role yang boleh dipilih sebagai pengisi form BASTK */
    private const FILLER_ROLES = ['admin'];

    public function __construct(CompressImage $compressImage)
    {
        $this->compressImage = $compressImage;
    }

    /**
     * Display the public BASTK form (no authentication required)
     */
    public function create(Request $request)
    {
        $token = $request->query('token');

        if (!$this->validToken($token)) {
            abort(403, 'Invalid access token');
        }

        // Catat waktu form mulai diisi untuk mendeteksi submit instan (bot)
        $request->session()->put('public_form_started_at', microtime(true));

        return view('public.bastk.create', [
            'token'       => $token,
            'kode'        => BastkHelper::kode(),
            'kondisi'     => BastkHelper::kondisi(),
            'kelengkapan' => BastkHelper::kelengkapan(),
            'oldUser'     => $this->oldUser(),
            'oldUnit'     => $this->oldUnit(),
        ]);
    }

    /**
     * User terpilih sebelumnya (untuk merender ulang pilihan di Select2)
     */
    private function oldUser(): ?array
    {
        $id = old('created_by');

        if (!$id) {
            return null;
        }

        $user = User::find($id);

        return $user ? ['id' => $user->id, 'text' => $user->name . ' — ' . $user->email] : null;
    }

    /**
     * Unit terpilih sebelumnya
     */
    private function oldUnit(): ?array
    {
        $id = old('unit_id');

        if (!$id) {
            return null;
        }

        $unit = Unit::find($id);

        return $unit ? ['id' => $unit->id, 'text' => "{$unit->type} - {$unit->nopol}"] : null;
    }

    /**
     * Pencarian user untuk dropdown (AJAX, Searchable Select2)
     */
    public function searchUsers(Request $request): JsonResponse
    {
        if (!$this->validToken($request->query('token'))) {
            abort(403, 'Invalid access token');
        }

        $search = trim((string) $request->query('q', ''));

        // Hanya user dengan role 'user' dan 'admin' yang boleh dipilih sebagai pengisi form
        $users = User::query()
            ->whereIn('role', self::FILLER_ROLES)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'email', 'role']);

        return response()->json([
            'results' => $users->map(fn ($u) => [
                'id'   => $u->id,
                // Email disamarkan sebagian: form publik tidak perlu email lengkap
                'text' => $u->name . ($u->email ? ' — ' . $this->maskEmail($u->email) : ''),
            ])->all(),
        ]);
    }

    /**
     * Samarkan email supaya data kontak tidak terekspos penuh di form publik.
     */
    private function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        if ($domain === '') {
            return $email;
        }

        $visible = mb_substr($local, 0, 2);

        return $visible . str_repeat('*', max(3, mb_strlen($local) - 2)) . '@' . $domain;
    }

    /**
     * Pencarian unit untuk dropdown (AJAX, Searchable Select2)
     */
    public function searchUnits(Request $request): JsonResponse
    {
        if (!$this->validToken($request->query('token'))) {
            abort(403, 'Invalid access token');
        }

        $search = trim((string) $request->query('q', ''));

        $units = Unit::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nopol', 'like', "%{$search}%")
                        ->orWhere('type', 'like', "%{$search}%")
                        ->orWhere('merk', 'like', "%{$search}%");
                });
            })
            ->orderBy('nopol')
            ->limit(50)
            ->get(['id', 'type', 'nopol', 'merk']);

        return response()->json([
            'results' => $units->map(fn ($u) => [
                'id'   => $u->id,
                'text' => "{$u->type} - {$u->nopol}",
            ])->all(),
        ]);
    }

    /**
     * Store the BASTK data
     */
    public function store(Request $request)
    {
        $token = $request->input('token');

        if (!$this->validToken($token)) {
            return redirect()->route('bastk.create', ['token' => $token])
                ->with('error', 'Token akses tidak valid.')
                ->withInput();
        }

        $validator = Validator::make($request->all(), [
            'created_by'  => ['required', 'integer', Rule::exists('users', 'id')->whereIn('role', self::FILLER_ROLES)],
            'type_bastk'  => ['required', Rule::in(['serah', 'terima'])],
            'kode'        => ['required', 'string', Rule::in(array_keys(BastkHelper::kode()))],
            'unit_id'     => ['required', 'integer', Rule::exists('data_units', 'id')],
            'kepada'      => ['required', 'string', 'max:255'],
            'no_hp'       => ['nullable', 'string', 'max:255'],
            'alamat'      => ['nullable', 'string', 'max:1000'],
            'tgl_serah'   => ['nullable', 'date'],
            'tgl_kembali' => ['nullable', 'date', 'after_or_equal:tgl_serah'],
            'nama_penyerah'  => ['nullable', 'string', 'max:255'],
            'nama_penerima'  => ['nullable', 'string', 'max:255'],
            'kondisi_unit'   => ['required', 'array', 'min:1'],
            'kondisi_unit.*' => [Rule::in(array_keys(BastkHelper::kondisi()))],
            'exchange'    => ['nullable', 'required_if:kondisi_unit.*,exchange', 'string', 'max:2000'],
            'keterangan'  => ['nullable', 'string', 'max:5000'],
            'items'       => ['nullable', 'array', 'max:100'],
            'items.*.kelengkapan' => ['nullable', 'string', 'max:255'],
            'items.*.baik'        => ['nullable'],
            'items.*.rusak'       => ['nullable'],
            'items.*.tidak_ada'   => ['nullable'],
            'items.*.jenis_bbm'   => ['nullable', 'string', 'max:50'],
            'items.*.bbm'         => ['nullable', 'integer', 'min:1', 'max:8'],
            'items.*.km'          => ['nullable', 'integer', 'min:0', 'max:99999999'],
            'items.*.keterangan'  => ['nullable', 'string', 'max:1000'],
            'dokumentasi'          => ['nullable', 'array'],
            'dokumentasi_cam'      => ['nullable', 'array'],
            'dokumentasi_cam.unit_depan'         => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi_cam.unit_belakang'      => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi_cam.unit_samping_kanan' => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi_cam.unit_samping_kiri'  => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi_cam.kabin_depan'        => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi_cam.kabin_tengah'       => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi_cam.kabin_belakang'     => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi_cam.dashboard'          => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi_cam.odometer'           => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi_cam.buku_service'       => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi_cam.manual_book'        => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi_cam.ban_serep'          => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi_cam.stnk_depan'         => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi_cam.stnk_belakang'      => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi_cam.bastk'              => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi_cam.no_rangka'          => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi_cam.no_mesin'           => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi_cam.kerusakan'          => ['nullable', 'array', 'max:25'],
            'dokumentasi_cam.kerusakan.*'        => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi_cam.tools'              => ['nullable', 'array', 'max:25'],
            'dokumentasi_cam.tools.*'            => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi.unit_depan'         => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi.unit_belakang'      => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi.unit_samping_kanan' => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi.unit_samping_kiri'  => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi.kabin_depan'        => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi.kabin_tengah'       => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi.kabin_belakang'     => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi.dashboard'          => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi.odometer'           => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi.buku_service'       => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi.manual_book'        => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi.ban_serep'          => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi.stnk_depan'         => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi.stnk_belakang'      => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi.bastk'              => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi.no_rangka'          => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi.no_mesin'           => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi.kerusakan'          => ['nullable', 'array', 'max:25'],
            'dokumentasi.kerusakan.*'        => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
            'dokumentasi.tools'              => ['nullable', 'array', 'max:25'],
            'dokumentasi.tools.*'            => ['nullable', 'image', 'max:' . self::MAX_FILE_KB],
        ]);

        if ($validator->fails()) {
            return redirect()->route('bastk.create', ['token' => $token])
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Terdapat kesalahan pada form. Silakan periksa kembali.');
        }

        $validated = $validator->validated();
        $storedPaths = [];

        try {
            DB::beginTransaction();

            // 1. Simpan data utama BASTK
            $bastk = Bastk::create([
                'created_by'    => $validated['created_by'],
                'type_bastk'    => $validated['type_bastk'],
                'kode'          => $validated['kode'],
                'unit_id'       => $validated['unit_id'],
                'kepada'        => $validated['kepada'],
                'no_hp'         => $validated['no_hp'] ?? null,
                'alamat'        => $validated['alamat'] ?? null,
                'tgl_serah'     => $validated['tgl_serah'] ?? null,
                'tgl_kembali'   => $validated['tgl_kembali'] ?? null,
                'nama_penyerah' => $validated['nama_penyerah'] ?? null,
                'nama_penerima' => $validated['nama_penerima'] ?? null,
                'kondisi_unit'  => $validated['kondisi_unit'],
                'exchange'      => $validated['exchange'] ?? null,
                'keterangan'    => $validated['keterangan'] ?? null,
                'jenis_bastk'   => 'new',
            ]);

            // 2. Simpan items (kelengkapan & kondisi)
            if (!empty($validated['items']) && is_array($validated['items'])) {
                foreach ($validated['items'] as $itemData) {
                    if (empty($itemData['kelengkapan'])) {
                        continue;
                    }

                    $bastk->items()->create([
                        'kelengkapan' => $itemData['kelengkapan'],
                        'baik'        => !empty($itemData['baik']),
                        'rusak'       => !empty($itemData['rusak']),
                        'tidak_ada'   => !empty($itemData['tidak_ada']),
                        'jenis_bbm'   => $itemData['jenis_bbm'] ?? null,
                        'bbm'         => !empty($itemData['bbm']) ? (int) $itemData['bbm'] : null,
                        'km'          => !empty($itemData['km']) ? (int) $itemData['km'] : null,
                        'keterangan'  => $itemData['keterangan'] ?? null,
                    ]);
                }
            }

            // 3. Handle upload & simpan dokumentasi foto
            // Sumber: 'dokumentasi' (galeri) dan 'dokumentasi_cam' (kamera).
            // Kalau keduanya terisi pada field yang sama, kamera yang diprioritaskan.
            $singleFields = [
                'unit_depan', 'unit_belakang', 'unit_samping_kanan', 'unit_samping_kiri',
                'kabin_depan', 'kabin_tengah', 'kabin_belakang', 'dashboard',
                'odometer', 'buku_service', 'manual_book', 'ban_serep',
                'stnk_depan', 'stnk_belakang', 'bastk', 'no_rangka', 'no_mesin',
            ];

            $multiFields = ['kerusakan', 'tools'];

            $hasDok = $request->hasFile('dokumentasi')
                || $request->hasFile('dokumentasi_cam')
                || $request->hasFile('dokumentasi.kerusakan')
                || $request->hasFile('dokumentasi.tools')
                || $request->hasFile('dokumentasi_cam.kerusakan')
                || $request->hasFile('dokumentasi_cam.tools');

            if ($hasDok) {
                $dokData = ['bastk_id' => $bastk->id];

                foreach ($singleFields as $field) {
                    // Prioritas: kamera > galeri
                    $file = $request->file("dokumentasi_cam.{$field}")
                        ?: $request->file("dokumentasi.{$field}");

                    if ($file) {
                        $path = $this->compressImage->compressAndStore(
                            $file,
                            "bastk/dokumentasi/{$field}"
                        );
                        $dokData[$field] = $path;
                        $storedPaths[] = $path;
                    }
                }

                // Multiple uploads untuk kerusakan & tools
                foreach ($multiFields as $multiField) {
                    $files = $request->file("dokumentasi_cam.{$multiField}")
                        ?: $request->file("dokumentasi.{$multiField}");

                    if (!$files) {
                        continue;
                    }

                    // Normalisasi ke array (single file vs multiple files)
                    $files = is_array($files) ? $files : [$files];

                    $paths = [];
                    foreach ($files as $file) {
                        $path = $this->compressImage->compressAndStore(
                            $file,
                            "bastk/dokumentasi/{$multiField}"
                        );
                        $paths[] = $path;
                        $storedPaths[] = $path;
                    }
                    $dokData[$multiField] = $paths;
                }

                BastkDokumentasi::create($dokData);
            }

            DB::commit();

            return redirect()
                ->route('bastk.success', ['token' => $token])
                ->with('success', 'Berita Acara Serah Terima Kendaraan (BASTK) berhasil disimpan.');

        } catch (\Throwable $e) {
            DB::rollBack();

            // Bersihkan file yang sudah terlanjur terupload
            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            Log::error('Public BASTK store failed', [
                'message' => $e->getMessage(),
                'file'    => $e->getFile(),
                'line'    => $e->getLine(),
                'ip'      => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            // Jangan pernah bocorkan detail internal exception ke pengisi form.
            if (app()->environment('local')) {
                $message = 'Gagal menyimpan BASTK: ' . $e->getMessage();
            } else {
                $message = 'Terjadi kesalahan saat menyimpan data. Silakan coba lagi atau hubungi admin.';
            }

            return redirect()->route('bastk.create', ['token' => $token])
                ->withInput()
                ->with('error', $message);
        }
    }

    /**
     * Display success page
     */
    public function success(Request $request)
    {
        $token = $request->query('token');

        if (!$this->validToken($token)) {
            abort(403, 'Invalid access token');
        }

        return view('public.bastk.success', compact('token'));
    }

    /**
     * Validasi token. Perbandingan timing-safe agar token tidak bisa
     * ditebak lewat analisis timing response.
     *
     * Catatan: middleware `publicform` sudah menolak token invalid dengan 403
     * sebelum controller ini dijalankan. Pemeriksaan di sini dipertahankan
     * sebagai lapisan kedua (defense in depth) untuk pemakaian controller
     * di luar route yang memakai middleware.
     */
    private function validToken(?string $token): bool
    {
        if (! $token || ! is_string($token)) {
            return false;
        }

        $expected = (string) config('app.bastk_token');

        if ($expected === '') {
            return false;
        }

        return hash_equals($expected, $token);
    }
}
