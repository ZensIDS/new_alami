<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AgentController;
use App\Http\Controllers\AccountingAccountController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\BranchStockController;
use App\Http\Controllers\CanvasController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CartUserController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerPoController;
use App\Http\Controllers\SalesCustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KasController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\OutletController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\PembelianController;
use App\Http\Controllers\PengeluaranController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductMinimumAdjustmentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\RefundPembelianController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SalesmanController;
use App\Http\Controllers\SliderController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

// The PWA package registers an offline page route. Offline navigation is
// handled by the authenticated service worker cache instead, so never expose
// the package's offline Blade page as an application route.
Route::get('/offline', function () {
    abort(404);
})->name('pwa.offline.disabled');

Route::get('/', function () {
    return redirect('/dashboard');
});

Route::middleware(['role:po|finance|leader-cabang|admin-gudang|admin-cabang|staff-outlet|owner|sales|superadmin'])->group(function () {
    // Queued browser writes must get the current session token at replay time.
    // This endpoint deliberately remains uncached and is protected by the
    // authenticated role group above.
    Route::get('/offline/csrf-token', function () {
        return response()
            ->json(['token' => csrf_token()])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    })->name('offline.csrf-token');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/setting', [DashboardController::class, 'setting'])->name('setting');
    Route::get('/setting/media/{type}', [DashboardController::class, 'settingMedia'])->name('setting.media');
    Route::post('/setting-store', [DashboardController::class, 'store'])->name('setting.store');
    Route::get('/get-customer/{penjualan_id}', [CustomerController::class, 'getCustomer'])->name('customer.get');
    Route::get('/get-penjualan/{outlet_id}', [PenjualanController::class, 'getPenjualan'])->name('penjualan.retail');
    Route::get('/penjualan-detail/{penjualan_id}/items', [PenjualanController::class, 'getItems'])->name('penjualan.items');
    Route::get('/get-pembelian/{outlet_id}', [PembelianController::class, 'getPembelian'])->name('pembelian.retail');
    Route::get('/pembelian-detail/{pembelian_id}/items', [PembelianController::class, 'getItems'])->name('pembelian.items');

    Route::get('/kasir', [UserController::class, 'kasir'])->name('kasir.index');
    Route::resource('/customer', CustomerController::class);
    Route::resource('/kas', KasController::class);
    Route::resource('/payment', PaymentMethodController::class);
    Route::post('/outlet/store-shop', [OutletController::class, 'storeShop'])->name('outlet.store-shop');
    Route::resource('/outlet', OutletController::class);
    Route::get('/outlet/{outlet_id}/kas', [OutletController::class, 'getKas'])->name('outlet.kas');
    Route::resource('/supplier', SupplierController::class);
    Route::get('/customer-po-options', [CustomerPoController::class, 'options'])->name('customer-po.options');
    Route::get('/pembelian/customer-po-options', [CustomerPoController::class, 'pembelianOptions'])->name('pembelian.customer-po-options');
    Route::resource('/customer-po', CustomerPoController::class)->except(['show']);
    Route::get('/customer-penjualan/options', [SalesCustomerController::class, 'options'])->name('customer-penjualan.options');
    Route::get('/customer-penjualan', [SalesCustomerController::class, 'index'])->name('customer-penjualan.index');
    Route::get('/customer-penjualan/create', [SalesCustomerController::class, 'create'])->name('customer-penjualan.create');
    Route::post('/customer-penjualan', [SalesCustomerController::class, 'store'])->name('customer-penjualan.store');
    Route::get('/customer-penjualan/{type}/{id}/edit', [SalesCustomerController::class, 'edit'])->name('customer-penjualan.edit');
    Route::put('/customer-penjualan/{type}/{id}', [SalesCustomerController::class, 'update'])->name('customer-penjualan.update');
    Route::delete('/customer-penjualan/{type}/{id}', [SalesCustomerController::class, 'destroy'])->name('customer-penjualan.destroy');
    Route::get('/supplier/{supplier}/next-po-code', [SupplierController::class, 'nextPoCode'])->name('supplier.next-po-code');
    Route::get('/supplier/{supplier}/po-template/download', [SupplierController::class, 'downloadPoTemplate'])->name('supplier.po-template.download');
    Route::resource('/salesman', SalesmanController::class);
    Route::resource('/category', CategoryController::class);
    Route::get('/category-product', [CategoryController::class, 'indexProduct'])->name('category.product.index');
    Route::get('/category-product-create', [CategoryController::class, 'createProduct'])->name('category.product.create');
    Route::get('/category-product/{category}/edit', [CategoryController::class, 'editProduct'])->name('category.product.edit');

    // Route::get('/category-pengeluaran', [CategoryController::class, 'indexPengeluaran'])->name('category.pengeluaran.index');
    // Route::get('/category-pengeluaran-create', [CategoryController::class, 'createPengeluaran'])->name('category.pengeluaran.create');
    // Route::get('/category-pengeluaran/{category}/edit', [CategoryController::class, 'editPengeluaran'])->name('category.pengeluaran.edit');
    Route::post('/product/minimum-adjustment', [ProductMinimumAdjustmentController::class, 'store'])
        ->name('product.minimum-adjustment.store');
    Route::resource('/product', ProductController::class);

    Route::resource('/stock', StockController::class);
    Route::resource('/voucher', VoucherController::class);
    Route::resource('/slider', SliderController::class);

    Route::resource('/pengeluaran', PengeluaranController::class);
    Route::get('/pembelian/cek-stok-produk', [PembelianController::class, 'getAllProducts'])->name('pembelian.all-products');
    Route::get('/pembelian/next-code/{supplier}', [PembelianController::class, 'nextCode'])->name('pembelian.next-code');
    Route::resource('/pembelian', PembelianController::class);
    Route::post('/pembelian/{pembelian}/owner-approve', [PembelianController::class, 'approveOwner'])->name('pembelian.owner-approve');
    Route::post('/pembelian/{pembelian}/owner-reject', [PembelianController::class, 'rejectOwner'])->name('pembelian.owner-reject');
    Route::get('/pembelian/{pembelian}/pembayaran/edit', [PembelianController::class, 'editPembayaran'])->name('pembelian.pembayaran.edit');
    Route::put('/pembelian/{pembelian}/pembayaran', [PembelianController::class, 'updatePembayaran'])->name('pembelian.pembayaran.update');
    Route::delete('/pembelian/{pembelian}/pembayaran/{index}', [PembelianController::class, 'cancelPembayaran'])->name('pembelian.pembayaran.cancel');
    // Route::post('/pembelian/{pembelian}/publish', [PembelianController::class, 'publish'])->name('pembelian.publish');
    Route::get('/pembelian/{pembelian}/publish', [PembelianController::class, 'publish'])->name('pembelian.publish');

    Route::get('/penerimaan', [PembelianController::class, 'penerimaanIndex'])->name('penerimaan.index');
    Route::get('/pembelian/{pembelian}/penerimaan', [PembelianController::class, 'penerimaan'])->name('pembelian.penerimaan');
    Route::post('/pembelian/{pembelian}/penerimaan', [PembelianController::class, 'storePenerimaan'])->name('pembelian.store-penerimaan');
    Route::post('/pembelian/{pembelian}/update-penerimaan', [PembelianController::class, 'updatePenerimaan'])->name('pembelian.update-penerimaan');

    Route::get('/pembelian/{id}/destroy', [PembelianController::class, 'stockDestroy'])->name('pembelian.stock.destroy');
    Route::get('/supplier/{supplier}/products', [App\Http\Controllers\PembelianController::class, 'getProductsBySupplier'])->name('supplier.products');

    Route::post('/refund/{refund}/approve', [RefundController::class, 'approve'])->name('refund.approve');
    Route::post('/refund/{refund}/reject', [RefundController::class, 'reject'])->name('refund.reject');
    Route::resource('/refund', RefundController::class);
    Route::get('/refund-preview/latest-invoice', [RefundController::class, 'latestInvoicePreview'])->name('refund.latest-invoice');
    Route::get('/refund-preview/last-price', [RefundController::class, 'lastReturnPrice'])->name('refund.last-price');

    // AJAX helpers for retur — must be BEFORE the resource
    Route::get('/retur/supplier/{supplier}/products', [RefundPembelianController::class, 'getSupplierProducts'])->name('retur.supplier.products');
    Route::get('/retur/outlet/{outlet}/products', [RefundPembelianController::class, 'getOutletProducts'])->name('retur.outlet.products');

    // Terima retur (penerimaan barang retur dari supplier)
    Route::get('/refundPembelian/{refundPembelian}/terima', [RefundPembelianController::class, 'terimaForm'])->name('refundPembelian.terima.form');
    Route::post('/refundPembelian/{refundPembelian}/terima', [RefundPembelianController::class, 'terima'])->name('refundPembelian.terima');

    Route::resource('/refundPembelian', RefundPembelianController::class);

    Route::get('/penjualan', [PenjualanController::class, 'index'])->name('penjualan.index');
    Route::get('/penjualan/cabang', [PenjualanController::class, 'branchIndex'])->name('penjualan.branch-index');
    Route::get('/penjualan/last-price', [PenjualanController::class, 'lastPrice'])->name('penjualan.last-price');
    Route::get('/penjualan/old-debt', [PenjualanController::class, 'oldDebt'])->name('penjualan.old-debt');
    Route::get('/penjualan/create', [PenjualanController::class, 'create'])->name('penjualan.create');
    Route::post('/penjualan/warehouse', [PenjualanController::class, 'storeWarehouseSale'])->name('penjualan.store');
    Route::get('/penjualan/{penjualan}/edit', [PenjualanController::class, 'edit'])->name('penjualan.edit');
    Route::put('/penjualan/{penjualan}', [PenjualanController::class, 'updateWarehouseSale'])->name('penjualan.update');
    Route::get('/penjualan/{penjualan}/pembayaran/edit', [PenjualanController::class, 'editPembayaran'])->name('penjualan.pembayaran.edit');
    Route::put('/penjualan/{penjualan}/pembayaran', [PenjualanController::class, 'updatePembayaran'])->name('penjualan.pembayaran.update');
    Route::delete('/penjualan/{penjualan}/pembayaran/{index}', [PenjualanController::class, 'cancelPembayaran'])->name('penjualan.pembayaran.cancel');
    Route::get('/penjualan/{penjualan}', [PenjualanController::class, 'show'])->name('penjualan.show');
    Route::delete('/penjualan/{penjualan}', [PenjualanController::class, 'destroy'])->name('penjualan.destroy');

    Route::get('/branch-stock', [BranchStockController::class, 'index'])->name('branch-stock.index');
    Route::get('/branch-stock/kartu', [BranchStockController::class, 'kartu'])->name('branch-stock.kartu');
    Route::get('/branch-stock/kartu/data', [BranchStockController::class, 'getKartuData'])->name('branch-stock.kartu.data');
    Route::get('/branch-stock/opname', [BranchStockController::class, 'opname'])->name('branch-stock.opname');
    Route::get('/branch-stock/opname/data', [BranchStockController::class, 'getOpnameData'])->name('branch-stock.opname.data');
    Route::post('/branch-stock/opname/save', [BranchStockController::class, 'saveOpname'])->name('branch-stock.opname.save');

    // Route::resource('/cart', CartController::class);
    // Route::post('/cart-change-qty', [CartController::class, 'changeQty']);
    // Route::post('/cart/remove-serial', [CartController::class, 'removeSerial']);
    // Route::delete('/cart-empty', [CartController::class, 'empty']);
    // Route::get('/wishlist-pos/{outlet_id}', [CartController::class, 'getWishlist']);
    // Route::post('/wishlist-pos', [CartController::class, 'addToWishlist']);
    // Route::post('/wishlist/move-to-cart', [CartController::class, 'moveToCart']);

    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::post('/laporan/templates', [LaporanController::class, 'updateTemplates'])->name('laporan.templates.update');
    Route::get('/laporan/templates/{type}/download', [LaporanController::class, 'downloadTemplate'])->name('laporan.templates.download');
    // Route::get('/laporan/pembelian', [LaporanController::class, 'exportPembelian'])->name('laporan.pembelian');
    Route::get('/laporan/pembelian/{id?}', [LaporanController::class, 'exportPembelian'])->name('laporan.pembelian');
    Route::get('/laporan/pembelian-bulk', [LaporanController::class, 'exportPembelianBulk'])->name('laporan.pembelian.bulk');
    Route::get('/laporan/pembelian/{pembelian}/docx', [LaporanController::class, 'exportPembelianDocx'])->name('laporan.pembelian.docx');
    Route::get('/laporan/penjualan/{penjualan}/invoice', [LaporanController::class, 'exportPenjualanInvoice'])->name('laporan.penjualan.invoice');
    Route::get('/laporan/penjualan/{penjualan}/nota', [LaporanController::class, 'printPenjualanNota'])->name('laporan.penjualan.nota');
    Route::get('/laporan/penjualan/{penjualan}/surat-jalan', [LaporanController::class, 'exportPenjualanSuratJalan'])->name('laporan.penjualan.surat-jalan');
    Route::get('/laporan/pickinglist/{id?}', [LaporanController::class, 'exportPickingList'])->name('laporan.pickinglist');
    Route::get('/laporan/request-order/{id?}', [LaporanController::class, 'exportRequestOrder'])->name('laporan.request-order');
    Route::get('/laporan/delivery-order/{id?}', [LaporanController::class, 'exportDeliveryOrder'])->name('laporan.delivery-order');
    Route::get('/laporan/kartu-stok/{id?}', [LaporanController::class, 'exportKartuStok'])->name('laporan.kartu-stok');
    Route::get('/laporan/stock-opname', [LaporanController::class, 'exportStockOpname'])->name('laporan.stock-opname');
    Route::get('/laporan/penerimaan/{pembelian}/{type?}', [LaporanController::class, 'exportPenerimaan'])->name('laporan.penerimaan');

    Route::get('/laporan/pembelian-supplier', [LaporanController::class, 'exportPembelianSupplier'])->name('laporan.pembelian-supplier');
    Route::get('/laporan/penjualan', [LaporanController::class, 'exportPenjualan'])->name('laporan.penjualan');
    Route::get('/laporan/penjualan-pusat-cabang', [LaporanController::class, 'exportPenjualanPusatCabang'])->name('laporan.penjualan.pusat-cabang');
    Route::get('/laporan/piutang', [LaporanController::class, 'exportPiutang'])->name('laporan.piutang');
    Route::get('/laporan/pembayaran', [LaporanController::class, 'exportPembayaran'])->name('laporan.pembayaran');
    Route::get('/laporan/penjualan-kasir', [LaporanController::class, 'exportPenjualanKasir'])->name('laporan.penjualan-kasir');
    Route::get('/laporan/penjualan-supplier', [LaporanController::class, 'exportPenjualanSupplier'])->name('laporan.penjualan-supplier');
    Route::get('/laporan/stock', [LaporanController::class, 'exportStock'])->name('laporan.stock');
    Route::get('/laporan/stock/pdf', [LaporanController::class, 'exportStockPdf'])->name('laporan.stock.pdf');
    Route::get('/laporan/pengeluaran', [LaporanController::class, 'exportPengeluaran'])->name('laporan.pengeluaran');
    Route::get('/laporan/labarugi', [LaporanController::class, 'exportLabaRugi'])->name('laporan.labarugi');

    // -------------------------------------------------------------------------------------------------------------------------------------
    // Akuntansi: chart of accounts, jurnal umum, buku besar, laba rugi, neraca
    Route::middleware(['role:po|finance|owner|superadmin|admin-gudang'])->prefix('akuntansi')->name('accounting.')->group(function () {
        Route::get('/', [FinancialReportController::class, 'index'])->name('index');
        Route::resource('akun', AccountingAccountController::class)->names('accounts')->parameters(['akun' => 'account'])->except(['show', 'create', 'edit']);
        Route::resource('jurnal', JournalController::class)->names('journals')->parameters(['jurnal' => 'journal']);
        Route::get('buku-besar', [FinancialReportController::class, 'ledger'])->name('ledger');
        Route::get('buku-besar/export', [FinancialReportController::class, 'exportLedger'])->name('ledger.export');
        Route::get('laba-rugi', [FinancialReportController::class, 'profitLoss'])->name('profit-loss');
        Route::get('laba-rugi/export', [FinancialReportController::class, 'exportProfitLoss'])->name('profit-loss.export');
        Route::get('neraca', [FinancialReportController::class, 'balanceSheet'])->name('balance-sheet');
        Route::get('neraca/export', [FinancialReportController::class, 'exportBalanceSheet'])->name('balance-sheet.export');
        Route::get('jurnal-umum', [FinancialReportController::class, 'generalJournal'])->name('general-journal');
        Route::get('jurnal-umum/export', [FinancialReportController::class, 'exportGeneralJournal'])->name('general-journal.export');
        Route::post('sinkronisasi', [FinancialReportController::class, 'sync'])->name('sync');
    });

    // Request Orders
    Route::resource('request-orders', App\Http\Controllers\RequestOrderController::class);
    Route::post('request-orders/{requestOrder}/update-stocks', [App\Http\Controllers\RequestOrderController::class, 'updateStocks'])->name('request-orders.update-stocks');
    Route::get('request-orders/{requestOrder}/verify', [App\Http\Controllers\RequestOrderController::class, 'verify'])->name('request-orders.verify');
    Route::post('request-orders/{requestOrder}/verify', [App\Http\Controllers\RequestOrderController::class, 'processVerification'])->name('request-orders.process-verification');

    // Picking Lists
    Route::resource('picking-lists', App\Http\Controllers\PickingListController::class);
    Route::post('request-orders/{requestOrder}/generate-picking', [App\Http\Controllers\PickingListController::class, 'generate'])->name('picking-lists.generate');
    Route::post('picking-lists/{pickingList}/start', [App\Http\Controllers\PickingListController::class, 'startPicking'])->name('picking-lists.start');
    Route::get('picking-lists/{pickingList}/pick', [App\Http\Controllers\PickingListController::class, 'pick'])->name('picking-lists.pick');
    Route::patch('picking-list-items/{item}', [App\Http\Controllers\PickingListController::class, 'updateItem'])->name('picking-list-items.update');
    Route::post('picking-lists/{pickingList}/complete', [App\Http\Controllers\PickingListController::class, 'complete'])->name('picking-lists.complete');
    Route::post('picking-lists/{pickingList}/bulk-update', [App\Http\Controllers\PickingListController::class, 'bulkUpdate'])->name('picking-lists.bulk-update');
    Route::patch('picking-lists/{pickingList}/picker-name', [App\Http\Controllers\PickingListController::class, 'updatePickerName'])->name('picking-lists.update-picker-name');

    // Delivery Orders
    Route::resource('delivery-orders', App\Http\Controllers\DeliveryOrderController::class);
    Route::post('picking-lists/{pickingList}/generate-do', [App\Http\Controllers\DeliveryOrderController::class, 'generate'])->name('delivery-orders.generate');
    Route::post('delivery-orders/{deliveryOrder}/send', [App\Http\Controllers\DeliveryOrderController::class, 'send'])->name('delivery-orders.send');
    Route::post('delivery-orders/{deliveryOrder}/receive', [App\Http\Controllers\DeliveryOrderController::class, 'receive'])->name('delivery-orders.receive');

    // Owner Stocks
    Route::get('owner-stocks', [App\Http\Controllers\OwnerStockController::class, 'index'])->name('owner-stocks.index');
    Route::get('owner-stocks/{owner}', [App\Http\Controllers\OwnerStockController::class, 'show'])->name('owner-stocks.show');

    // Stock Movements
    // Route::get('stock-movements', [App\Http\Controllers\StockMovementController::class, 'index'])->name('stock-movements.index');
    // Route::get('stock-movements/product/{product}', [App\Http\Controllers\StockMovementController::class, 'byProduct'])->name('stock-movements.by-product');

    Route::get('/product/{product}/price-history', [App\Http\Controllers\ProductController::class, 'priceHistory'])->name('product.price-history');
    Route::get('/stock/{stock}/history', [App\Http\Controllers\StockController::class, 'history'])->name('stock.history');
    Route::get('/product/{productId}/history', [StockController::class, 'history'])->name('stock.product-history');

    //Stock Kartu
    Route::get('/stock-kartu', [App\Http\Controllers\StockController::class, 'kartu'])->name('stock.kartu');
    Route::get('/stock/kartu/data', [App\Http\Controllers\StockController::class, 'getKartuData'])->name('stock.kartu.data');

    //Stock Opname
    Route::get('/stock-opname', [App\Http\Controllers\StockController::class, 'opname'])->name('stock.opname');
    Route::get('/stock-opname/data', [App\Http\Controllers\StockController::class, 'getOpnameData'])->name('stock.opname.data');
    Route::post('/stock-opname/save', [App\Http\Controllers\StockController::class, 'saveOpname'])->name('stock.opname.save');
    Route::get('/stock-opname/export-template', [App\Http\Controllers\StockController::class, 'exportOpnameTemplate'])->name('stock.opname.export-template');


    // Supplier
    Route::get('suppliers/export', [SupplierController::class, 'export'])->name('supplier.export');
    Route::get('suppliers/export-template', [SupplierController::class, 'exportTemplate'])->name('supplier.export.template');
    Route::post('suppliers/import', [SupplierController::class, 'import'])->name('supplier.import');

    // Category
    Route::get('categories/product/export', [CategoryController::class, 'exportProduct'])->name('category.product.export');
    Route::get('categories/pengeluaran/export', [CategoryController::class, 'exportPengeluaran'])->name('category.pengeluaran.export');
    Route::get('categories/export-template', [CategoryController::class, 'exportTemplate'])->name('category.export.template');
    Route::post('categories/import', [CategoryController::class, 'import'])->name('category.import');

    // Product
    Route::get('products/export', [ProductController::class, 'export'])->name('product.export');
    Route::get('products/export-template', [ProductController::class, 'exportTemplate'])->name('product.export.template');
    Route::post('products/import', [ProductController::class, 'import'])->name('product.import');
    Route::get('products/import-statuses', [ProductController::class, 'importStatuses'])->name('product.import-statuses');
    Route::get('products/min-stock/export', [ProductController::class, 'exportMinStock'])->name('product.min-stock.export');
    Route::get('products/min-stock/export-template', [ProductController::class, 'exportMinStockTemplate'])->name('product.min-stock.export.template');
    Route::post('products/min-stock/import', [ProductController::class, 'importMinStock'])->name('product.min-stock.import');

    // -------------------------------------------------------------------------------------------------------------------------------------
    // Laporan² PDF & Excel
    Route::get('laporan/pdf/po', [LaporanController::class, 'pdfPO'])->name('laporan.pdf.po');
    Route::get('laporan/pdf/pr', [LaporanController::class, 'pdfPR'])->name('laporan.pdf.pr');
    Route::get('laporan/pdf/barang-masuk', [LaporanController::class, 'pdfBarangMasuk'])->name('laporan.pdf.barang-masuk');
    Route::get('laporan/pdf/barang-keluar', [LaporanController::class, 'pdfBarangKeluar'])->name('laporan.pdf.barang-keluar');
    Route::get('laporan/pdf/stok', [LaporanController::class, 'pdfStok'])->name('laporan.pdf.stok');
    Route::get('laporan/pdf/kartu-stok/{id}', [LaporanController::class, 'pdfKartuStok'])->name('laporan.pdf.kartu-stok');
    Route::get('laporan/pdf/penerimaan', [LaporanController::class, 'pdfPenerimaanBarang'])->name('laporan.pdf.penerimaan');
    Route::get('laporan/pdf/pengiriman', [LaporanController::class, 'pdfPengiriman'])->name('laporan.pdf.pengiriman');
    Route::get('laporan/pdf/picking', [LaporanController::class, 'pdfPicking'])->name('laporan.pdf.picking');
    Route::get('laporan/pdf/aktifitas', [LaporanController::class, 'pdfAktifitas'])->name('laporan.pdf.aktifitas');
    Route::get('laporan/pdf/pembelian', [LaporanController::class, 'pdfPembelianBarang'])->name('laporan.pdf.pembelian');
    Route::get('laporan/pdf/opname', [LaporanController::class, 'pdfOpname'])->name('laporan.pdf.opname');
    Route::get('laporan/pdf/pergerakan', [LaporanController::class, 'pdfPergerakan'])->name('laporan.pdf.pergerakan');

    // Laporan Excel (new)
    Route::get('laporan/export/po', [LaporanController::class, 'exportLaporanPO'])->name('laporan.export.po');
    Route::get('laporan/export/pr', [LaporanController::class, 'exportPR'])->name('laporan.export.pr');
    Route::get('laporan/export/barang-masuk', [LaporanController::class, 'exportBarangMasuk'])->name('laporan.export.barang-masuk');
    Route::get('laporan/export/barang-keluar', [LaporanController::class, 'exportBarangKeluar'])->name('laporan.export.barang-keluar');
    Route::get('laporan/export/penerimaan', [LaporanController::class, 'exportPenerimaanBarang'])->name('laporan.export.penerimaan');
    Route::get('laporan/export/pengiriman', [LaporanController::class, 'exportPengiriman'])->name('laporan.export.pengiriman');
    Route::get('laporan/export/picking', [LaporanController::class, 'exportPickingPacking'])->name('laporan.export.picking');
    Route::get('laporan/export/aktifitas', [LaporanController::class, 'exportAktifitas'])->name('laporan.export.aktifitas');
    Route::get('laporan/export/pembelian', [LaporanController::class, 'exportPembelianBarang'])->name('laporan.export.pembelian');
    Route::get('laporan/export/pergerakan', [LaporanController::class, 'exportPergerakan'])->name('laporan.export.pergerakan');

    Route::get('/laporan/retur-supplier', [LaporanController::class, 'exportReturSupplier'])->name('laporan.retur-supplier');
    Route::get('/laporan/retur-outlet', [LaporanController::class, 'exportReturOutlet'])->name('laporan.retur-outlet');

    // Retur single-document exports (xlsx + PDF)
    Route::get('/laporan/retur-pembelian/{refundPembelian}/export', [LaporanController::class, 'exportReturPembelianSingle'])->name('laporan.retur-pembelian.single');
    Route::get('/laporan/retur-outlet/{refundPembelian}/export', [LaporanController::class, 'exportReturOutletSingle'])->name('laporan.retur-outlet.single');
    Route::get('/laporan/pdf/retur-pembelian/{refundPembelian}', [LaporanController::class, 'pdfReturPembelianSingle'])->name('laporan.pdf.retur-pembelian-single');
    Route::get('/laporan/pdf/retur-outlet/{refundPembelian}', [LaporanController::class, 'pdfReturOutletSingle'])->name('laporan.pdf.retur-outlet-single');

    // Retur keseluruhan PDF
    Route::get('/laporan/pdf/retur-supplier', [LaporanController::class, 'pdfReturSupplier'])->name('laporan.pdf.retur-supplier');
    Route::get('/laporan/pdf/retur-outlet', [LaporanController::class, 'pdfReturOutlet'])->name('laporan.pdf.retur-outlet');
});

