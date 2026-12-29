<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use BelongsToTenant;
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'invoice_number',
        'user_id',
        'shift_id',
        'subtotal',
        'discount',
        'tax',
        'takeaway_fee',
        'tax_name',
        'tax_rate',
        'tax_mode',
        'total',
        'paid',
        'change',
        'payment_method',
        'order_type',
        'table_number',
        'customer_name',
        'status',
        'order_source',
        'order_token',
        'snap_token',
        'qris_url',
        'qris_string',
        'customer_phone',
        'customer_id',
        'points_earned',
        'points_redeemed',
        'points_discount_amount',
        'claim_token',
        'points_claimed_at',
        'payment_status',
        'cancelled_reason',
        'cancelled_by',
        'cancelled_at',
        'created_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax' => 'decimal:2',
        'takeaway_fee' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'total' => 'decimal:2',
        'paid' => 'decimal:2',
        'change' => 'decimal:2',
        'points_earned' => 'integer',
        'points_redeemed' => 'integer',
        'points_discount_amount' => 'decimal:2',
        'points_claimed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function cancelledBy()
    {
        return $this->belongsTo(User::class, 'cancelled_by')->withTrashed();
    }

    public function shift()
    {
        return $this->belongsTo(CashierShift::class, 'shift_id');
    }

    public function details()
    {
        return $this->hasMany(TransactionDetail::class);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeOpenBill($query)
    {
        return $query->where('status', 'pending');
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isOpenBill(): bool
    {
        return $this->status === 'pending';
    }

    public function scopeSelfOrder($query)
    {
        return $query->where('order_source', 'self_order');
    }

    public function scopeOnlinePaid($query)
    {
        return $query->where('order_source', 'self_order')
            ->where('payment_status', 'paid');
    }

    public function isSelfOrder(): bool
    {
        return $this->order_source === 'self_order';
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function getOrderNumberAttribute(): string
    {
        if (empty($this->invoice_number)) {
            return '#' . sprintf('%03d', $this->id ?? 1);
        }

        $parts = explode('-', $this->invoice_number);
        $last = end($parts);
        if (is_numeric($last)) {
            return '#' . sprintf('%03d', (int) $last);
        }

        return '#' . $this->invoice_number;
    }

    public function getShortOrderNumberAttribute(): string
    {
        if (empty($this->invoice_number)) {
            return '#' . sprintf('%02d', $this->id ?? 1);
        }

        $parts = explode('-', $this->invoice_number);
        $last = end($parts);
        if (is_numeric($last)) {
            return '#' . sprintf('%02d', (int) $last);
        }

        return '#' . $this->invoice_number;
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($transaction) {
            if (!$transaction->invoice_number) {
                $tenant = $transaction->tenant_id
                    ? Tenant::find($transaction->tenant_id)
                    : current_tenant();
                $brandPrefix = $tenant ? $tenant->invoicePrefix() : 'TK';
                $prefix = $brandPrefix . '-' . date('ymd') . '-';
                $latestTransaction = static::where('invoice_number', 'like', $prefix . '%')
                    ->orderByRaw('LENGTH(invoice_number) DESC')
                    ->orderBy('invoice_number', 'desc')
                    ->first();

                if ($latestTransaction) {
                    $parts = explode('-', $latestTransaction->invoice_number);
                    $lastNumber = (int) end($parts);
                    $nextNumber = $lastNumber + 1;
                } else {
                    $nextNumber = 1;
                }

                $transaction->invoice_number = $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
            }

            if (!$transaction->order_token) {
                $transaction->order_token = \Illuminate\Support\Str::random(32);
            }
        });
    }
}