# Todolist Revisi

Status: **Tahap 1–6 sudah dikerjakan (belum diuji di server/HP).** Dikerjakan per tahap setelah diminta. Setiap selesai tahap, yang dikirim hanya file yang berubah/baru beserta path-nya (bukan zip, bukan ditempel di chat).

Dasar analisis: `app/`, `database/`, `resources/`, `routes/`, `config/`, service worker, antrean offline, ikon, dan log. Belum ada yang dijalankan.

---

## Temuan penting

1. **Piutang dashboard sudah kumulatif.** Sudah sesuai permintaan, cukup dijaga saat filter ditambahkan.
2. **Aplikasi belum dipakai.** Tidak ada migrasi atau pengisian ulang data lama.
3. **Cabang untuk akuntansi baru sebagian tercatat.** Baru penjualan cabang, pembayarannya, dan jurnal manual.
4. **Belum ada kolom singkatan area** di cabang (`outlets`).
5. **Penyebab error 500 rekap stok:** template `rekap_stok_harian.xlsx` tidak ada, sedangkan `StockExport` memanggil `abort(500)` jika template tidak ditemukan. Error jenis ini tidak ditulis Laravel ke log, sehingga `laravel.log` tidak memuatnya.
6. **Antrean offline sudah menangkap semua form POST/PUT/DELETE dan AJAX jQuery**, tetapi penanda user belum dipasang.
7. **Penyebab offline tidak jalan:** `offline-queue.js` dan `serviceworker.js` butuh identitas user. Di `app/`, `resources/`, dan `routes/` yang dikirim tidak ada `<meta name="offline-user-scope">`, cookie `alami_pwa_user`, maupun pesan `set-user-cache`. Akibatnya:
   - data antre tidak pernah disinkronkan;
   - halaman tidak tersimpan di cache, sehingga tidak bisa dibuka saat offline.

---

## Tahap 0 — Kelengkapan file

Sudah lengkap. Template `rekap_stok_harian.xlsx` memang tidak ada, jadi rekap stok akan dibuat langsung dari kode.

## Tahap 1 — Rekap stok harian: error 500 dan format A4

- [x] Buat rekap stok langsung dari kode, tanpa template (menghilangkan error 500)
- [x] Susun ulang layout agar rapi di A4: ukuran kertas, orientasi, fit lebar 1 halaman, header berulang
  - Excel: tiap 4 produk = 1 sheet ("Rekap Stok 1", "Rekap Stok 2", ...), A4 landscape, fit 1 halaman lebar, baris header berulang; ringkasan stok di sheet terakhir ("Ringkasan Stok", A4 portrait)
- [ ] Uji: tanpa data, produk sedikit, produk banyak (perlu dijalankan di server; kode sudah menangani ketiganya)

**Keputusan:** A4 landscape, tersedia Excel dan PDF. Bentuk tabel tetap, maksimal 4 produk per halaman (lanjut ke halaman berikutnya, header dan nama customer PO diulang).

- [x] Tambah export PDF dan tombolnya (tombol "Export PDF" di Data Stok, route `laporan.stock.pdf`)

Path:
- `app/Exports/StockExport.php`
- `app/Http/Controllers/LaporanController.php` (`exportStock`)
- `resources/views/stocks/index.blade.php`
- `resources/views/exports/pdf/rekap-stok-harian.blade.php` (baru)
- `routes/web.php`

## Tahap 2 — "Agen" menjadi "Agen / User"

- [x] Ganti label di menu, halaman master, form penjualan, retur, laporan, dashboard, nota, dan export
  - Teks "Agen / Canvas" sementara menjadi "Agen / User / Canvas"; sudah dibersihkan di Tahap 3 (menjadi "Agen / User")
  - Nama sheet Excel "AGEN" menjadi "AGEN USER" (Excel melarang tanda `/` di nama sheet)
- [x] Nilai di database (`agent`) dan URL tetap

