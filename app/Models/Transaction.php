<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    use HasFactory;

    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REFUND_REQUESTED = 'refund_requested';
    public const STATUS_REFUNDED = 'refunded';
    public const STATUS_REFUND_REJECTED = 'refund_rejected';

    protected $fillable = [
        'invoice_number',
        'user_id',
        'shift_id',
        'customer_id',
        'customer_name',
        'payment_method',
        'discount_amount',
        'total_amount',
        'paid_amount',
        'change_amount',
        'notes',
        'status',
        'refund_reason',
        'refund_requested_by',
        'refund_requested_at',
        'refund_reviewed_by',
        'refund_reviewed_at',
        'refund_review_notes',
    ];

    protected function casts(): array
    {
        return [
            'discount_amount' => 'integer',
            'total_amount' => 'integer',
            'paid_amount' => 'integer',
            'change_amount' => 'integer',
            'refund_requested_at' => 'datetime',
            'refund_reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(CashierShift::class, 'shift_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function refundRequester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refund_requested_by');
    }

    public function refundReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refund_reviewed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }
}
