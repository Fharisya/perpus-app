<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanController extends Controller
{
    /** Daftar peminjaman */
    public function index()
    {
        // with() mengambil anggota dan buku sekaligus (eager loading)
        $loans = Loan::with(['member', 'book'])
            ->orderByDesc('id')
            ->paginate(10);

        return inertia('Loans/Index', [
            'loans' => $loans,
        ]);
    }

    /** Form peminjaman: kirim isi dua dropdown */
    public function create()
    {
        $members = Member::orderBy('nama')->get(['id', 'nama', 'nis_nim']);

        // Hanya buku yang stoknya masih ada
        $books = Book::where('stok', '>', 0)
            ->orderBy('judul')
            ->get(['id', 'judul', 'stok']);

        return inertia('Loans/Create', [
            'members' => $members,
            'books' => $books,
        ]);
    }

    /** Simpan peminjaman */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'member_id' => 'required|exists:members,id',
            'book_id' => 'required|exists:books,id',
        ], [
            'member_id.required' => 'Anggota wajib dipilih.',
            'member_id.exists' => 'Anggota yang dipilih tidak ditemukan.',
            'book_id.required' => 'Buku wajib dipilih.',
            'book_id.exists' => 'Buku yang dipilih tidak ditemukan.',
        ]);

        $book = Book::findOrFail($validated['book_id']);

        // Stok tetap diperiksa di server, walaupun dropdown sudah menyaring
        if ($book->stok < 1) {
            return back()->withErrors([
                'book_id' => 'Stok buku ini sudah habis. Pilih buku lain.',
            ]);
        }

        $jumlahDipinjam = Loan::where('member_id', $validated['member_id'])
            ->where('status', 'dipinjam')
            ->count();

        if ($jumlahDipinjam >= 3) {
            return back()->withErrors([
                'member_id' => 'Anggota ini sudah meminjam 3 buku. Kembalikan dulu sebelum meminjam lagi.',
            ]);
        }

        // Simpan peminjaman + kurangi stok sebagai satu kesatuan
        DB::transaction(function () use ($validated, $book) {
            Loan::create([
                'member_id' => $validated['member_id'],
                'book_id' => $validated['book_id'],
                'tanggal_pinjam' => now()->toDateString(),
                'tanggal_kembali_rencana' => now()->addDays(14)->toDateString(),
                'status' => 'dipinjam',
            ]);

            $book->decrement('stok');
        });

        return redirect()->route('loans.index')
            ->with('success', 'Peminjaman berhasil disimpan. Stok buku berkurang 1.');
    }

    /** Proses pengembalian buku + hitung denda */
    public function kembalikan(Loan $loan)
    {
        // 1. Tolak jika sudah dikembalikan (melindungi dari klik ganda)
        if ($loan->status === 'dikembalikan') {
            return back()->withErrors([
                'loan' => 'Buku ini sudah dikembalikan sebelumnya.',
            ]);
        }

        // 2. Hitung denda SEBELUM data diubah (sebelum tanggal_kembali terisi)
        $hariTerlambat = $loan->hari_terlambat;
        $denda = $loan->perkiraan_denda;

        // 3. Ubah peminjaman + tambah stok sebagai satu kesatuan
        DB::transaction(function () use ($loan, $denda) {
            $loan->update([
                'status' => 'dikembalikan',
                'tanggal_kembali' => today()->toDateString(),
                'denda' => $denda,
            ]);

            $loan->book->increment('stok');
        });

        // 4. Susun pesan sukses; kalimat denda hanya jika ada denda
        $pesan = 'Buku berhasil dikembalikan. Stok buku bertambah 1.';
        if ($denda > 0) {
            $pesan .= ' Terlambat ' . $hariTerlambat . ' hari, denda Rp'
                . number_format($denda, 0, ',', '.') . '.';
        }

        // 5. Kembali ke halaman sebelumnya
        return back()->with('success', $pesan);
    }
}