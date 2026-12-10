<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CashExpense;
use App\Models\CashierShift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CashExpenseController extends Controller
{
    public const CATEGORIES = [
        'Perlengkapan Toko',
        'Kebersihan',
        'Transportasi',
        'Operasional',
        'Lainnya',
    ];

    public function index(Request $request): Response
    {
        $user = $request->user();
        $category = $request->string('category')->toString();
        $status = $request->string('status')->toString();

        $activeShift = CashierShift::where('user_id', $user->id)
            ->where('status', CashierShift::STATUS_OPEN)
            ->latest('opened_at')
            ->first();

        $expenses = CashExpense::with(['user:id,name', 'approver:id,name', 'shift:id,opened_at'])
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($status !== '', fn ($q) => $q->where('approval_status', $status))
            ->latest('expense_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Expenses/Index', [
            'expenses' => $expenses,
            'categories' => self::CATEGORIES,
            'activeShift' => $activeShift,
            'approvalThreshold' => CashExpense::APPROVAL_THRESHOLD,
            'filters' => [
                'category' => $category,
                'status' => $status,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'category' => ['required', 'string', 'in:'.implode(',', self::CATEGORIES)],
            'amount' => ['required', 'integer', 'min:1'],
            'description' => ['required', 'string', 'max:255'],
            'expense_date' => ['required', 'date'],
        ], [
            'category.required' => 'Kategori pengeluaran wajib dipilih.',
            'amount.required' => 'Nominal pengeluaran wajib diisi.',
            'amount.min' => 'Nominal pengeluaran minimal Rp 1.',
            'description.required' => 'Keterangan pengeluaran wajib diisi.',
            'expense_date.required' => 'Tanggal pengeluaran wajib diisi.',
        ]);

        $activeShift = CashierShift::where('user_id', $user->id)
            ->where('status', CashierShift::STATUS_OPEN)
            ->latest('opened_at')
            ->first();

        $amount = (int) $validated['amount'];
        $needsApproval = ! $user->isAdmin() && $amount >= CashExpense::APPROVAL_THRESHOLD;

        $expense = CashExpense::create([
            'shift_id' => $activeShift?->id,
            'user_id' => $user->id,
            'category' => $validated['category'],
            'amount' => $amount,
            'description' => trim($validated['description']),
            'expense_date' => $validated['expense_date'],
            'approval_status' => $needsApproval ? CashExpense::STATUS_PENDING : CashExpense::STATUS_APPROVED,
            'approved_by' => $needsApproval ? null : $user->id,
            'approved_at' => $needsApproval ? null : now(),
        ]);

        ActivityLog::record(
            action: 'expense.created',
            description: "Mencatat pengeluaran {$expense->category} sebesar Rp ".number_format($expense->amount, 0, ',', '.'),
            userId: $user->id,
            subject: $expense
        );

        $msg = $needsApproval
            ? 'Pengeluaran dicatat dan menunggu persetujuan Pemilik Toko (nominal >= Rp 100.000).'
            : 'Pengeluaran kas berhasil dicatat.';

        return back()->with('success', $msg);
    }

    public function approve(Request $request, CashExpense $expense): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Pemilik Toko yang dapat menyetujui pengeluaran.');
        }

        if ($expense->approval_status !== CashExpense::STATUS_PENDING) {
            return back()->with('error', 'Pengeluaran ini sudah diproses sebelumnya.');
        }

        $expense->update([
            'approval_status' => CashExpense::STATUS_APPROVED,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'approval_notes' => $request->input('approval_notes'),
        ]);

        ActivityLog::record(
            action: 'expense.approved',
            description: "Menyetujui pengeluaran #{$expense->id} sebesar Rp ".number_format($expense->amount, 0, ',', '.'),
            userId: $request->user()->id,
            subject: $expense
        );

        return back()->with('success', 'Pengeluaran kas disetujui.');
    }

    public function reject(Request $request, CashExpense $expense): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Pemilik Toko yang dapat menolak pengeluaran.');
        }

        if ($expense->approval_status !== CashExpense::STATUS_PENDING) {
            return back()->with('error', 'Pengeluaran ini sudah diproses sebelumnya.');
        }

        $expense->update([
            'approval_status' => CashExpense::STATUS_REJECTED,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'approval_notes' => $request->input('approval_notes'),
        ]);

        ActivityLog::record(
            action: 'expense.rejected',
            description: "Menolak pengeluaran #{$expense->id}",
            userId: $request->user()->id,
            subject: $expense
        );

        return back()->with('success', 'Pengeluaran kas ditolak.');
    }
}