Path:
- `resources/views/layouts/sidebar.blade.php`
- `resources/views/agents/{index,create,edit}.blade.php`
- `resources/views/penjualan/partials/warehouse-form.blade.php`
- `resources/views/penjualan/nota.blade.php`
- `resources/views/refunds/{index.blade.php,partials/form.blade.php}`
- `resources/views/laporan/index.blade.php`
- `resources/views/dashboard/index.blade.php`
- `app/Models/{Penjualan,Refund}.php`
- `app/Services/WarehousePenjualanManager.php`
- `app/Http/Controllers/{PenjualanController,RefundController}.php`
- `app/Http/Requests/WarehousePenjualanRequest.php`

## Tahap 3 — Canvas digabung ke Sales (perubahan terbesar)

**Keputusan:** canvas menjual dari stok cabang ke toko, sama persis dengan sales. Gudang tidak lagi menjual ke canvas. Field mengikuti sales (tanpa termin dan limit kredit).

**3A. Database**
- [x] Tambah `salesmans.type` (`motoris` / `canvas`)
- [x] Tambah `outlets.kode_area` (+ `outlets.sales_sequence` untuk nomor urut kode sales yang tidak dipakai ulang)
- [x] Hapus tabel `canvases` lewat migration baru, beserta model, controller, request, dan view-nya (migration: `2026_12_18_000001_merge_canvas_into_salesmans.php`)

**3B. Master Sales dan kode**
- [x] Pilihan jenis Sales Motoris / Sales Canvas, cabang wajib diisi
- [x] Singkatan area dibuat **otomatis** dari nama cabang saat disimpan (3 huruf, unik, tanpa input manual)
  - Kata "Cabang"/"Branch" diabaikan
  - Kota umum memakai daftar singkatan lazim (Surabaya = `SBY`, Jakarta = `JKT`, Bandung = `BDG`, Malang = `MLG`)
  - Di luar daftar: satu kata = huruf pertama + konsonan berikutnya; beberapa kata = gabungan huruf awal, dilengkapi sampai 3 huruf
  - Jika bentrok, huruf terakhir diganti huruf lain sampai unik
  - Setelah dibuat, singkatan tidak berubah walau nama cabang diganti, agar kode sales tetap konsisten
- [x] Kode otomatis `SingkatanArea_001`: area = cabang, nomor urut gabungan motoris dan canvas per cabang, nomor yang sudah dihapus tidak dipakai ulang
- [x] Akun login canvas sama seperti sales
- [x] Hapus menu dan route Canvas

**3C. Transaksi dan yang terkait**
- [x] Alur penjualan canvas disamakan dengan sales (sales canvas memakai alur penjualan cabang yang sama dengan motoris)
- [x] Hapus pilihan pembeli "Canvas" di penjualan gudang
- [x] Sesuaikan retur, piutang lama, laporan, export, dashboard, template dokumen, seeder
- [x] Bersihkan `canvas` dari pilihan jenis pembeli

Catatan Tahap 3:
- Kode area otomatis memakai daftar singkatan lazim; nama lain mengikuti aturan di atas (mis. "Cabang ALAMI AREA JOGJA KOTA" menjadi `AAJ`).
- Kode sales hanya dibuat ulang jika sales dipindah ke cabang lain; ganti jenis motoris/canvas tidak mengubah kode.
- File yang harus dihapus ada di `HAPUS.txt` dalam zip Tahap 3.

Path:
- `database/migrations/` (migration baru)
- `database/seeders/{CurrentDistributionFlowSeeder,WarehousePenjualanSeeder,CigaretteProductSeeder}.php`
- `app/Models/{Salesman,Outlet,Canvas,Penjualan,Refund}.php`
- `app/Http/Controllers/{Salesman,Canvas,Outlet,Penjualan,Refund,Laporan,Dashboard}Controller.php`
- `app/Http/Requests/{Salesman,Canvas,Outlet,WarehousePenjualan,SalesReturn}Request.php`
- `app/Services/{WarehousePenjualanManager,BranchPenjualanManager,SalesReturnManager,PenjualanBalanceService,DocumentTemplateRenderer}.php`
- `app/Exports/LaporanPenjualanPusatCabangExport.php`
- `resources/views/salesmans/*`, `canvas/*`, `outlets/*`
- `resources/views/penjualan/*`, `refunds/*`
- `resources/views/{laporan,dashboard}/index.blade.php`
- `resources/views/layouts/{sidebar,master}.blade.php`
- `routes/web.php`

