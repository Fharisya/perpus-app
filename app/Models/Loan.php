<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Loan extends Model
{
    use HasFactory;

    // Tarif denda per hari: cukup ubah satu angka ini kalau tarif berubah
    public const DENDA_PER_HARI = 2000;

    protected $fillable = [
        'book_id',
        'member_id',
        'tanggal_pinjam',
        'tanggal_kembali_rencana',
        'tanggal_kembali',
        'status',
        'denda',
    ];

    // Atribut virtual yang ikut dikirim ke Vue
    protected $appends = ['hari_terlambat', 'perkiraan_denda'];

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    /** Dibaca sebagai $loan->hari_terlambat */
    protected function hariTerlambat(): Attribute
    {
        return Attribute::make(get: function () {
            $jatuhTempo = Carbon::parse($this->tanggal_kembali_rencana)->startOfDay();

            // Sudah kembali: bandingkan dengan tanggal kembali. Belum: dengan hari ini.
            $acuan = $this->tanggal_kembali
                ? Carbon::parse($this->tanggal_kembali)->startOfDay()
                : today();

            // Tepat waktu atau lebih awal = tidak terlambat
            if ($acuan->lessThanOrEqualTo($jatuhTempo)) {
                return 0;
            }

            return (int) $jatuhTempo->diffInDays($acuan);
        });
    }

    /** Dibaca sebagai $loan->perkiraan_denda */
    protected function perkiraanDenda(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->hari_terlambat * self::DENDA_PER_HARI
        );
    }
}