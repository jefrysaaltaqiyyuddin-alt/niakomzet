<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashierShift extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'user_id',
        'status',
        'opening_cash',
        'cash_sales_total',
        'non_cash_sales_total',
        'expenses_total',
        'expected_cash',
        'actual_cash',
        'cash_difference',
        'opening_notes',
        'closing_notes',
        'opened_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'opening_cash' => 'integer',
            'cash_sales_total' => 'integer',
            'non_cash_sales_total' => 'integer',
            'expenses_total' => 'integer',
            'expected_cash' => 'integer',
            'actual_cash' => 'integer',
            'cash_difference' => 'integer',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'shift_id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(CashExpense::class, 'shift_id');
    }

    public function computeLiveTotals(): array
    {
        $cashSales = (int) $this->transactions()
            ->where('payment_method', 'tunai')
            ->where('status', '!=', Transaction::STATUS_REFUNDED)
            ->sum('total_amount');

        $nonCashSales = (int) $this->transactions()
            ->whereIn('payment_method', ['qris', 'transfer'])
            ->where('status', '!=', Transaction::STATUS_REFUNDED)
            ->sum('total_amount');

        $expensesTotal = (int) $this->expenses()
            ->where('approval_status', CashExpense::STATUS_APPROVED)
            ->sum('amount');

        $expectedCash = max(0, (int) $this->opening_cash + $cashSales - $expensesTotal);

        return [
            'cash_sales_total' => $cashSales,
            'non_cash_sales_total' => $nonCashSales,
            'expenses_total' => $expensesTotal,
            'expected_cash' => $expectedCash,
        ];
    }
}
