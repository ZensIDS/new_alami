<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Salesman extends Model
{
    use SoftDeletes;

    public const TYPE_MOTORIS = 'motoris';

    public const TYPE_CANVAS = 'canvas';

    public const TYPE_OPTIONS = [
        self::TYPE_MOTORIS => 'Sales Motoris',
        self::TYPE_CANVAS => 'Sales Canvas',
    ];

    protected $table = 'salesmans';
    protected $fillable = [
        'code',
        'type',
        'name',
        'alamat',
        'no_telp',
        'outlet_id',
        'user_id',
    ];

    public function getTypeLabelAttribute(): string
    {
        return self::TYPE_OPTIONS[$this->type] ?? self::TYPE_OPTIONS[self::TYPE_MOTORIS];
    }

    public function isCanvas(): bool
    {
        return $this->type === self::TYPE_CANVAS;
    }

    /**
     * Kode otomatis "SingkatanArea_001". Nomor urut dipakai bersama oleh
     * motoris dan canvas di satu cabang dan tidak pernah dipakai ulang,
     * termasuk nomor milik sales yang sudah dihapus.
     *
     * Harus dipanggil di dalam DB::transaction().
     */
    public static function generateCode(int $outletId): string
    {
        $outlet = Outlet::withTrashed()->whereKey($outletId)->lockForUpdate()->firstOrFail();
        $area = $outlet->ensureKodeArea();

        $prefix = $area.'_';
        $highestUsed = static::withTrashed()
            ->where('outlet_id', $outletId)
            ->where('code', 'like', $prefix.'%')
            ->pluck('code')
            ->map(fn ($code) => (int) substr((string) $code, strlen($prefix)))
            ->max() ?? 0;

        $next = max((int) $outlet->sales_sequence, (int) $highestUsed) + 1;

        $outlet->forceFill(['sales_sequence' => $next])->saveQuietly();

        return $prefix.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    public function penjualan()
    {
        return $this->hasMany(Penjualan::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
