<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Penjualan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'offline_client_id',
        'sale_channel',
        'buyer_type',
        'buyer_id',
        'buyer_name',
        'customer_id',
        'outlet_id',
        'kasir_id',
        'user_id',
        'kas_id',
        'voucher_id',
        'salesman_id',
        'sale_date',
        'payment_type',
        'payment_status',
        'due_date',
        'notes',
        'discount',
        'total',
        'shipping_cost',
        'old_debt_override',
        'latitude',
        'longitude',
        'location_accuracy',
        'location_captured_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'sale_date' => 'date',
        'due_date' => 'date',
        'shipping_cost' => 'integer',
        'old_debt_override' => 'integer',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'location_accuracy' => 'decimal:2',
        'location_captured_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id')->withTrashed();
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'outlet_id')->withTrashed();
    }

    public function kasir()
    {
        return $this->belongsTo(User::class, 'kasir_id')->withTrashed();
    }

    public function operator()
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function kas()
    {
        return $this->belongsTo(Kas::class);
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function salesman()
    {
        return $this->belongsTo(Salesman::class)->withTrashed();
    }

    public function agent()
    {
        return $this->belongsTo(Agent::class, 'buyer_id');
    }

    public function canvasBuyer()
    {
        return $this->belongsTo(Canvas::class, 'buyer_id');
    }

    public function outletBuyer()
    {
        return $this->belongsTo(Outlet::class, 'buyer_id')->withTrashed();
    }

    public function tokoBuyer()
    {
        return $this->belongsTo(Outlet::class, 'buyer_id')->withTrashed();
    }

    public function transaction()
    {
        return $this->hasOne(Transaction::class);
    }

    public function paymentTransaction()
    {
        return $this->hasOne(PenjualanPayment::class);
    }

    public function photos()
    {
        return $this->hasMany(PenjualanPhoto::class);
    }

    public function totalAdjustments()
    {
        return $this->hasMany(PenjualanTotalAdjustment::class);
    }

    public function appliedRefunds()
    {
        return $this->hasMany(Refund::class, 'applied_penjualan_id');
    }

    public function items()
    {
        return $this->hasMany(PenjualanItem::class);
    }

    public function getFinalTotalAttribute()
    {
        return $this->total;
    }

    public function scopeWarehouseSales($query)
    {
        return $query->where('sale_channel', 'warehouse');
    }

    public function scopeRetailSales($query)
    {
        return $query->where(function ($builder) {
            $builder->whereNull('sale_channel')
                ->orWhere('sale_channel', 'retail');
        });
    }

    public function scopeBranchSales($query)
    {
        return $query->where('sale_channel', 'branch');
    }

    public function isWarehouseSale(): bool
    {
        return $this->sale_channel === 'warehouse';
    }

    public function isBranchSale(): bool
    {
        return $this->sale_channel === 'branch';
    }

    public function buyerEntity()
    {
        return match ($this->buyer_type) {
            'agent' => $this->relationLoaded('agent') ? $this->agent : $this->agent()->first(),
            'canvas' => $this->relationLoaded('canvasBuyer') ? $this->canvasBuyer : $this->canvasBuyer()->first(),
            'outlet' => $this->relationLoaded('outletBuyer') ? $this->outletBuyer : $this->outletBuyer()->first(),
            'toko' => $this->relationLoaded('tokoBuyer') ? $this->tokoBuyer : $this->tokoBuyer()->first(),
            default => null,
        };
    }

    public function getBuyerDisplayNameAttribute(): string
    {
        if ($this->buyer_name) {
            return $this->buyer_name;
        }

        if ($this->isWarehouseSale()) {
            return $this->buyerEntity()?->name ?? '-';
        }

        return $this->customer?->name ?? '-';
    }

    public function getBuyerAddressAttribute(): ?string
    {
        if ($this->isWarehouseSale()) {
            return $this->buyerEntity()?->alamat;
        }

        return $this->customer?->alamat;
    }

    public function getBuyerPhoneAttribute(): ?string
    {
        if ($this->isWarehouseSale()) {
            return $this->buyerEntity()?->no_telp;
        }

        return $this->customer?->no_telp;
    }

    public function getBuyerTypeLabelAttribute(): string
    {
        return match ($this->buyer_type) {
            'agent' => 'Agen / User',
            'canvas' => 'Canvas',
            'outlet' => 'Cabang',
            'toko' => 'Customer/Toko',
            default => $this->customer_id ? 'Customer' : '-',
        };
    }
}
