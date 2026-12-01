<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLoanRequest;
use App\Http\Requests\UpdateLoanRequest;
use App\Models\Loan;
use Illuminate\Http\Request;

class LoanController extends Controller
{
    // GET /api/loans
    public function index()
    {
        return response()->json(Loan::with(['book', 'user'])->latest()->get());
    }

    // POST /api/loans
    public function store(StoreLoanRequest $request)
    {
        // user_id otomatis diisi dengan ID pengguna yang login
        $loan = $request->user()->loans()->create($request->validated());

        return response()->json($loan, 201);
    }

    // GET /api/loans/{id}
    public function show($id)
    {
        return response()->json($this->findLoan($id));
    }

    // PATCH /api/loans/{id}
    public function update(UpdateLoanRequest $request, $id)
    {
        $loan = $this->findOwnedLoan($request, $id);
        $loan->update($request->validated());

        return response()->json($loan);
    }

    // DELETE /api/loans/{id}
    public function destroy(Request $request, $id)
    {
        $this->findOwnedLoan($request, $id)->delete();

        return response()->json(['message' => 'Peminjaman berhasil dihapus']);
    }

    // Mencari data peminjaman, jika tidak ada kirim 404
    private function findLoan($id)
    {
        $loan = Loan::find($id);
        if (! $loan) {
            abort(404, 'Data peminjaman tidak ditemukan');
        }

        return $loan;
    }

    // Hanya pemilik peminjaman yang boleh lanjut
    private function findOwnedLoan(Request $request, $id)
    {
        $loan = $this->findLoan($id);
        if ($loan->user_id != $request->user()->id) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah peminjaman ini');
        }

        return $loan;
    }
}