## Tahap 4 — Dashboard

- [x] Pertahankan piutang kumulatif (sudah sesuai)
- [x] Filter cabang (default: semua cabang)
- [x] Filter daterange untuk penjualan, pembayaran, dan grafik (default: bulan berjalan)
  - Grafik per hari untuk rentang sampai 62 hari, selebihnya per bulan
  - Kartu menampilkan juga "Pembayaran Diterima Periode"
  - Produk terlaris (trend) ikut filter cabang dan tanggal
- [x] Piutang: posisi **sampai tanggal akhir filter**, termasuk tagihan dari sebelum tanggal awal (pembayaran dihitung dari riwayat pembayaran sampai tanggal akhir)
- [x] Kartu Canvas menjadi Sales Canvas, kartu Sales menjadi Sales Motoris (dikerjakan di Tahap 3; dikelompokkan dari `salesmans.type`)
- [x] Saat cabang dipilih, Agen (dan penjualan gudang ke Toko) bernilai 0; hanya tampil di "Semua"
- [x] Batasi user cabang hanya pada cabangnya (dipaksa di server; dropdown cabang terkunci)

Catatan Tahap 4: perhitungan dikerjakan di `DashboardController`; `Penjualan.php` dan `PenjualanBalanceService.php` tidak perlu diubah.

Path:
- `app/Http/Controllers/DashboardController.php`
- `resources/views/dashboard/index.blade.php`
- `app/Models/Penjualan.php`
- `app/Services/PenjualanBalanceService.php`

## Tahap 5 — Filter cabang di Buku Besar, Laba Rugi, Neraca

- [x] Dropdown: Semua (default, sama seperti sekarang), Pusat, tiap cabang (mengikuti Jurnal Umum yang sudah punya filter ini)
- [x] Filter berlaku juga untuk saldo awal, export Excel, pendapatan belum dibayar, dan pengeluaran yang belum tersinkron
- [x] Pengeluaran: pilihan cabang **manual** di form (kosong = Pusat), diteruskan ke jurnalnya
- [x] Pembelian gudang masuk Pusat (sudah demikian: jurnal pembelian dibuat tanpa cabang)
- [ ] Uji: total semua lokasi = Pusat + seluruh cabang, dan neraca tiap cabang seimbang (perlu dijalankan di server)

Catatan Tahap 5:
- Jalankan `php artisan migrate` (menambah `pengeluarans.outlet_id`). Pengeluaran lama otomatis tercatat sebagai Pusat.
- Pengeluaran lama yang cabangnya diubah lewat Edit akan memperbarui jurnalnya; jurnal lama tanpa cabang tetap Pusat.
- Export Laba Rugi di menu Laporan (`LaporanController::exportLabaRugi`) juga menerima parameter `location`.

Path:
- `app/Http/Controllers/FinancialReportController.php`
- `app/Http/Controllers/LaporanController.php` (`exportLabaRugi`)
- `app/Services/{FinancialReportService,AccountingService}.php`
- `app/Exports/{GeneralLedgerExport,ProfitLossExport,BalanceSheetExport}.php`
- `resources/views/accounting/reports/{ledger,profit-loss,balance-sheet}.blade.php`
- `database/migrations/2026_12_18_000002_add_outlet_id_to_pengeluarans_table.php` (baru)
- `app/Models/Pengeluaran.php`
- `app/Http/Controllers/PengeluaranController.php`
- `app/Http/Requests/PengeluaranRequest.php`
- `resources/views/pengeluarans/{index,create,edit}.blade.php`

## Tahap 6 — PWA dan offline

Dikerjakan terakhir karena form penjualan berubah di Tahap 3.

- [ ] Uji manifest, instalasi, dan cache (ukuran ikon dan splash sudah sesuai) — perlu di HP/server
- [x] Semua yang berkaitan dengan sales bisa offline (motoris dan canvas): penjualan, pembayaran, retur, serta data toko/customer
  - Semua form POST/PUT/DELETE dan AJAX jQuery masuk antrean; halaman form dan daftarnya disimpan di cache (lihat warm cache)
