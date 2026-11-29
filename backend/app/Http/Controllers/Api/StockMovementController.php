<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Coffee;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class StockMovementController extends Controller
{
    /**
     * List stock movement history for a specific coffee.
     */
    public function index(Coffee $coffee): JsonResponse
    {
        $movements = $coffee->stockMovements()
            ->with('user:id,name')
            ->latest('id')
            ->get();

        return response()->json([
            'coffee' => [
                'id'    => $coffee->id,
                'name'  => $coffee->name,
                'sku'   => $coffee->sku,
                'stock' => $coffee->stock,
            ],
            'data' => $movements,
        ], 200);
    }

    /**
     * Record a new stock movement (in/out) and atomically update coffee stock.
     */
    public function store(Request $request, Coffee $coffee): JsonResponse
    {
        $validated = $request->validate([
            'reference_code' => ['required', 'string', 'max:50', 'unique:stock_movements,reference_code'],
            'type'           => ['required', 'in:in,out'],
            'quantity'       => ['required', 'integer', 'min:1'],
            'notes'          => ['nullable', 'string', 'max:255'],
        ]);

        $cleanNotes = isset($validated['notes']) ? trim((string) $validated['notes']) : '';

        // AC-4 (Business Rule): Pengeluaran >= 50 unit wajib menyertakan alasan di kolom notes
        if ($validated['type'] === 'out' && $validated['quantity'] >= 50 && $cleanNotes === '') {
            throw ValidationException::withMessages([
                'notes' => ['Catatan alasan (notes) wajib diisi untuk mutasi keluar 50 unit atau lebih.'],
            ]);
        }

        $result = DB::transaction(function () use ($request, $coffee, $validated, $cleanNotes) {
            $lockedCoffee = Coffee::whereKey($coffee->id)->lockForUpdate()->firstOrFail();

            if ($validated['type'] === 'out') {
                // AC-1: Pengeluaran tidak boleh melebihi stok tersedia
                if ($validated['quantity'] > $lockedCoffee->stock) {
                    throw ValidationException::withMessages([
                        'quantity' => ['Jumlah pengeluaran stok melebihi stok kopi yang tersedia.'],
                    ]);
                }

                // AC-3 (Business Rule): Maksimal 3 kali mutasi keluar per kopi per hari
                $todayOutCount = StockMovement::where('coffee_id', $lockedCoffee->id)
                    ->where('type', 'out')
                    ->whereDate('created_at', today())
                    ->count();

                if ($todayOutCount >= 3) {
                    throw ValidationException::withMessages([
                        'type' => ['Batas maksimal 3 kali mutasi keluar per hari untuk kopi ini telah tercapai.'],
                    ]);
                }

                $lockedCoffee->decrement('stock', $validated['quantity']);
            } else {
                $lockedCoffee->increment('stock', $validated['quantity']);
            }

            $movement = StockMovement::create([
                'coffee_id'      => $lockedCoffee->id,
                'user_id'        => $request->user()->id,
                'reference_code' => $validated['reference_code'],
                'type'           => $validated['type'],
                'quantity'       => $validated['quantity'],
                'notes'          => $cleanNotes !== '' ? $cleanNotes : null,
            ]);

            $movement->load('user:id,name');
            $lockedCoffee->refresh();

            return [
                'movement'      => $movement,
                'current_stock' => $lockedCoffee->stock,
            ];
        });

        Log::info('stock_movement.recorded', [
            'actor'          => $request->user()->email,
            'action'         => 'stock_movement_' . $validated['type'],
            'coffee_id'      => $coffee->id,
            'reference_code' => $validated['reference_code'],
            'quantity'       => $validated['quantity'],
            'current_stock'  => $result['current_stock'],
        ]);

        return response()->json([
            'message'       => 'Mutasi stok berhasil dicatat.',
            'data'          => $result['movement'],
            'current_stock' => $result['current_stock'],
        ], 201);
    }
}
