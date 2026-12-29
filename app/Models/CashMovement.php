<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class CashMovement extends Model
{
    use BelongsToTenant;
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'movement_number',
        'user_id',
        'shift_id',
        'category_id',
        'category_name',
        'type',
        'source',
        'amount',
        'notes',
        'receipt_image',
        'movement_date',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'movement_date' => 'datetime',
    ];

    protected $appends = [
        'receipt_image_url',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->movement_number)) {
                $prefix = $model->type === 'in' ? 'CSH-IN' : 'CSH-OUT';
                $dateStr = now()->format('Ymd');
                $randomStr = strtoupper(substr(uniqid(), -4));
                $model->movement_number = "{$prefix}-{$dateStr}-{$randomStr}";
            }

            if (empty($model->movement_date)) {
                $model->movement_date = now();
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function shift()
    {
        return $this->belongsTo(CashierShift::class, 'shift_id');
    }

    public function category()
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
    }

    /**
     * Accessor: Full URL untuk bukti struk/nota.
     */
    public function getReceiptImageUrlAttribute(): ?string
    {
        if (empty($this->receipt_image)) {
            return null;
        }

        if (str_starts_with($this->receipt_image, 'http://') || str_starts_with($this->receipt_image, 'https://')) {
            return $this->receipt_image;
        }

        return asset('storage/' . ltrim($this->receipt_image, '/'));
    }

    public function scopeCashIn($query)
    {
        return $query->where('type', 'in');
    }

    public function scopeCashOut($query)
    {
        return $query->where('type', 'out');
    }

    public function scopeFromDrawer($query)
    {
        return $query->where('source', 'drawer');
    }

    public function scopeFromBank($query)
    {
        return $query->where('source', 'bank');
    }

    public function scopeFromPettyCash($query)
    {
        return $query->where('source', 'petty_cash');
    }

    /**
     * Hitung total saldo kas riil toko secara real-time / all-time (Cash, Bank, dan Total Riil)
     * menggunakan SQL aggregate langsung (0 memory overhead, tetap < 5ms meski ratusan ribu baris).
     */
    public static function getStoreRealBalances(): array
    {
        $salesAgg = Transaction::where('status', 'completed')
            ->selectRaw("
                COALESCE(SUM(total), 0) as all_sales_total,
                COALESCE(SUM(CASE WHEN payment_method = 'cash' THEN total ELSE 0 END), 0) as all_cash_sales,
                COALESCE(SUM(CASE WHEN payment_method IS NULL OR payment_method != 'cash' THEN total ELSE 0 END), 0) as all_non_cash_sales
            ")
            ->first();

        $allSalesTotal = (float) ($salesAgg->all_sales_total ?? 0);
        $allCashSales = (float) ($salesAgg->all_cash_sales ?? 0);
        $allNonCashSales = (float) ($salesAgg->all_non_cash_sales ?? 0);

        $movAgg = static::query()
            ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'in' AND source = 'drawer' THEN amount ELSE 0 END), 0) as in_drawer,
                COALESCE(SUM(CASE WHEN type = 'in' AND source = 'bank' THEN amount ELSE 0 END), 0) as in_bank,
                COALESCE(SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END), 0) as in_total,
                COALESCE(SUM(CASE WHEN type = 'out' AND source = 'drawer' THEN amount ELSE 0 END), 0) as out_drawer,
                COALESCE(SUM(CASE WHEN type = 'out' AND source = 'petty_cash' THEN amount ELSE 0 END), 0) as out_petty,
                COALESCE(SUM(CASE WHEN type = 'out' AND source = 'bank' THEN amount ELSE 0 END), 0) as out_bank,
                COALESCE(SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END), 0) as out_total
            ")
            ->first();

        $allCashInDrawer = (float) ($movAgg->in_drawer ?? 0);
        $allCashInBank = (float) ($movAgg->in_bank ?? 0);
        $allCashInTotal = (float) ($movAgg->in_total ?? 0);

        $allCashOutDrawer = (float) ($movAgg->out_drawer ?? 0);
        $allCashOutPetty = (float) ($movAgg->out_petty ?? 0);
        $allCashOutBank = (float) ($movAgg->out_bank ?? 0);
        $allCashOutTotal = (float) ($movAgg->out_total ?? 0);

        $realCashBalance = ($allCashSales + $allCashInDrawer) - ($allCashOutDrawer + $allCashOutPetty);
        $realBankBalance = ($allNonCashSales + $allCashInBank) - $allCashOutBank;
        $totalRealBalance = ($allSalesTotal + $allCashInTotal) - $allCashOutTotal;

        return [
            'cash_balance' => $realCashBalance,
            'bank_balance' => $realBankBalance,
            'total_real_balance' => $totalRealBalance,
            'all_sales_total' => $allSalesTotal,
            'all_cash_sales' => $allCashSales,
            'all_non_cash_sales' => $allNonCashSales,
            'all_cash_in' => $allCashInTotal,
            'all_cash_out' => $allCashOutTotal,
        ];
    }
}