- [x] Tiap proses punya alur simpan, antre, sinkron, gagal, coba lagi (status: Menunggu, Mengirim, Gagal; tombol "Coba lagi" per item)
- [x] Approval dan laporan tetap online (refund approve/reject, owner-approve, publish/destroy pembelian, verifikasi request order, dan semua `laporan/export/pdf/download/import` dikecualikan dari antrean dan cache)
- [x] Sesi habis (401/419) atau server error (5xx/408/429) saat sinkron: data tetap antre ("Menunggu"), pengiriman berhenti supaya urutan terjaga; hanya penolakan server (validasi, stok kurang, dll.) yang ditandai gagal. Berlaku di halaman dan di service worker
- [x] Daftar data antre dan gagal: tombol "Lihat data" membuka daftar; tiap item bisa **Perbaiki** (edit isi field lalu antre ulang), **Coba lagi**, atau **Hapus** satu per satu. Item dengan lampiran file tidak bisa diedit field-nya (hapus lalu input ulang)
- [x] **Prioritas:** identitas user (hash HMAC-SHA256 64 karakter, dari id user + APP_KEY) dipasang di `layouts/master.blade.php`: meta `offline-user-scope` dan `offline-warm-urls`; cookie `alami_pwa_user` dan pesan `set-user-cache` dikirim oleh `offline-queue.js`
- [x] **Prioritas:** warm cache setelah login (lalu paling cepat tiap 30 menit): dashboard, penjualan cabang, form penjualan, retur (daftar + form), customer/toko (daftar, form, opsi), serta halaman detail/pembayaran/edit yang tertaut di halaman yang sedang dibuka (maks. 30). Aset CSS/JS halaman ikut disimpan
- [x] Pesan "halaman belum tersedia offline" kini berbahasa Indonesia (halaman dengan tombol Coba lagi dan Ke Dashboard); permintaan data (XHR) mendapat JSON 503
- [x] Pemasangan service worker tidak lagi gagal jika `public/img/logo.png` tidak ada (tiap file statis dicoba terpisah). Tetap sebaiknya file itu ada
- [x] Data referensi (produk, stok, harga, pembeli): respons GET JSON/XHR disimpan per user setelah pernah dibuka online (mis. `customer-penjualan/options`); `penjualan/last-price` dan `old-debt` tersimpan setelah dipakai sekali online
- [x] Cegah data dobel: tiap data antre memakai `offline_client_id`, server (`ReplayOfflineRequest`) hanya memproses sekali. Stok minus: validasi stok server tetap berlaku saat sinkron; jika stok tidak cukup, data ditandai Gagal dengan pesan dari server dan bisa diperbaiki/dihapus
- [x] Amankan cache saat logout atau ganti user: logout menghapus cache user dan cookie; saat user lain aktif di perangkat yang sama, cache user lain dihapus oleh service worker
- [ ] Uji di HP: mode pesawat, simpan, online lagi, cek data masuk

Catatan Tahap 6:
- Versi cache dinaikkan ke `alami-admin-pwa-static-v7`; service worker baru aktif setelah halaman dimuat ulang/ditutup sekali.
- Halaman yang belum pernah dibuka online dan tidak ada di daftar warm cache tidak bisa dibuka offline (misalnya nota penjualan lama yang tidak tertaut di halaman yang pernah dibuka).
- Data referensi yang bergantung parameter (harga terakhir, hutang lama) hanya tersedia offline untuk kombinasi yang pernah dicek online.
- Belum diuji di perangkat; urutan uji ada di butir "Uji di HP".

Path:
- `public/serviceworker.js`, `public/js/offline-queue.js`
- `resources/views/layouts/master.blade.php`

---

## Keputusan tambahan

- Semua yang berkaitan dengan sales wajib bisa **offline**.
- Singkatan area dibuat otomatis.
- Pembelian gudang selalu masuk Pusat.
- Rekap stok maksimal 4 produk per halaman.

## Urutan pengerjaan

Tahap 0 → 1 → 2 → 3 → 4 → 5 → 6. Semua tahap sudah dikerjakan; tersisa pengujian di server dan HP.
