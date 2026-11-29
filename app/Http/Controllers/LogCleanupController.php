<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Order;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LogCleanupController extends Controller
{
    /**
     * Soft-delete pesanan berdasarkan ID yang dipilih owner.
     */
    public function destroyOrders(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids'   => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'exists:orders,id'],
        ]);

        Order::whereIn('id', $validated['ids'])->delete();

        $jumlah = count($validated['ids']);

        return back()->with('status', "{$jumlah} log pesanan berhasil dihapus.");
    }

    /**
     * Soft-delete riwayat stok berdasarkan ID yang dipilih owner.
     */
    public function destroyStockMovements(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids'   => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'exists:stock_movements,id'],
        ]);

        StockMovement::whereIn('id', $validated['ids'])->delete();

        $jumlah = count($validated['ids']);

        return back()->with('status', "{$jumlah} log riwayat stok berhasil dihapus.");
    }

    /**
     * Soft-delete pengeluaran berdasarkan ID yang dipilih owner.
     */
    public function destroyExpenses(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids'   => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'exists:expenses,id'],
        ]);

        Expense::whereIn('id', $validated['ids'])->delete();

        $jumlah = count($validated['ids']);

        return back()->with('status', "{$jumlah} log pengeluaran berhasil dihapus.");
    }
}
