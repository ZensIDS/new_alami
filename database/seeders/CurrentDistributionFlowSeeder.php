<?php

namespace Database\Seeders;

use App\Models\Agent;
use App\Models\CustomerPo;
use App\Models\Kas;
use App\Models\Outlet;
use App\Models\Pembelian;
use App\Models\PembelianProduct;
use App\Models\PembelianTransaction;
use App\Models\Product;
use App\Models\RefundPembelian;
use App\Models\RefundPembelianItem;
use App\Models\Salesman;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Support\ProductUnitConverter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CurrentDistributionFlowSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CigaretteProductSeeder::class);

        User::updateOrCreate(
            ['email' => 'admin-gudang@alami.test'],
            [
                'name' => 'Admin Gudang ALAMI',
                'username' => 'admin-gudang@alami.test',
                'role' => 'admin-gudang',
                'status' => 'active',
                'alamat' => 'Gudang Utama ALAMI Yogyakarta',
                'no_telp' => '+628111000001',
                'password' => Hash::make('password'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'owner@alami.test'],
            [
                'name' => 'Owner ALAMI',
                'username' => 'owner@alami.test',
                'role' => 'owner',
                'status' => 'active',
                'alamat' => 'Yogyakarta',
                'no_telp' => '+628111000002',
                'password' => Hash::make('password'),
            ]
        );

        collect([
            [
                'name' => 'Cabang ALAMI AREA JOGJA KOTA',
                'alamat' => 'Jl. Malioboro No. 15, Yogyakarta',
                'desc' => 'Cabang distribusi area Jogja Kota',
                'leader' => [
                    'name' => 'Alfreda',
                    'username' => 'alfreda.branch@alami.test',
                    'email' => 'alfreda.branch@alami.test',
                    'no_telp' => '+628111000101',
                ],
                'sales' => ['Sales Jogja 1', 'Sales Jogja 2', 'Sales Jogja 3'],
                'canvas' => ['Canvas Jogja 1', 'Canvas Jogja 2'],
            ],
            [
                'name' => 'Cabang ALAMI AREA KULON PROGO',
                'alamat' => 'Jl. Wates KM 4, Kulon Progo',
                'desc' => 'Cabang distribusi area Kulon Progo',
                'leader' => [
                    'name' => 'Rina',
                    'username' => 'rina.branch@alami.test',
                    'email' => 'rina.branch@alami.test',
                    'no_telp' => '+628111000102',
                ],
                'sales' => ['Sales KP 1', 'Sales KP 2', 'Sales KP 3'],
                'canvas' => ['Canvas KP 1'],
            ],
        ])->map(function (array $branch, int $index) {
            $outlet = Outlet::updateOrCreate(
                ['name' => $branch['name']],
                [
                    'logo' => null,
                    'jenis_outlet' => 'branch',
                    'alamat' => $branch['alamat'],
                    'npwp' => null,
                    'slogan' => 'Distribusi resmi ALAMI',
                    'desc' => $branch['desc'],
                    'footer' => 'Gudang Utama ALAMI',
                ]
            );

            User::updateOrCreate(
                ['email' => $branch['leader']['email']],
                [
                    'name' => $branch['leader']['name'],
                    'username' => $branch['leader']['username'],
                    'role' => 'admin-cabang',
                    'status' => 'active',
                    'alamat' => $branch['alamat'],
                    'no_telp' => $branch['leader']['no_telp'],
                    'password' => Hash::make('password'),
                    'outlet_id' => $outlet->id,
                ]
            );

            Kas::updateOrCreate(
                ['outlet_id' => $outlet->id, 'name' => 'Kas '.$branch['name']],
                ['nominal' => 0]
            );

            // Sales motoris dan sales canvas sama-sama Salesman, dibedakan dari kolom type.
            $salesPeople = array_merge(
                array_map(fn ($name) => [$name, Salesman::TYPE_MOTORIS], $branch['sales']),
                array_map(fn ($name) => [$name, Salesman::TYPE_CANVAS], $branch['canvas'] ?? [])
            );

            foreach ($salesPeople as $salesIndex => [$salesName, $salesType]) {
                $salesPhone = '+628111200'.str_pad((string) (($index * 10) + $salesIndex + 1), 3, '0', STR_PAD_LEFT);
                $salesEmail = strtolower(str_replace(' ', '-', $salesName)).'@alami.test';
                $salesUser = User::updateOrCreate(
                    ['email' => $salesEmail],
                    [
                        'name' => $salesName,
                        'username' => $salesEmail,
                        'role' => 'sales',
                        'status' => 'active',
                        'alamat' => $branch['alamat'],
                        'no_telp' => $salesPhone,
                        'password' => Hash::make('password'),
                        'outlet_id' => $outlet->id,
                    ]
                );

                $salesman = Salesman::withTrashed()->where('user_id', $salesUser->id)->first();
                $salesAttributes = [
                    'type' => $salesType,
                    'name' => $salesName,
                    'alamat' => $branch['alamat'],
                    'no_telp' => $salesPhone,
                    'outlet_id' => $outlet->id,
                    'user_id' => $salesUser->id,
                ];

                if ($salesman) {
                    $salesman->update($salesAttributes);
                } else {
                    // Kode otomatis SingkatanArea_001, nomor urut gabungan motoris + canvas.
                    DB::transaction(function () use ($outlet, $salesAttributes) {
                        Salesman::create($salesAttributes + ['code' => Salesman::generateCode((int) $outlet->id)]);
                    });
                }
            }

            return $outlet;
        });

        collect([
            [
                'name' => 'Toko Sembako Malioboro',
                'alamat' => 'Jl. Sosrowijayan No. 10, Yogyakarta',
                'desc' => 'Customer/toko untuk simulasi penjualan cabang Jogja Kota',
            ],
            [
                'name' => 'Toko Retail Wates',
                'alamat' => 'Jl. Wates No. 21, Kulon Progo',
                'desc' => 'Customer/toko untuk simulasi penjualan cabang Kulon Progo',
            ],
        ])->each(function (array $shop) {
            Outlet::updateOrCreate(
                ['name' => $shop['name']],
                [
                    'logo' => null,
                    'jenis_outlet' => 'toko',
                    'alamat' => $shop['alamat'],
                    'npwp' => null,
                    'slogan' => 'Customer retail ALAMI',
                    'desc' => $shop['desc'],
                    'footer' => 'Terima kasih',
                ]
            );
        });

        collect([
            [
                'name' => 'PT Sumber Makmur',
                'company_name' => 'PT Sumber Makmur Distribusi',
                'address' => 'Jl. Malioboro No. 101, Yogyakarta',
                'phone' => '+622741110101',
                'email' => 'purchasing@sumbermakmur.test',
            ],
            [
                'name' => 'CV Retail Sejahtera',
                'company_name' => 'CV Retail Sejahtera',
                'address' => 'Jl. Solo KM 8, Yogyakarta',
                'phone' => '+622741110102',
                'email' => 'po@retailsejahtera.test',
            ],
            [
                'name' => 'Toko Mitra Distribusi',
                'company_name' => null,
                'address' => 'Jl. Wates KM 5, Kulon Progo',
                'phone' => '+628121110103',
                'email' => null,
            ],
        ])->each(function (array $customerPo) {
            CustomerPo::updateOrCreate(
                ['name' => $customerPo['name']],
                $customerPo
            );
        });

        $agents = [
            ['code' => 'AGN-001', 'name' => 'Superindo', 'alamat' => 'Jl. Magelang, Sleman', 'no_telp' => '+622740001001', 'termin_days' => 14, 'credit_limit' => 15000000],
            ['code' => 'AGN-002', 'name' => 'Alfamart Jogja 1', 'alamat' => 'Jl. Kaliurang KM 5, Yogyakarta', 'no_telp' => '+622740001002', 'termin_days' => 21, 'credit_limit' => 12500000],
            ['code' => 'AGN-003', 'name' => 'Indomaret Gejayan', 'alamat' => 'Jl. Gejayan No. 9, Sleman', 'no_telp' => '+622740001003', 'termin_days' => 21, 'credit_limit' => 12500000],
            ['code' => 'AGN-004', 'name' => 'Pamela', 'alamat' => 'Jl. Solo KM 7, Yogyakarta', 'no_telp' => '+622740001004', 'termin_days' => 30, 'credit_limit' => 10000000],
        ];

        foreach ($agents as $agent) {
            Agent::updateOrCreate(
                ['code' => $agent['code']],
                array_merge($agent, [
                    'desc' => 'Agen distribusi langsung dari gudang utama',
                    'is_active' => true,
                ])
            );
        }

        $supplier = Supplier::where('kode_supplier', 'S00001')->firstOrFail();
        $products = Product::whereIn('code', ['ALM-REG-12', 'ALM-MTH-12', 'ALM-SLM-16', 'ALM-BLD-20'])
            ->orderBy('code')
            ->get()
            ->keyBy('code');
        $converter = app(ProductUnitConverter::class);
        $demoBase = now()->startOfMonth()->addDay();
        $warehouseOrderCode = $supplier->previewPoCode($demoBase, null, 1);

        $warehouseOrder = Pembelian::updateOrCreate(
            ['code' => $warehouseOrderCode],
            [
                'code' => $warehouseOrderCode,
                'code_gr' => 'GR-ALAMI-00001',
                'customer_po' => 'PT Sumber Makmur',
                'supplier_id' => $supplier->id,
                'total' => 0,
                'is_published' => true,
                'owner_approval_status' => 'approved',
                'owner_approved_by' => null,
                'owner_approved_at' => $demoBase,
                'owner_approval_note' => 'Seeder baseline stock',
                'receipt_date' => $demoBase,
                'receipt_pic' => 'Gudang Utama',
                'receipt_status' => 'completed',
                'receipt_photo' => null,
            ]
        );

        $warehouseQuantities = [
            'ALM-BLD-20' => ['qty' => 2, 'unit' => 'Ball'],
            'ALM-MTH-12' => ['qty' => 3, 'unit' => 'Ball'],
            'ALM-REG-12' => ['qty' => 4, 'unit' => 'Ball'],
            'ALM-SLM-16' => ['qty' => 2, 'unit' => 'Ball'],
        ];

        $total = 0;

        foreach ($warehouseQuantities as $productCode => $seedQty) {
            $product = $products->get($productCode);
            if (! $product) {
                continue;
            }

            $qtyPack = $converter->normalize($product, $seedQty['qty'], $seedQty['unit']);
            $subtotal = $qtyPack * (int) $product->harga_beli;
            $total += $subtotal;

            PembelianProduct::updateOrCreate(
                ['pembelian_id' => $warehouseOrder->id, 'product_id' => $product->id],
                [
                    'harga_beli' => $product->harga_beli,
                    'qty' => $qtyPack,
                    'qty_diterima' => $qtyPack,
                    'subtotal' => $subtotal,
                    'expired_at' => null,
                    'serial_numbers' => null,
                ]
            );

            Stock::updateOrCreate(
                ['pembelian_id' => $warehouseOrder->id, 'product_id' => $product->id],
                [
                    'sku' => $product->code.'-BATCH-001',
                    'harga_beli' => $product->harga_beli,
                    'qty' => $qtyPack,
                    'subtotal' => $subtotal,
                    'expired_at' => null,
                    'location' => $product->lokasi,
                    'condition' => 'new',
                    'status' => 'available',
                ]
            );

            StockMovement::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'reference_type' => Pembelian::class,
                    'reference_id' => $warehouseOrder->id,
                    'type' => 'in',
                ],
                [
                    'user_id' => User::where('role', 'superadmin')->value('id'),
                    'qty_in' => $qtyPack,
                    'qty_out' => 0,
                    'balance' => $qtyPack,
                    'notes' => 'Seeder stok awal gudang utama untuk distribusi ALAMI',
                ]
            );
        }

        $warehouseOrder->update(['total' => $total]);

        PembelianTransaction::updateOrCreate(
            ['pembelian_id' => $warehouseOrder->id],
            [
                'payment_date' => null,
                'payment_method' => 'bank_transfer',
                'payment_reference' => 'SEED-'.$warehouseOrderCode,
                'amount' => 0,
                'payment_history' => [],
                'status' => 'unpaid',
                'bukti_transfer' => null,
                'notes' => 'Piutang pembelian awal supplier ALAMI',
            ]
        );

        $seedUserId = (int) (User::where('email', 'superadmin@mailinator.com')->value('id')
            ?: User::where('email', 'admin-gudang@alami.test')->value('id'));
        $this->seedAdditionalSupplierTransactions($products, $converter, $seedUserId, $demoBase);

        $this->call(WarehousePenjualanSeeder::class);
    }

    private function seedAdditionalSupplierTransactions($products, ProductUnitConverter $converter, int $operatorId, $demoBase): void
    {
        $purchaseDefinitions = [
            [
                'supplier_code' => 'S00001',
                'sequence' => 2,
                'days_offset' => 2,
                'products' => [
                    'ALM-REG-12' => ['qty' => 2, 'unit' => 'Ball'],
                    'ALM-MTH-12' => ['qty' => 1, 'unit' => 'Ball'],
                ],
            ],
            [
                'supplier_code' => 'S00002',
                'sequence' => 1,
                'days_offset' => 4,
                'products' => [
                    'ALM-SLM-16' => ['qty' => 2, 'unit' => 'Ball'],
                    'ALM-BLD-20' => ['qty' => 1, 'unit' => 'Ball'],
                ],
            ],
        ];

        foreach ($purchaseDefinitions as $definition) {
            $supplier = Supplier::where('kode_supplier', $definition['supplier_code'])->firstOrFail();
            $purchaseDate = $demoBase->copy()->addDays($definition['days_offset']);
            $purchaseCode = $supplier->previewPoCode($purchaseDate, null, $definition['sequence']);
            $goodsReceiptCode = 'GR-SEED-'.$definition['supplier_code'].'-'.$definition['sequence'];

            $purchase = Pembelian::withTrashed()->firstOrNew(['code' => $purchaseCode]);
            if ($purchase->trashed()) {
                $purchase->restore();
            }
            $purchase->fill([
                'supplier_id' => $supplier->id,
                'customer_po' => 'PT Sumber Makmur',
                'code_gr' => $goodsReceiptCode,
                'total' => 0,
                'is_published' => true,
                'owner_approval_status' => 'approved',
                'owner_approved_by' => $operatorId,
                'owner_approved_at' => $purchaseDate,
                'owner_approval_note' => 'Seeder transaksi supplier tambahan',
                'receipt_date' => $purchaseDate,
                'receipt_pic' => 'Gudang Utama',
                'receipt_status' => 'completed',
                'receipt_photo' => null,
            ]);
            $purchase->save();

            $total = 0;
            foreach ($definition['products'] as $productCode => $seedQty) {
                $product = $products->get($productCode);
                if (! $product) {
                    continue;
                }

                $qtyPack = $converter->normalize($product, $seedQty['qty'], $seedQty['unit']);
                $subtotal = $qtyPack * (int) $product->harga_beli;
                $total += $subtotal;

                PembelianProduct::updateOrCreate(
                    ['pembelian_id' => $purchase->id, 'product_id' => $product->id],
                    [
                        'harga_beli' => $product->harga_beli,
                        'qty' => $qtyPack,
                        'qty_diterima' => $qtyPack,
                        'subtotal' => $subtotal,
                        'expired_at' => null,
                        'serial_numbers' => null,
                    ]
                );

                $stock = Stock::withTrashed()->firstOrNew([
                    'pembelian_id' => $purchase->id,
                    'product_id' => $product->id,
                ]);
                if (! $stock->exists) {
                    $stock->fill([
                        'sku' => $product->code.'-BATCH-SEED-'.$definition['supplier_code'],
                        'harga_beli' => $product->harga_beli,
                        'qty' => $qtyPack,
                        'subtotal' => $subtotal,
                        'expired_at' => null,
                        'location' => $product->lokasi,
                        'condition' => 'new',
                        'status' => 'available',
                    ]);
                }
                if ($stock->trashed()) {
                    $stock->restore();
                }
                $stock->save();

                StockMovement::firstOrCreate(
                    [
                        'product_id' => $product->id,
                        'reference_type' => Pembelian::class,
                        'reference_id' => $purchase->id,
                        'type' => 'in',
                    ],
                    [
                        'user_id' => $operatorId,
                        'qty_in' => $qtyPack,
                        'qty_out' => 0,
                        'balance' => $stock->qty,
                        'notes' => "Seeder penerimaan tambahan supplier {$supplier->name}",
                    ]
                );
            }

            $purchase->update(['total' => $total]);
            PembelianTransaction::updateOrCreate(
                ['pembelian_id' => $purchase->id],
                [
                    'payment_date' => null,
                    'payment_method' => 'bank_transfer',
                    'payment_reference' => 'SEED-'.$purchaseCode,
                    'amount' => 0,
                    'payment_history' => [],
                    'status' => 'unpaid',
                    'bukti_transfer' => null,
                    'notes' => 'Piutang pembelian supplier tambahan',
                ]
            );
        }

        $returnDefinitions = [
            ['supplier_code' => 'S00001', 'sequence' => 2, 'product_code' => 'ALM-REG-12', 'code' => 'RTR-SEED-S00001-001'],
            ['supplier_code' => 'S00002', 'sequence' => 1, 'product_code' => 'ALM-SLM-16', 'code' => 'RTR-SEED-S00002-001'],
        ];

        foreach ($returnDefinitions as $definition) {
            if (RefundPembelian::withTrashed()->where('code', $definition['code'])->exists()) {
                continue;
            }

            $supplier = Supplier::where('kode_supplier', $definition['supplier_code'])->firstOrFail();
            $purchaseDate = $demoBase->copy()->addDays($definition['supplier_code'] === 'S00001' ? 2 : 4);
            $purchaseCode = $supplier->previewPoCode($purchaseDate, null, $definition['sequence']);
            $purchase = Pembelian::where('code', $purchaseCode)->firstOrFail();
            $product = $products->get($definition['product_code']);
            $stock = Stock::where('pembelian_id', $purchase->id)
                ->where('product_id', $product?->id)
                ->firstOrFail();
            $qty = 1;

            $refund = RefundPembelian::create([
                'code' => $definition['code'],
                'tanggal' => $demoBase->copy()->addDays(6),
                'type' => 'gudang_ke_supplier',
                'return_mode' => 'cash_refund',
                'status' => 'retur',
                'supplier_id' => $supplier->id,
                'user_id' => $operatorId,
                'total' => (int) $product->harga_beli * $qty,
            ]);

            $stock->decrement('qty', $qty);
            RefundPembelianItem::create([
                'refund_pembelian_id' => $refund->id,
                'product_id' => $product->id,
                'stock_id' => $stock->id,
                'sku' => $stock->sku,
                'qty' => $qty,
                'harga' => $product->harga_beli,
                'alasan' => 'Kemasan rusak saat pemeriksaan gudang',
                'resolution' => null,
            ]);
            StockMovement::create([
                'product_id' => $product->id,
                'user_id' => $operatorId,
                'type' => 'out',
                'reference_type' => RefundPembelian::class,
                'reference_id' => $refund->id,
                'qty_in' => 0,
                'qty_out' => $qty,
                'balance' => $stock->qty,
                'notes' => "Seeder retur supplier {$supplier->name}",
            ]);
        }
    }
}
