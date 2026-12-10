<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Bastk extends Model
{
    protected $table = 'bastk';

    protected $fillable = [
        'created_by',
        'no_bastk',
        'type_bastk',
        'jenis_bastk',
        'kode',
        'kepada',
        'alamat',
        'no_hp',
        'unit_id',
        'tgl_serah',
        'tgl_kembali',
        'nama_penyerah',
        'nama_penerima',
        'kondisi_unit',
        'exchange',
        'keterangan',
        'is_submitted_customer',
    ];

    protected $casts = [
        'tgl_serah' => 'date',
        'tgl_kembali' => 'date',
        'kondisi_unit' => 'json',
        'is_submitted_customer' => 'boolean',
    ];

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id', 'id');
    }

    public function items()
    {
        return $this->hasMany(BastkItems::class, 'bastk_id', 'id');
    }

    public function dokumentasi()
    {
        return $this->hasOne(BastkDokumentasi::class, 'bastk_id', 'id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    static function boot()
    {
        parent::boot();

        static::creating(function ($bastk) {
            if (!$bastk->created_by) {
                $bastk->created_by = auth()->id();
            }
            if (!$bastk->no_bastk) {
                $bastk->no_bastk = $bastk->generateNoBastk($bastk->kode, $bastk->jenis_bastk);
            }
        });
    }

    /**
     * Generate nomor BASTK berurutan tanpa balapan antar request paralel.
     *
     * Mengambil row terakhir per (jenis_bastk, kode) dengan penguncian baris,
     * lalu incremented. Nomor yang sudah dipakai dicek ulang agar tidak
     * bentrok bila ada data yang diimpor/manual.
     */
    public function generateNoBastk($kode, $jenisBastk)
    {
        $kode = strtoupper($kode);

        $month = now()->format('m/Y');

        // Kunci baris agar dua request paralel tidak mendapat nomor sama
        self::query()
            ->where('jenis_bastk', $jenisBastk)
            ->lockForUpdate()
            ->orderByDesc('id')
            ->first();

        $latest = self::query()
            ->where('jenis_bastk', $jenisBastk)
            ->orderByDesc('id')
            ->first();

        $newNumber = 1;

        if ($latest && $latest->no_bastk) {
            // Contoh format: BASTK/0009/07/2026/NL
            $parts = explode('/', $latest->no_bastk);

            // Angka 4 digit ada di indeks ke-1 (setelah BASTK)
            if (isset($parts[1]) && is_numeric($parts[1])) {
                $newNumber = (int) $parts[1] + 1;
            }
        }

        // Pastikan nomor benar-benar belum dipakai (aman bila ada impor data)
        $maxAttempts = 50;

        while ($maxAttempts-- > 0) {
            $candidate = 'BASTK/' . str_pad($newNumber, 4, '0', STR_PAD_LEFT) . '/' . $month . '/' . $kode;

            $exists = self::query()->where('no_bastk', $candidate)->exists();

            if (! $exists) {
                return $candidate;
            }

            $newNumber++;
        }

        // Fallback: tambahkan suffix acak agar tetap unik
        return 'BASTK/' . str_pad($newNumber, 4, '0', STR_PAD_LEFT) . '/' . $month . '/' . $kode
            . '-' . strtoupper(substr((string) Str::random(4), 0, 4));
    }
}