Route::middleware(['role:superadmin|po'])->group(function () {
    Route::resource('/agents', AgentController::class);
    Route::resource('/canvases', CanvasController::class);
    Route::resource('/branchs', BranchController::class);
});

Route::middleware(['role:superadmin'])->group(function () {
    Route::resource('/admin', AdminController::class);
});

// Route::get('/market/{category?}', [MarketplaceController::class, 'index'])->name('market.index');
// Route::get('/marketdetail/{id}', [MarketplaceController::class, 'show'])->name('market.show');
// Route::post('/marketstore', [MarketplaceController::class, 'store'])->name('market.store');

// Route::get('/cities', [MarketplaceController::class, 'cities']);
// Route::middleware(['role:customer'])->group(function () {
//     Route::post('/marketcoupon', [MarketplaceController::class, 'coupon'])->name('market.coupon');
//     Route::match(['get', 'post'], '/marketcheckout', [MarketplaceController::class, 'checkout'])->name('market.checkout');
//     Route::resource('/wishlist', WishlistController::class);
//     Route::get('/wishlist-move-to-cart', [WishlistController::class, 'moveToCart'])->name('wishlist.move-to-cart');
//     Route::post('/wishlist-remove', [WishlistController::class, 'remove'])->name('wishlist.remove');
//     Route::controller(CartUserController::class)->group(function () {
//         Route::get('marketcart', 'index')->name('marketcart.index');
//         Route::post('marketcart', 'addToCart')->name('marketcart.store');
//         Route::post('market-update-cart', 'updateCart')->name('marketcart.update');
//         Route::post('market-remove', 'removeCart')->name('marketcart.remove');
//         Route::post('market-clear', 'clearAllCart')->name('marketcart.clear');
//     });
//     Route::resource('/review', ReviewController::class);
// });

require __DIR__.'/auth.php';

//* Artisan Commands
Route::get('/optimize-clear', function () {
    Artisan::call('optimize:clear');

    return redirect('/login')->with(['success' => 'Optimization Berhasil']);
});

Route::get('/storage-link', function () {
    Artisan::call('storage:link');

    return redirect('/login')->with(['success' => 'Optimization Berhasil']);
});
