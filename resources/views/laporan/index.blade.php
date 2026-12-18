@extends('layouts.master')
@section('title', 'Laporan')
@section('container')
<section class="content-header">
    <h1>Laporan & Export Data</h1>
</section>
<section class="content">

<ul class="nav nav-tabs" style="margin-bottom:15px">
    <li class="{{ ($activeReportTab ?? 'regular') === 'regular' ? 'active' : '' }}"><a href="{{ route('laporan.index', ['tab' => 'regular']) }}"><i class="fa fa-files-o"></i> Laporan Reguler</a></li>
    @if (auth()->user()->hasPermission('reports.all'))
        <li><a href="{{ route('accounting.index') }}"><i class="fa fa-book"></i> Akun &amp; Jurnal Umum</a></li>
    @endif
</ul>

@if (($activeReportTab ?? 'regular') === 'accounting')
    @include('accounting.partials.laporan-tab')
@else

@php $user = auth()->user(); $role = $user->role; @endphp


<div class="row">
    {{-- Laporan PO --}}
    @if ($user->hasPermission('reports.all'))
    <div class="col-md-4 col-sm-6">
        <div class="box box-primary">
            <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-file-text-o"></i> Laporan PO</h3></div>
            <div class="box-footer">
                <button class="btn btn-sm btn-default btn-block" data-toggle="modal" data-target="#modal_po"><i class="fa fa-bar-chart"></i> Lihat Laporan</button>
            </div>
        </div>
    </div>
    @endif

    {{-- Laporan PR (Permintaan Cabang) --}}
    {{-- @if (in_array($role, ['superadmin', 'staff-outlet'])) --}}
    {{-- <div class="col-md-4 col-sm-6"> --}}
        {{-- <div class="box box-primary"> --}}
            {{-- <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-file-text-o"></i> Laporan PR (Permintaan Cabang)</h3></div> --}}
            {{-- <div class="box-footer"> --}}
                {{-- <button class="btn btn-sm btn-default btn-block" data-toggle="modal" data-target="#modal_pr"><i class="fa fa-bar-chart"></i> Lihat Laporan</button> --}}
            {{-- </div> --}}
        {{-- </div> --}}
    {{-- </div> --}}
    {{-- @endif --}}

    {{-- Laporan Barang Masuk --}}
    @if ($user->hasPermission('reports.all'))
    <div class="col-md-4 col-sm-6">
        <div class="box box-success">
            <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-arrow-down"></i> Laporan Barang Masuk</h3></div>
            <div class="box-footer">
                <button class="btn btn-sm btn-default btn-block" data-toggle="modal" data-target="#modal_masuk"><i class="fa fa-bar-chart"></i> Lihat Laporan</button>
            </div>
        </div>
    </div>
    @endif

    {{-- Laporan Barang Keluar --}}
    @if ($user->hasPermission('reports.all'))
    <div class="col-md-4 col-sm-6">
        <div class="box box-warning">
            <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-arrow-up"></i> Laporan Barang Keluar</h3></div>
            <div class="box-footer">
                <button class="btn btn-sm btn-default btn-block" data-toggle="modal" data-target="#modal_keluar"><i class="fa fa-bar-chart"></i> Lihat Laporan</button>
            </div>
        </div>
    </div>
    @endif

    {{-- Laporan Stok Barang --}}
    {{-- @if (in_array($role, ['superadmin', 'admin-gudang', 'owner'])) --}}
    {{-- <div class="col-md-4 col-sm-6"> --}}
        {{-- <div class="box box-info"> --}}
            {{-- <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-cubes"></i> Laporan Stok Barang</h3></div> --}}
            {{-- <div class="box-footer"> --}}
                {{-- <button class="btn btn-sm btn-default btn-block" data-toggle="modal" data-target="#modal_stok"><i class="fa fa-bar-chart"></i> Lihat Laporan</button> --}}
            {{-- </div> --}}
        {{-- </div> --}}
    {{-- </div> --}}
    {{-- @endif --}}

    {{-- Laporan Penerimaan Barang --}}
    @if ($user->hasPermission('reports.all'))
    <div class="col-md-4 col-sm-6">
        <div class="box box-success">
            <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-inbox"></i> Laporan Penerimaan Barang</h3></div>
            <div class="box-footer">
                <button class="btn btn-sm btn-default btn-block" data-toggle="modal" data-target="#modal_penerimaan"><i class="fa fa-bar-chart"></i> Lihat Laporan</button>
            </div>
        </div>
    </div>
    @endif

    {{-- Laporan Pengiriman Barang --}}
    {{-- @if (in_array($role, ['superadmin', 'admin-gudang', 'owner'])) --}}
    {{-- <div class="col-md-4 col-sm-6"> --}}
        {{-- <div class="box box-warning"> --}}
            {{-- <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-truck"></i> Laporan Pengiriman Barang</h3></div> --}}
            {{-- <div class="box-footer"> --}}
                {{-- <button class="btn btn-sm btn-default btn-block" data-toggle="modal" data-target="#modal_pengiriman"><i class="fa fa-bar-chart"></i> Lihat Laporan</button> --}}
            {{-- </div> --}}
        {{-- </div> --}}
    {{-- </div> --}}
    {{-- @endif --}}

    {{-- Laporan Picking & Packing --}}
    {{-- @if (in_array($role, ['superadmin', 'admin-gudang', 'owner'])) --}}
    {{-- <div class="col-md-4 col-sm-6"> --}}
        {{-- <div class="box box-primary"> --}}
            {{-- <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-list-ol"></i> Laporan Picking &amp; Packing</h3></div> --}}
            {{-- <div class="box-footer"> --}}
                {{-- <button class="btn btn-sm btn-default btn-block" data-toggle="modal" data-target="#modal_picking"><i class="fa fa-bar-chart"></i> Lihat Laporan</button> --}}
            {{-- </div> --}}
        {{-- </div> --}}
    {{-- </div> --}}
    {{-- @endif --}}

    {{-- Laporan Aktivitas Gudang --}}
    @if ($user->hasPermission('reports.all'))
    <div class="col-md-4 col-sm-6">
        <div class="box box-info">
            <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-tasks"></i> Laporan Aktivitas Gudang</h3></div>
            <div class="box-footer">
                <button class="btn btn-sm btn-default btn-block" data-toggle="modal" data-target="#modal_aktifitas"><i class="fa fa-bar-chart"></i> Lihat Laporan</button>
            </div>
        </div>
    </div>
    @endif

    {{-- Laporan Pembelian Barang --}}
    {{-- @if (in_array($role, ['superadmin', 'owner'])) --}}
    {{-- <div class="col-md-4 col-sm-6"> --}}
        {{-- <div class="box box-primary"> --}}
            {{-- <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-shopping-cart"></i> Laporan Pembelian Barang</h3></div> --}}
            {{-- <div class="box-footer"> --}}
                {{-- <button class="btn btn-sm btn-default btn-block" data-toggle="modal" data-target="#modal_pembelian"><i class="fa fa-bar-chart"></i> Lihat Laporan</button> --}}
            {{-- </div> --}}
        {{-- </div> --}}
    {{-- </div> --}}
    {{-- @endif --}}

    {{-- Laporan Stok Opname & Adjusment --}}
    {{-- @if (in_array($role, ['superadmin', 'admin-gudang', 'owner'])) --}}
    {{-- <div class="col-md-4 col-sm-6"> --}}
        {{-- <div class="box box-danger"> --}}
            {{-- <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-balance-scale"></i> Laporan Stok Opname &amp; Adjusment</h3></div> --}}
            {{-- <div class="box-footer"> --}}
                {{-- <button class="btn btn-sm btn-default btn-block" data-toggle="modal" data-target="#modal_opname"><i class="fa fa-bar-chart"></i> Lihat Laporan</button> --}}
            {{-- </div> --}}
        {{-- </div> --}}
    {{-- </div> --}}
    {{-- @endif --}}

    {{-- Laporan Pergerakan & Kebutuhan Stok --}}
    {{-- @if (in_array($role, ['superadmin', 'owner'])) --}}
    {{-- <div class="col-md-4 col-sm-6"> --}}
        {{-- <div class="box box-info"> --}}
            {{-- <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-line-chart"></i> Laporan Pergerakan &amp; Kebutuhan Stok</h3></div> --}}
            {{-- <div class="box-footer"> --}}
                {{-- <button class="btn btn-sm btn-default btn-block" data-toggle="modal" data-target="#modal_pergerakan"><i class="fa fa-bar-chart"></i> Lihat Laporan</button> --}}
            {{-- </div> --}}
        {{-- </div> --}}
    {{-- </div> --}}
    {{-- @endif --}}

    {{-- Laporan Retur Ke Supplier --}}
    @if ($user->hasPermission('reports.all'))
    <div class="col-md-4 col-sm-6">
        <div class="box box-warning">
            <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-undo"></i> Laporan Retur Ke Supplier</h3></div>
            <div class="box-footer">
                <button class="btn btn-sm btn-default btn-block" data-toggle="modal" data-target="#modal_retur_supplier"><i class="fa fa-bar-chart"></i> Lihat Laporan</button>
            </div>
        </div>
    </div>
    @endif

    {{-- Laporan Retur Cabang --}}
    @if ($user->hasPermission('reports.all'))
    <div class="col-md-4 col-sm-6">
        <div class="box box-danger">
            <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-undo"></i> Laporan Retur Cabang</h3></div>
            <div class="box-footer">
                <button class="btn btn-sm btn-default btn-block" data-toggle="modal" data-target="#modal_retur_outlet"><i class="fa fa-bar-chart"></i> Lihat Laporan</button>
            </div>
        </div>
    </div>
    @endif
</div>

@if (auth()->user()->hasPermission('reports.branch'))
<div class="row">
    <div class="col-md-12">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-calendar"></i> Laporan Cabang Daterange</h3>
            </div>
            <div class="box-body">
                <form method="GET" class="form-inline">
                    <div class="form-group">
                        <label for="branch_report_start">Dari</label>
                        <input type="date" id="branch_report_start" name="tanggal_mulai" class="form-control"
                            value="{{ now()->startOfMonth()->format('Y-m-d') }}" required>
                    </div>
                    <div class="form-group" style="margin-left:8px">
                        <label for="branch_report_end">Sampai</label>
                        <input type="date" id="branch_report_end" name="tanggal_selesai" class="form-control"
                            value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                    <button type="submit" formaction="{{ route('laporan.penjualan') }}" class="btn btn-primary" style="margin-left:8px">
                        <i class="fa fa-file-excel-o"></i> Penjualan
                    </button>
                    <button type="submit" formaction="{{ route('laporan.piutang') }}" class="btn btn-warning">
                        <i class="fa fa-file-excel-o"></i> Piutang
                    </button>
                    <button type="submit" formaction="{{ route('laporan.pembayaran') }}" class="btn btn-success">
                        <i class="fa fa-file-excel-o"></i> Pembayaran
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endif

@if ($user->hasPermission('reports.all') || $user->hasPermission('reports.branch'))
<div class="row">
    <div class="col-md-12">
        <div class="box box-success">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-table"></i> Laporan Penjualan Multi-Sheet</h3>
            </div>
            <div class="box-body">
                <p class="text-muted small" style="margin-top:0">
                    Pilih jenis data yang ingin diexport. Tab produk akan mengikuti cabang, agen / user, atau sales (motoris dan canvas) yang dipilih.
                </p>
                <form method="GET" action="{{ route('laporan.penjualan.pusat-cabang') }}" id="multi_sheet_report_form">
                    <div class="row">
                        <div class="col-sm-3">
                            <div class="form-group" style="width:100%">
                                <label for="multi_report_start">Dari</label>
                                <input type="date" id="multi_report_start" name="tanggal_mulai" class="form-control"
                                    value="{{ now()->startOfMonth()->format('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="form-group" style="width:100%">
                                <label for="multi_report_end">Sampai</label>
                                <input type="date" id="multi_report_end" name="tanggal_selesai" class="form-control"
                                    value="{{ now()->format('Y-m-d') }}" required>
                            </div>
                        </div>
                    </div>

                    @if ($user->hasPermission('reports.all'))
                        <div class="row" style="margin-top:8px">
                            <div class="col-md-6" data-report-scope="pusat">
                                <div class="well well-sm">
                                    <h4 style="margin-top:0"><i class="fa fa-building"></i> Export Pusat</h4>
                                    <div class="form-group">
                                        <label for="multi_report_filter_type">Jenis penjualan</label>
                                        <select name="filter_type" id="multi_report_filter_type" class="form-control">
                                            <option value="cabang">Cabang</option>
                                            <option value="agen">Agen / User</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="multi_report_target_id">Nama data</label>
                                        <select name="target_id" id="multi_report_target_id" class="form-control"></select>
                                    </div>
                                    <button type="submit" name="scope" value="pusat" class="btn btn-primary">
                                        <i class="fa fa-file-excel-o"></i> Export Pusat
                                    </button>
                                </div>
                            </div>

                            <div class="col-md-6" data-report-scope="cabang">
                                <div class="well well-sm">
                                    <h4 style="margin-top:0"><i class="fa fa-sitemap"></i> Export Cabang</h4>
                                    <div class="form-group">
                                        <label for="multi_report_outlet_id">Cabang</label>
                                        <select name="outlet_id" id="multi_report_outlet_id" class="form-control">
                                            <option value="">Pilih cabang</option>
                                            @foreach ($reportBranches as $branch)
                                                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="multi_report_salesman_id">Sales cabang</label>
                                        <select name="salesman_id" id="multi_report_salesman_id" class="form-control">
                                            <option value="">Semua sales (motoris & canvas) di cabang</option>
                                        </select>
                                    </div>
                                    <button type="submit" name="scope" value="cabang" class="btn btn-info">
                                        <i class="fa fa-file-excel-o"></i> Export Cabang
                                    </button>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="row" style="margin-top:8px">
                            <div class="col-md-6" data-report-scope="cabang">
                                <div class="well well-sm">
                                    <h4 style="margin-top:0"><i class="fa fa-sitemap"></i> Export Cabang</h4>
                                    <div class="form-group">
                                        <label for="multi_report_outlet_id">Cabang</label>
                                        <select name="outlet_id" id="multi_report_outlet_id" class="form-control">
                                            @foreach ($reportBranches->where('id', $user->branchId()) as $branch)
                                                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="multi_report_salesman_id">Sales cabang</label>
                                        <select name="salesman_id" id="multi_report_salesman_id" class="form-control">
                                            <option value="">Semua sales (motoris & canvas) di cabang</option>
                                        </select>
                                    </div>
                                    <button type="submit" name="scope" value="cabang" class="btn btn-info">
                                        <i class="fa fa-file-excel-o"></i> Export Cabang
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endif
                </form>
            </div>
        </div>
    </div>
</div>
@if ($canManageTemplates)
<div class="row">
    <div class="col-md-12">
        <div class="box box-solid box-primary">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-files-o"></i> Template Dokumen Penjualan</h3>
            </div>
            <form method="POST" action="{{ route('laporan.templates.update') }}" enctype="multipart/form-data">
                @csrf
                <div class="box-body">
                    <div class="alert alert-info">
                        Template XLSX dipakai saat export invoice dan surat jalan. Data contoh akan diganti dengan data transaksi.
                        Template dan format nomor PO dikelola pada menu Supplier.
                    </div>
                    <div class="row">
                        @foreach ($documentTemplates as $type => $template)
                            <div class="col-md-6">
                                <div class="well well-sm" style="min-height:150px">
                                    <strong>{{ $template['label'] }}</strong>
                                    <span class="label {{ $template['source'] === 'custom' ? 'label-success' : 'label-default' }} pull-right">
                                        {{ $template['source'] === 'custom' ? 'Custom' : 'Default' }}
                                    </span>
                                    <p class="text-muted small" style="margin-top:8px">{{ $template['label'] }}</p>
                                    <div class="form-group" style="margin-bottom:8px">
                                        <input class="form-control" type="file" name="{{ $template['setting_key'] }}"
                                            accept=".{{ $template['extension'] }}">
                                    </div>
                                    <label class="checkbox-inline">
                                        <input type="checkbox" name="reset_{{ $template['setting_key'] }}" value="1">
                                        Pakai default
                                    </label>
                                    <a class="btn btn-default btn-xs pull-right" href="{{ route('laporan.templates.download', $type) }}">
                                        <i class="fa fa-download"></i> Download
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="alert alert-warning small" style="margin-bottom:0">
                        <strong>Cara memakai variable:</strong>
                        <ul style="margin:5px 0 0 18px;padding:0">
                            <li>Untuk data header Penjualan, gunakan <code>@{{sale.date}}</code>, <code>@{{sale.number}}</code>, dan variable <code>sale.*</code> lainnya.</li>
                            <li>Untuk tabel Pembelian, letakkan <code>@{{purchase.items.name}}</code> di baris barang. Untuk tabel Penjualan, gunakan <code>@{{sale.items.name}}</code>. Sistem mengulang baris dan mengisi <code>@{{sale.items.no}}</code> mulai dari 1.</li>
                            <li>Pada Pembelian, <code>@{{purchase.items.qty}}</code> adalah total satuan kecil (contoh Pack), <code>@{{purchase.items.qty_besar}}</code> adalah jumlah ekuivalen satuan besar (contoh Slop), dan <code>@{{purchase.items.qty_terbesar}}</code> adalah jumlah ekuivalen satuan terbesar (contoh Ball). <code>@{{purchase.items.qty_total}}</code> adalah alias total Pack.</li>
                            <li>Gunakan field lain dengan pola yang sama, misalnya <code>@{{sale.items.price}}</code> atau <code>@{{sale.items.subtotal}}</code>.</li>
                            <li>Pada Penjualan, <code>@{{sale.old_debt}}</code> adalah tunggakan lama otomatis (atau nilai override), <code>@{{sale.shipping_cost}}</code> adalah ongkos kirim, <code>@{{sale.payment}}</code> adalah pembayaran tercatat, dan <code>@{{sale.new_debt}}</code> adalah tunggakan baru.</li>
                            <li><code>@{{sale.paid}}</code> tetap tersedia sebagai alias dari <code>@{{sale.payment}}</code> untuk template lama.</li>
                            <li>Data transaksi hanya diisi pada sel atau paragraf yang berisi variable; teks/desain lain pada template tetap dipertahankan.</li>
                            <li>Data <code>company.*</code> berasal dari Profil Perusahaan di Dashboard Setting.</li>
                        </ul>
                    </div>
                    <p class="small text-muted" style="margin:12px 0 5px"><strong>Variable yang tersedia untuk template custom:</strong></p>
                    <table class="table table-condensed table-bordered small" style="margin-bottom:0">
                        <thead>
                            <tr>
                                <th style="width:28%">Kelompok</th>
                                <th>Variable</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($templateVariables as $documentGroup => $groups)
                                <tr class="info">
                                    <th colspan="2">{{ $documentGroup }}</th>
                                </tr>
                                @foreach ($groups as $group => $variables)
                                    <tr>
                                        <td>{{ $group }}</td>
                                        <td><code>{{ implode(', ', $variables) }}</code></td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="box-footer">
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan Template Penjualan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif


<script>
    (function () {
        var form = document.getElementById('multi_sheet_report_form');
        if (!form) return;

        var targetSelect = document.getElementById('multi_report_target_id');
        var filterType = document.getElementById('multi_report_filter_type');
        var branchSelect = document.getElementById('multi_report_outlet_id');
        var salesmanSelect = document.getElementById('multi_report_salesman_id');
        var targetOptions = {
            cabang: @json($reportBranches->values()),
            agen: @json($reportAgents->values())
        };
        var salesmanOptions = @json($reportSalesmen->values());
        var currentSalesmanId = @json($reportCurrentSalesmanId);

        function appendOption(select, value, label) {
            var option = document.createElement('option');
            option.value = value;
            option.textContent = label;
            select.appendChild(option);
        }

        function fillTargets() {
            if (!targetSelect || !filterType) return;
            targetSelect.innerHTML = '';
            var label = filterType.options[filterType.selectedIndex].text;
            appendOption(targetSelect, '', 'Semua ' + label);
            (targetOptions[filterType.value] || []).forEach(function (item) {
                appendOption(targetSelect, item.id, item.name);
            });
        }

        function fillSalesmen() {
            if (!salesmanSelect || !branchSelect) return;
            salesmanSelect.innerHTML = '';
            appendOption(salesmanSelect, '', 'Semua sales (motoris & canvas) di cabang');
            var branchId = branchSelect.value;
            salesmanOptions
                .filter(function (item) {
                    return String(item.outlet_id) === String(branchId)
                        && (!currentSalesmanId || String(item.id) === String(currentSalesmanId));
                })
                .forEach(function (item) {
                    var typeLabel = item.type === 'canvas' ? ' (Canvas)' : ' (Motoris)';
                    appendOption(salesmanSelect, item.id, item.name + typeLabel);
                });
            if (currentSalesmanId) {
                salesmanSelect.value = String(currentSalesmanId);
                salesmanSelect.disabled = true;
            }
        }

        if (filterType) {
            filterType.addEventListener('change', fillTargets);
            fillTargets();
        }
        if (branchSelect) {
            branchSelect.addEventListener('change', fillSalesmen);
            fillSalesmen();
        }

        function enableReportSections() {
            form.querySelectorAll('[data-report-scope] select').forEach(function (select) {
                select.disabled = false;
            });
            if (currentSalesmanId && salesmanSelect) {
                salesmanSelect.value = String(currentSalesmanId);
                salesmanSelect.disabled = true;
            }
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var scope = event.submitter ? event.submitter.value : 'cabang';
            form.querySelectorAll('[data-report-scope]').forEach(function (section) {
                var isActive = section.getAttribute('data-report-scope') === scope;
                section.querySelectorAll('select').forEach(function (select) {
                    if (select !== salesmanSelect || !currentSalesmanId) {
                        select.disabled = !isActive;
                    }
                });
            });

            var submitter = event.submitter;
            if (submitter) {
                submitter.disabled = true;
                submitter.setAttribute('data-original-label', submitter.innerHTML);
                submitter.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Menyiapkan export...';
            }

            var params = new URLSearchParams(new FormData(form));
            params.set('scope', scope);
            fetch(form.action + '?' + params.toString(), {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' }
            })
                .then(function (response) {
                    if (!response.ok) {
                        return response.text().then(function () {
                            throw new Error('Export gagal diproses.');
                        });
                    }

                    var disposition = response.headers.get('Content-Disposition') || '';
                    var filenameMatch = disposition.match(/filename="?([^";]+)"?/i);
                    var filename = filenameMatch ? filenameMatch[1] : 'laporan_penjualan.xlsx';

                    return response.blob().then(function (blob) {
                        return { blob: blob, filename: filename };
                    });
                })
                .then(function (file) {
                    var url = window.URL.createObjectURL(file.blob);
                    var link = document.createElement('a');
                    link.href = url;
                    link.download = file.filename;
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    window.URL.revokeObjectURL(url);
                    window.location.reload();
                })
                .catch(function (error) {
                    enableReportSections();
                    if (submitter) {
                        submitter.disabled = false;
                        submitter.innerHTML = submitter.getAttribute('data-original-label') || 'Export';
                    }
                    window.alert(error.message || 'Export gagal diproses.');
                });
        });
    })();
</script>
@endif

{{-- ============ MODALS ============ --}}

@php
$modals = [
    ['id'=>'po',          'title'=>'Laporan PO',                           'pdf'=>'laporan.pdf.po',        'xls'=>'laporan.export.po',        'date'=>true],
    ['id'=>'masuk',       'title'=>'Laporan Barang Masuk',                 'pdf'=>'laporan.pdf.barang-masuk',  'xls'=>'laporan.export.barang-masuk',  'date'=>true],
    ['id'=>'keluar',      'title'=>'Laporan Barang Keluar',                'pdf'=>'laporan.pdf.barang-keluar', 'xls'=>'laporan.export.barang-keluar', 'date'=>true],
    ['id'=>'penerimaan',  'title'=>'Laporan Penerimaan Barang',            'pdf'=>'laporan.pdf.penerimaan','xls'=>'laporan.export.penerimaan','date'=>true],
    ['id'=>'aktifitas',   'title'=>'Laporan Aktivitas Gudang',             'pdf'=>'laporan.pdf.aktifitas', 'xls'=>'laporan.export.aktifitas', 'date'=>true],
    ['id'=>'retur_supplier','title'=>'Laporan Retur Ke Supplier',          'pdf'=>'laporan.pdf.retur-supplier','xls'=>'laporan.retur-supplier','date'=>true],
    ['id'=>'retur_outlet',  'title'=>'Laporan Retur Cabang',               'pdf'=>'laporan.pdf.retur-outlet',  'xls'=>'laporan.retur-outlet',  'date'=>true],
];
@endphp

@foreach($modals as $m)
<div id="modal_{{ $m['id'] }}" class="modal fade" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">{!! $m['title'] !!}</h4>
            </div>
            <div class="modal-body">
                @if($m['date'])
                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Tanggal Mulai</label>
                            <input type="date" id="mulai_{{ $m['id'] }}" class="form-control"
                                value="{{ now()->startOfMonth()->format('Y-m-d') }}">
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Tanggal Selesai</label>
                            <input type="date" id="selesai_{{ $m['id'] }}" class="form-control"
                                value="{{ now()->format('Y-m-d') }}">
                        </div>
                    </div>
                </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-success btn-preview-pdf"
                    data-id="{{ $m['id'] }}"
                    data-url="{{ route($m['pdf']) }}"
                    data-date="{{ $m['date'] ? 'true' : 'false' }}">
                    <i class="fa fa-eye"></i> Preview PDF
                </button>
                <a href="{{ route($m['xls']) }}" id="xls_{{ $m['id'] }}" class="btn btn-primary btn-export-xls"
                    data-id="{{ $m['id'] }}"
                    data-url="{{ route($m['xls']) }}"
                    data-date="{{ $m['date'] ? 'true' : 'false' }}">
                    <i class="fa fa-file-excel-o"></i> Export Excel
                </a>
            </div>
        </div>
    </div>
</div>
@endforeach

</section>
@endif
@endsection

@section('page-script')
<script>
$(document).ready(function () {

    function buildUrl(baseUrl, id, hasDate) {
        if (!hasDate) return baseUrl;
        var mulai   = $('#mulai_'   + id).val();
        var selesai = $('#selesai_' + id).val();
        return baseUrl + '?tanggal_mulai=' + mulai + '&tanggal_selesai=' + selesai;
    }

    $(document).on('click', '.btn-preview-pdf', function () {
        var id      = $(this).data('id');
        var url     = $(this).data('url');
        var hasDate = $(this).data('date') === true || $(this).data('date') === 'true';
        window.open(buildUrl(url, id, hasDate), '_blank');
    });

    $(document).on('click', '.btn-export-xls', function (e) {
        e.preventDefault();
        var id      = $(this).data('id');
        var url     = $(this).data('url');
        var hasDate = $(this).data('date') === true || $(this).data('date') === 'true';
        window.location.href = buildUrl(url, id, hasDate);
    });

});
</script>
@endsection
