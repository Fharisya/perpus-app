<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $books = Book::when($request->search, function ($query, $search) {
        $query->where('judul', 'like', "%{$search}%")
              ->orWhere('pengarang', 'like', "%{$search}%")
              ->orWhere('kode_buku', 'like', "%{$search}%");
        })->latest()->paginate(10)->withQueryString();
        
        return inertia('Books/Index', [
            'books' => $books,
            'search' => $request->search,
        ]);

        // Mengirim data buku ke halaman Vue Books/Index.vue.
        return inertia('Books/Index', [
            'books' => $books,
        ]);
    }

    public function cekKode(Request $request)
    {
        $kode = $request->query('kode_buku', '');

        $sudahDipakai = Book::where('kode_buku', $kode)->exists();

        return response()->json(['tersedia' => ! $sudahDipakai]);
    }

    public function search(Request $request)
    {
        $kataKunci = $request->query('q', '');

        $books = Book::where(function ($query) use ($kataKunci) {
                $query->where('judul', 'like', "%{$kataKunci}%")
                    ->orWhere('pengarang', 'like', "%{$kataKunci}%")
                    ->orWhere('penerbit', 'like',"%{$kataKunci}%" );
            })
            ->latest()
            ->limit(10)
            ->get(['id', 'kode_buku', 'judul', 'pengarang', 'stok']);

        return response()->json($books);
    }

    public function create()
    {
        // Menampilkan halaman formulir tambah buku.
        return inertia('Books/Create');
    }

    public function store(Request $request)
    {
        // Memvalidasi data yang dikirim dari formulir.
        $validated = $request->validate([
            'kode_buku' => 'required|unique:books',
            'judul' => 'required|max:255',
            'pengarang' => 'required|max:255',
            'penerbit' => 'nullable|max:255',
            'tahun' => 'nullable|digits:4',
            'stok' => 'required|integer|min:0',
        ]);

        // Menyimpan data yang sudah lolos validasi.
        Book::create($validated);

        // Kembali ke halaman daftar buku dan menampilkan pesan sukses.
        return redirect()
            ->route('books.index')
            ->with('success', 'Buku berhasil ditambahkan');
    }

    public function show(Book $book)
    {
        //
    }

    public function edit(Book $book)
    {
        return inertia('Books/Edit', [
            'book' => $book,
        ]);
    }

    public function update(Request $request, Book $book)
    {
        $validated = $request->validate([
            'kode_buku' => 'required|unique:books,kode_buku,' . $book->id,
            'judul' => 'required|max:255',
            'pengarang' => 'required|max:255',
            'penerbit' => 'nullable|max:255',
            'tahun' => 'nullable|digits:4',
            'stok' => 'required|integer|min:0',
        ]);

        $book->update($validated);

        return redirect()->route('books.index')->with('succes', 'Buku berhasil diperbaharui');
    }

    public function destroy(Book $book)
    {
        $book->delete();
        return redirect()->route('books.index')->with('success', 'Buku berhasil dihapus');
    }
}
