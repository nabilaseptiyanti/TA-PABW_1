<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookController extends Controller
{
    // GET /api/books
    public function index(): JsonResponse
    {
        return response()->json(Book::latest()->get());
    }

    // POST /api/books (boleh dengan file cover via form-data)
    public function store(StoreBookRequest $request): JsonResponse
    {
        $data = $request->safe()->only([
            'judul',
            'penulis',
            'penerbit',
            'tahun_terbit',
            'stok',
        ]);

        if ($request->hasFile('cover')) {
            $data['cover'] = $this->storeCover($request->file('cover'));
        }

        $book = Book::create($data);

        return response()->json($book, 201);
    }

    // GET /api/books/{id}
    public function show(int|string $id): JsonResponse
    {
        return response()->json($this->findBook($id));
    }

    // PATCH /api/books/{id} (jika mengirim cover, gunakan POST + _method=PATCH)
    public function update(UpdateBookRequest $request, int|string $id): JsonResponse
    {
        $book = $this->findBook($id);
        $data = $request->safe()->only([
            'judul',
            'penulis',
            'penerbit',
            'tahun_terbit',
            'stok',
        ]);

        if ($request->hasFile('cover')) {
            $this->deleteCover($book);
            $data['cover'] = $this->storeCover($request->file('cover'));
        } elseif ($request->boolean('remove_cover')) {
            $this->deleteCover($book);
            $data['cover'] = null;
        }

        $book->update($data);

        return response()->json($book);
    }

    // DELETE /api/books/{id} (hapus buku beserta sampulnya)
    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $book = $this->findBook($id);
        $this->deleteCover($book);
        $book->delete();

        return response()->json(['message' => 'Buku berhasil dihapus']);
    }

    // GET /api/books/{id}/cover (endpoint publik membuka sampul)
    public function cover(int|string $id): StreamedResponse
    {
        $book = $this->findBook($id);
        if (! $book->cover || ! Storage::disk('local')->exists($book->cover)) {
            abort(404, 'Sampul tidak ditemukan');
        }

        return Storage::disk('local')->response($book->cover, null, [], 'inline');
    }

    // Simpan sampul ke storage/app/private/books
    private function storeCover(UploadedFile $file): string
    {
        return $file->store('books', 'local');
    }

    // Hapus file sampul lama dari storage jika ada
    private function deleteCover(Book $book): void
    {
        if ($book->cover) {
            Storage::disk('local')->delete($book->cover);
        }
    }

    // Mencari buku, jika tidak ada kirim 404
    private function findBook(int|string $id): Book
    {
        $book = Book::find($id);
        if (! $book) {
            abort(404, 'Buku tidak ditemukan');
        }

        return $book;
    }
}