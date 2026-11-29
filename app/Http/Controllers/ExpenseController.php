<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $tanggal = (string) $request->query('tanggal', today()->toDateString());

        try {
            $hari = Carbon::parse($tanggal)->startOfDay();
        } catch (\Throwable) {
            $hari = today()->startOfDay();
        }

        $kategoriFilter = $request->query('kategori');

        $query = Expense::with('user')
            ->whereDate('spent_at', $hari->toDateString())
            ->orderByDesc('id');

        if ($kategoriFilter && array_key_exists($kategoriFilter, Expense::categories())) {
            $query->where('category', $kategoriFilter);
        }

        $expenses = $query->get();
        $totalPengeluaranHari = (float) $expenses->sum('amount');

        // Total pengeluaran bulan ini untuk konteks
        $totalBulanIni = (float) Expense::whereYear('spent_at', $hari->year)
            ->whereMonth('spent_at', $hari->month)
            ->sum('amount');

        return view('expenses.index', [
            'expenses'            => $expenses,
            'hari'                => $hari,
            'kategoriFilter'      => $kategoriFilter,
            'totalPengeluaranHari'=> $totalPengeluaranHari,
            'totalBulanIni'       => $totalBulanIni,
            'kategoriList'        => Expense::categories(),
            'semuaExpenseLog'     => auth()->user()->isPemilik()
                ? Expense::select('id', 'description', 'spent_at')->orderByDesc('id')->limit(500)->get()
                : collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'in:' . implode(',', array_keys(Expense::categories()))],
            'amount' => ['required', 'numeric', 'min:500'],
            'spent_at' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'receipt_proof' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ]);

        if ($request->hasFile('receipt_proof')) {
            $file = $request->file('receipt_proof');
            $path = $file->store('expenses', 'public');
            $validated['receipt_proof'] = '/storage/' . $path;
        }

        $validated['user_id'] = $request->user()?->id;

        Expense::create($validated);

        return back()->with('status', 'Catatan pengeluaran kas berhasil disimpan.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        if ($expense->receipt_proof && str_starts_with($expense->receipt_proof, '/storage/')) {
            $filePath = str_replace('/storage/', '', $expense->receipt_proof);
            Storage::disk('public')->delete($filePath);
        }

        $expense->delete();

        return back()->with('status', 'Catatan pengeluaran berhasil dihapus.');
    }
}
