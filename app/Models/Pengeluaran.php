<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pengeluaran extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'tanggal',
        'biaya',
        'desc',
        'kas_id',
        'jumlah',
        'outlet_id',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function kas()
    {
        return $this->belongsTo(Kas::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class)->withTrashed();
    }

    /** Kosong (null) = Pusat. */
    public function scopeForLocation($query, string $location)
    {
        if ($location === 'pusat') {
            return $query->whereNull('outlet_id');
        }

        return $location === 'all' ? $query : $query->where('outlet_id', (int) $location);
    }

    protected $casts = [
        'tanggal' => 'datetime',
    ];
}
