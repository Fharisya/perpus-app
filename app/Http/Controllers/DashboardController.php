<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;

class DashboardController extends Controller
{
    public function index()
    {
        // ---- Bagian 1: angka kartu ----
        $totalBuku = Book::count();
        $totalStok = (int) Book::sum('stok');
        $totalAnggota = Member::count();

        $sedangDipinjam = Loan::where('status', 'dipinjam')->count();

        // Belum dikembalikan DAN jatuh tempo sebelum hari ini
        $terlambat = Loan::where('status', 'dipinjam')
            ->where('tanggal_kembali_rencana', '<', today()->toDateString())
            ->count();

        $totalDenda = (int) Loan::sum('denda');

        $hariIni = Loan::where('tanggal_pinjam', today()->toDateString())->count();

        // ---- Bagian 2: data grafik 6 bulan terakhir ----
        $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
                      'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $label = [];    // sumbu X
        $jumlah = [];   // tinggi batang

        // 11 bulan lalu ... bulan ini (bulan terlama di kiri)
        for ($i = 11; $i >= 0; $i--) {
            $awal = today()->startOfMonth()->subMonths($i);   // tanggal 1
            $akhir = $awal->copy()->endOfMonth();             // hari terakhir

            $label[] = $namaBulan[$awal->month - 1] . ' ' . $awal->year;

            $jumlah[] = Loan::whereBetween('tanggal_pinjam', [
                $awal->toDateString(),
                $akhir->toDateString(),
            ])->count();
        }

        // ---- Bagian 3: kirim ke Dashboard.vue ----
        return inertia('Dashboard', [
            'statistik' => [
                'total_buku' => $totalBuku,
                'total_stok' => $totalStok,
                'total_anggota' => $totalAnggota,
                'sedang_dipinjam' => $sedangDipinjam,
                'terlambat' => $terlambat,
                'total_denda' => $totalDenda,
                'hari_ini' => $hariIni,
            ],
            'grafik' => [
                'label' => $label,
                'jumlah' => $jumlah,
            ],
        ]);
    }
}
