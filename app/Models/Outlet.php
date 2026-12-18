<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Outlet extends Model
{
    use SoftDeletes;

    public const TYPE_OPTIONS = [
        'branch' => 'Cabang / Branch',
        'toko' => 'Toko',
        'beauty' => 'Beauty',
    ];

    /**
     * Singkatan area yang lazim dipakai untuk kota besar.
     */
    public const AREA_ABBREVIATIONS = [
        'SURABAYA' => 'SBY',
        'JAKARTA' => 'JKT',
        'BANDUNG' => 'BDG',
        'MALANG' => 'MLG',
    ];

    /**
     * Kata yang diabaikan saat membuat singkatan dari nama cabang.
     */
    private const AREA_IGNORED_WORDS = ['CABANG', 'BRANCH'];

    // kode_area dan sales_sequence sengaja tidak ada di $fillable: keduanya
    // dibuat otomatis dan tidak boleh diubah lewat form.
    protected $fillable = [
        'logo',
        'name',
        'jenis_outlet',
        'alamat',
        'no_telp',
        'npwp',
        'slogan',
        'desc',
        'footer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Outlet $outlet) {
            // Setelah terisi, singkatan area tidak pernah berubah walau nama cabang diganti.
            $original = $outlet->getOriginal('kode_area');
            if ($outlet->exists && filled($original)) {
                $outlet->kode_area = $original;

                return;
            }

            if ($outlet->jenis_outlet === 'branch' && blank($outlet->kode_area)) {
                $outlet->kode_area = static::generateKodeArea((string) $outlet->name, $outlet->exists ? (int) $outlet->id : null);
            }
        });
    }

    /**
     * Pastikan cabang punya singkatan area (untuk cabang lama yang belum punya).
     */
    public function ensureKodeArea(): string
    {
        if (blank($this->kode_area)) {
            $this->kode_area = static::generateKodeArea((string) $this->name, $this->exists ? (int) $this->id : null);
            $this->saveQuietly();
        }

        return (string) $this->kode_area;
    }

    /**
     * Buat singkatan area 3 huruf yang unik dari nama cabang.
     */
    public static function generateKodeArea(string $name, ?int $ignoreId = null): string
    {
        $base = static::baseKodeArea($name);

        $taken = static::withTrashed()
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->whereNotNull('kode_area')
            ->pluck('kode_area')
            ->map(fn ($code) => strtoupper((string) $code))
            ->flip();

        if (! $taken->has($base)) {
            return $base;
        }

        // Bentrok: ganti huruf terakhir dengan huruf lain (huruf dari nama dulu, lalu A-Z).
        $nameLetters = array_values(array_unique(str_split(static::lettersOnly($name))));
        $candidates = array_values(array_unique(array_merge($nameLetters, range('A', 'Z'))));

        foreach ([2, 1] as $position) {
            foreach ($candidates as $letter) {
                $code = $base;
                $code[$position] = $letter;
                if (! $taken->has($code)) {
                    return $code;
                }
            }
        }

        // Praktis tidak mungkin: seluruh kombinasi dua huruf terakhir terpakai.
        foreach (range('A', 'Z') as $first) {
            foreach (range('A', 'Z') as $second) {
                foreach (range('A', 'Z') as $third) {
                    if (! $taken->has($first.$second.$third)) {
                        return $first.$second.$third;
                    }
                }
            }
        }

        return $base;
    }

    /**
     * Singkatan sebelum dicek keunikannya.
     */
    public static function baseKodeArea(string $name): string
    {
        $ascii = strtoupper((string) \Illuminate\Support\Str::ascii($name));
        $words = preg_split('/[^A-Z]+/', $ascii, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $words = array_values(array_filter($words, fn ($word) => ! in_array($word, self::AREA_IGNORED_WORDS, true)));

        if ($words === []) {
            return 'CBG';
        }

        foreach ($words as $word) {
            if (isset(self::AREA_ABBREVIATIONS[$word])) {
                return self::AREA_ABBREVIATIONS[$word];
            }
        }

        if (count($words) === 1) {
            $word = $words[0];
            $code = $word[0];
            // Huruf pertama + konsonan berikutnya.
            foreach (str_split(substr($word, 1)) as $letter) {
                if (strlen($code) >= 3) {
                    break;
                }
                if (! in_array($letter, ['A', 'I', 'U', 'E', 'O'], true)) {
                    $code .= $letter;
                }
            }
            // Konsonan kurang: lengkapi dengan huruf (vokal) berikutnya.
            foreach (str_split(substr($word, 1)) as $letter) {
                if (strlen($code) >= 3) {
                    break;
                }
                if (substr_count($code, $letter) < substr_count($word, $letter) && in_array($letter, ['A', 'I', 'U', 'E', 'O'], true)) {
                    $code .= $letter;
                }
            }

            return str_pad(substr($code, 0, 3), 3, 'X');
        }

        // Beberapa kata: gabungan huruf awal, lengkapi sampai 3 huruf.
        $code = '';
        foreach ($words as $word) {
            $code .= $word[0];
        }
        $code = substr($code, 0, 3);

        if (strlen($code) < 3) {
            foreach (str_split(substr($words[0], 1)) as $letter) {
                if (strlen($code) >= 3) {
                    break;
                }
                $code .= $letter;
            }
        }

        return str_pad(substr($code, 0, 3), 3, 'X');
    }

    protected static function lettersOnly(string $name): string
    {
        $ascii = strtoupper((string) \Illuminate\Support\Str::ascii($name));

        return preg_replace('/[^A-Z]/', '', $ascii) ?? '';
    }

    public function penjualan()
    {
        return $this->hasMany(Penjualan::class);
    }

    public function pembelian()
    {
        return $this->hasMany(Pembelian::class);
    }

    public function salesmen()
    {
        return $this->hasMany(Salesman::class);
    }

    public function ownerStocks()
    {
        return $this->hasMany(OwnerStock::class, 'owner_id');
    }

    public function ownerStockMovements()
    {
        return $this->hasMany(OwnerStockMovement::class, 'owner_id');
    }

    public function scopeBranches($query)
    {
        return $query->where('jenis_outlet', 'branch');
    }

    public function scopeShops($query)
    {
        return $query->where('jenis_outlet', 'toko');
    }

    public static function typeOptions(?string $currentType = null): array
    {
        $options = self::TYPE_OPTIONS;

        if ($currentType && ! array_key_exists($currentType, $options)) {
            $options = [
                $currentType => ucwords(str_replace(['-', '_'], ' ', $currentType)),
            ] + $options;
        }

        return $options;
    }

    public function getJenisOutletLabelAttribute(): string
    {
        $options = self::typeOptions($this->jenis_outlet);

        return $options[$this->jenis_outlet] ?? ucwords(str_replace(['-', '_'], ' ', (string) $this->jenis_outlet));
    }
}
