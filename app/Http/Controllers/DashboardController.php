<?php

namespace App\Http\Controllers;

use App\Models\DeliveryOrder;
use App\Models\Outlet;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\PenjualanItem;
use App\Models\RequestOrder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        if ($user->role === 'staff-outlet') {
            $requestOrdersBase = RequestOrder::where('owner_id', $user->outlet_id);

            return view('dashboard.index', [
                'isStaffOutletDashboard' => true,
                'outletRequestTotal' => (clone $requestOrdersBase)->count(),
                'outletRequestPending' => (clone $requestOrdersBase)->where('status', 'pending')->count(),
            ]);
        }

        $filters = $this->dashboardFilters($request, $user);

        // Stat cards
        $pendingOrdersCount = RequestOrder::where('status', 'pending')->count();
        $deliveredCount    = DeliveryOrder::where('status', 'delivered')->count();

        // Produk dengan penjualan terbanyak pada periode filter. Saat cabang dipilih
        // hanya penjualan cabang tersebut (penjualan gudang ke Agen / Toko tidak ikut).
        $salesTrendChart = PenjualanItem::selectRaw('product_id, SUM(qty) as total_qty')
            ->with('product:id,name,code')
            ->whereHas('penjualan', function ($query) use ($filters) {
                $this->applyOutletScope($query, $filters['outlet_id']);
                $query->whereDate('sale_date', '>=', $filters['from']->toDateString())
                    ->whereDate('sale_date', '<=', $filters['to']->toDateString());
            })
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->get();

        // 5 most recent request orders
        $recentOrders = RequestOrder::with(['owner:id,name'])
            ->latest()
            ->limit(5)
            ->get();

        $distributionDashboard = $this->distributionDashboardData($filters);

        if ($request->wantsJson()) {
            return response()->json([
                'bestBuyProducts'  => [],
                'bestBuySuppliers' => [],
                'salesGraph'       => [],
                'productGraph'     => [],
                'monthlyRevenue'   => [],
            ]);
        }

        return view('dashboard.index', [
            'isStaffOutletDashboard' => false,
            'pembelianTerkirim'  => Pembelian::where('is_published', true)->count(),
            // Stat cards
            'pendingOrdersCount' => $pendingOrdersCount,
            'deliveredCount'     => $deliveredCount,
            // Charts
            'salesTrendChart'    => $salesTrendChart,
            // Tables
            'recentOrders'       => $recentOrders,
            // Existing widgets
            'distributionDashboard' => $distributionDashboard,
            // Filter dashboard
            'dashboardFilters' => [
                'outlet_id' => $filters['outlet_id'],
                'date_from' => $filters['from']->toDateString(),
                'date_to' => $filters['to']->toDateString(),
                'branch_locked' => $filters['branch_locked'],
            ],
            'branchOptions' => Outlet::branches()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Filter dashboard: cabang (default semua) dan rentang tanggal (default bulan berjalan).
     * User cabang selalu dibatasi ke cabangnya sendiri.
     */
    private function dashboardFilters(Request $request, $user): array
    {
        $branchLocked = $user->isBranchScoped();
        $outletId = null;

        if ($branchLocked) {
            $outletId = $user->branchId();
        } elseif ($request->filled('outlet_id')) {
            $candidate = (int) $request->input('outlet_id');
            $outletId = Outlet::branches()->whereKey($candidate)->exists() ? $candidate : null;
        }

        $from = $this->parseDate($request->input('date_from')) ?? now()->startOfMonth();
        $to = $this->parseDate($request->input('date_to')) ?? now()->endOfMonth();

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy(), $from->copy()];
        }

        return [
            'outlet_id' => $outletId,
            'from' => $from->startOfDay(),
            'to' => $to->endOfDay(),
            'branch_locked' => $branchLocked,
        ];
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Batasi penjualan ke satu cabang: penjualan cabang (oleh sales motoris / canvas)
     * dan penjualan gudang ke cabang tersebut. Penjualan gudang ke Agen / User
     * dan Toko hanya muncul pada pilihan "Semua cabang".
     */
    private function applyOutletScope($query, ?int $outletId): void
    {
        if ($outletId === null) {
            return;
        }

        $query->where(function ($scope) use ($outletId) {
            $scope->where(function ($branch) use ($outletId) {
                $branch->where('sale_channel', 'branch')->where('outlet_id', $outletId);
            })->orWhere(function ($warehouse) use ($outletId) {
                $warehouse->where('sale_channel', 'warehouse')
                    ->where('buyer_type', 'outlet')
                    ->where('buyer_id', $outletId);
            });
        });
    }

    /**
     * Ringkasan distribusi untuk kartu dan grafik dashboard.
     *
     * - Penjualan dan pembayaran dihitung pada rentang tanggal filter.
     * - Piutang adalah posisi sampai tanggal akhir filter: seluruh tagihan sejak
     *   awal (termasuk sebelum tanggal awal) dikurangi pembayaran sampai tanggal akhir.
     * - Agen / User dan Cabang dikelompokkan dari jenis pembeli; Sales Motoris dan
     *   Sales Canvas dari jenis salesman.
     */
    private function distributionDashboardData(array $filters): array
    {
        /** @var Carbon $from */
        $from = $filters['from'];
        /** @var Carbon $to */
        $to = $filters['to'];

        $sales = Penjualan::with(['paymentTransaction', 'salesman:id,type'])
            ->whereDate('sale_date', '<=', $to->toDateString())
            ->when($filters['outlet_id'] !== null, fn ($query) => $this->applyOutletScope($query, $filters['outlet_id']))
            ->get();

        $buckets = $this->chartBuckets($from, $to);
        $bucketCount = count($buckets['labels']);

        $groups = [
            // Sales Canvas dan Sales Motoris sama-sama menjual lewat salesman; dibedakan dari jenisnya.
            'canvas' => fn ($sale) => $sale->salesman_id && $sale->salesman?->type === 'canvas',
            'agent' => fn ($sale) => $sale->buyer_type === 'agent',
            'branch' => fn ($sale) => $sale->buyer_type === 'outlet',
            'sales' => fn ($sale) => $sale->salesman_id && $sale->salesman?->type !== 'canvas',
        ];

        $cards = [];
        $charts = [];
        foreach (array_keys($groups) as $key) {
            $cards[$key] = ['sales' => 0, 'payments' => 0, 'receivable' => 0];
            $charts[$key] = [
                'sales' => array_fill(0, $bucketCount, 0),
                'payments' => array_fill(0, $bucketCount, 0),
            ];
        }

        foreach ($sales as $sale) {
            $total = (int) ($sale->total ?? 0);
            $saleDate = $sale->sale_date;
            $saleInRange = $saleDate && $saleDate->betweenIncluded($from, $to);
            $entries = $this->paymentEntries($sale);

            $paidUntilEnd = 0;
            foreach ($entries as [$paymentDate, $amount]) {
                if ($paymentDate->lte($to)) {
                    $paidUntilEnd += $amount;
                }
            }
            if ($entries === [] && $sale->payment_status === 'paid') {
                $paidUntilEnd = $total;
            }
            $receivable = max(0, $total - $paidUntilEnd);

            foreach ($groups as $key => $matches) {
                if (! $matches($sale)) {
                    continue;
                }

                $cards[$key]['receivable'] += $receivable;

                if ($saleInRange) {
                    $cards[$key]['sales'] += $total;
                    $index = $this->bucketIndex($buckets, $saleDate);
                    if ($index !== null) {
                        $charts[$key]['sales'][$index] += $total;
                    }
                }

                foreach ($entries as [$paymentDate, $amount]) {
                    if (! $paymentDate->betweenIncluded($from, $to)) {
                        continue;
                    }
                    $cards[$key]['payments'] += (int) $amount;
                    $index = $this->bucketIndex($buckets, $paymentDate);
                    if ($index !== null) {
                        $charts[$key]['payments'][$index] += (int) $amount;
                    }
                }
            }
        }

        return [
            'cards' => $cards,
            'charts' => $charts,
            'labels' => $buckets['labels'],
            'bucketMode' => $buckets['mode'],
        ];
    }

    /**
     * Pembayaran sebuah penjualan sebagai daftar [tanggal, nominal].
     * Memakai riwayat pembayaran; jika kosong, memakai transaksi pembayaran.
     *
     * @return array<int, array{0: Carbon, 1: float}>
     */
    private function paymentEntries(Penjualan $sale): array
    {
        $transaction = $sale->paymentTransaction;
        if (! $transaction) {
            return [];
        }

        $entries = [];
        foreach ((array) ($transaction->payment_history ?? []) as $history) {
            $amount = (float) ($history['amount'] ?? 0);
            if ($amount <= 0) {
                continue;
            }

            try {
                $date = ! empty($history['payment_date'])
                    ? Carbon::parse($history['payment_date'])
                    : ($sale->sale_date ?? $transaction->payment_date ?? now());
            } catch (\Throwable) {
                $date = $sale->sale_date ?? now();
            }

            $entries[] = [$date, $amount];
        }

        if ($entries === [] && (float) $transaction->amount > 0) {
            $entries[] = [$transaction->payment_date ?? $sale->sale_date ?? now(), (float) $transaction->amount];
        }

        return $entries;
    }

    /**
     * Sumbu grafik: per hari untuk rentang sampai 62 hari, selain itu per bulan.
     */
    private function chartBuckets(Carbon $from, Carbon $to): array
    {
        $days = $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;

        if ($days <= 62) {
            $labels = [];
            for ($i = 0; $i < $days; $i++) {
                $labels[] = $from->copy()->addDays($i)->format('d M');
            }

            return ['mode' => 'day', 'from' => $from->copy()->startOfDay(), 'labels' => $labels, 'months' => []];
        }

        $labels = [];
        $months = [];
        $cursor = $from->copy()->startOfMonth();
        while ($cursor->lte($to)) {
            $months[$cursor->format('Y-m')] = count($labels);
            $labels[] = $cursor->format('M Y');
            $cursor->addMonth();
        }

        return ['mode' => 'month', 'from' => $from->copy()->startOfDay(), 'labels' => $labels, 'months' => $months];
    }

    private function bucketIndex(array $buckets, Carbon $date): ?int
    {
        if ($buckets['mode'] === 'day') {
            $index = $buckets['from']->diffInDays($date->copy()->startOfDay(), false);

            return $index >= 0 && $index < count($buckets['labels']) ? (int) $index : null;
        }

        return $buckets['months'][$date->format('Y-m')] ?? null;
    }

    public function setting()
    {
        $settings = $this->getSettingsData();

        return view('dashboard.setting', [
            'name'    => $settings['name'] ?? '',
            'email'   => $settings['email'] ?? '',
            'telp'    => $settings['telp'] ?? '',
            'address' => $settings['address'] ?? '',
            'website' => $settings['website'] ?? '',
            'logo'    => $settings['logo'] ?? '',
            'headOfficeSignature' => $settings['head_office_signature'] ?? '',
        ]);
    }

    public function settingMedia(string $type)
    {
        abort_unless(in_array($type, ['logo', 'signature'], true), 404);

        $settings = $this->getSettingsData();
        $path = $type === 'logo'
            ? ($settings['logo'] ?? null)
            : ($settings['head_office_signature'] ?? null);
        $storage = Storage::disk('public');

        abort_unless($path && $storage->exists($path), 404);

        return response()->file($storage->path($path), [
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function store(Request $request)
    {
        $settings = $this->getSettingsData();

        $this->validate($request, [
            'name'    => 'required',
            'email'   => 'required|email',
            'telp'    => 'required',
            'address' => 'required',
            'website' => 'nullable|url',
            'logo'    => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'head_office_signature' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ], [
            'logo.image' => 'File yang diunggah harus berupa gambar.',
            'logo.mimes' => 'Logo harus bertipe: jpeg, png, jpg, atau gif.',
            'logo.max'   => 'Ukuran logo maksimal 2 MB.',
        ]);

        $data = array_merge($settings, [
            'name'    => $request->name,
            'email'   => $request->email,
            'telp'    => $request->telp,
            'address' => $request->address,
            'website' => $request->website,
        ]);
        unset($data['po_template_docx'], $data['po_template_xlsx']);

        if ($request->hasFile('logo')) {
            $this->deletePublicFile($settings['logo'] ?? null);
            $path = $request->file('logo')->store('logos', 'public');
            $data['logo'] = $path;
        }

        if ($request->hasFile('head_office_signature')) {
            $this->deletePublicFile($settings['head_office_signature'] ?? null);
            $path = $request->file('head_office_signature')->store('signatures', 'public');
            $data['head_office_signature'] = $path;
        }

        Storage::disk('public')->put('settings.json', json_encode($data));

        return redirect(route('setting'))->with('toast_success', 'Berhasil Menyimpan Data!');
    }

    private function getSettingsData(): array
    {
        if (! Storage::disk('public')->exists('settings.json')) {
            return [];
        }

        return json_decode(Storage::disk('public')->get('settings.json'), true) ?? [];
    }

    private function deletePublicFile(?string $path): void
    {
        if (! $path) {
            return;
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
