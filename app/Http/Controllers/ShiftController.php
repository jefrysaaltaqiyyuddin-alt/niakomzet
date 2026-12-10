<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CashierShift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ShiftController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $activeShift = CashierShift::with('user:id,name')
            ->where('user_id', $user->id)
            ->where('status', CashierShift::STATUS_OPEN)
            ->latest('opened_at')
            ->first();

        $activeTotals = $activeShift ? $activeShift->computeLiveTotals() : null;

        $shifts = CashierShift::with('user:id,name')
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->latest('opened_at')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Shifts/Index', [
            'activeShift' => $activeShift,
            'activeTotals' => $activeTotals,
            'shifts' => $shifts,
        ]);
    }

    public function open(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'opening_cash' => ['required', 'integer', 'min:0'],
            'opening_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'opening_cash.required' => 'Modal awal kasir wajib diisi.',
            'opening_cash.min' => 'Modal awal tidak boleh negatif.',
        ]);

        $shift = DB::transaction(function () use ($user, $validated) {
            $existingOpen = CashierShift::where('user_id', $user->id)
                ->where('status', CashierShift::STATUS_OPEN)
                ->lockForUpdate()
                ->first();

            if ($existingOpen) {
                throw ValidationException::withMessages([
                    'opening_cash' => 'Anda masih memiliki shift yang aktif. Tutup shift terlebih dahulu sebelum membuka shift baru.',
                ]);
            }

            $shift = CashierShift::create([
                'user_id' => $user->id,
                'status' => CashierShift::STATUS_OPEN,
                'opening_cash' => (int) $validated['opening_cash'],
                'expected_cash' => (int) $validated['opening_cash'],
                'opening_notes' => isset($validated['opening_notes']) && trim($validated['opening_notes']) !== ''
                    ? trim($validated['opening_notes'])
                    : null,
                'opened_at' => now(),
            ]);

            ActivityLog::record(
                action: 'shift.opened',
                description: "Membuka shift kasir dengan modal awal Rp ".number_format($shift->opening_cash, 0, ',', '.'),
                userId: $user->id,
                subject: $shift
            );

            return $shift;
        });

        return back()->with('success', 'Shift kasir berhasil dibuka.');
    }

    public function close(Request $request, CashierShift $shift): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && $shift->user_id !== $user->id) {
            abort(403, 'Anda tidak berhak menutup shift kasir lain.');
        }

        $validated = $request->validate([
            'actual_cash' => ['required', 'integer', 'min:0'],
            'closing_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'actual_cash.required' => 'Nominal uang fisik di laci kasir wajib diisi.',
            'actual_cash.min' => 'Nominal uang fisik tidak boleh negatif.',
        ]);

        DB::transaction(function () use ($user, $shift, $validated) {
            /** @var CashierShift $lockedShift */
            $lockedShift = CashierShift::where('id', $shift->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedShift->status !== CashierShift::STATUS_OPEN) {
                throw ValidationException::withMessages([
                    'actual_cash' => 'Shift ini sudah ditutup sebelumnya.',
                ]);
            }

            $totals = $lockedShift->computeLiveTotals();
            $actualCash = (int) $validated['actual_cash'];
            $difference = $actualCash - $totals['expected_cash'];

            $lockedShift->update([
                'status' => CashierShift::STATUS_CLOSED,
                'cash_sales_total' => $totals['cash_sales_total'],
                'non_cash_sales_total' => $totals['non_cash_sales_total'],
                'expenses_total' => $totals['expenses_total'],
                'expected_cash' => $totals['expected_cash'],
                'actual_cash' => $actualCash,
                'cash_difference' => $difference,
                'closing_notes' => isset($validated['closing_notes']) && trim($validated['closing_notes']) !== ''
                    ? trim($validated['closing_notes'])
                    : null,
                'closed_at' => now(),
            ]);

            ActivityLog::record(
                action: 'shift.closed',
                description: "Menutup shift kasir #{$lockedShift->id} (Kas seharusnya Rp ".number_format($totals['expected_cash'], 0, ',', '.').", Fisik Rp ".number_format($actualCash, 0, ',', '.').')',
                userId: $user->id,
                subject: $lockedShift,
                properties: ['difference' => $difference]
            );
        });

        return back()->with('success', 'Shift kasir berhasil ditutup dan rekap kas disimpan.');
    }
}
