@extends('layouts.master')
@section('title', 'Stocks')
@section('container')
    <style>
        .stock-box-header {
            padding: 14px 15px;
        }

        .stock-controls,
        .stock-category-filter,
        .stock-export-form,
        .stock-date-range {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
        }

        .stock-controls {
            justify-content: space-between;
            gap: 14px 18px;
        }

        .stock-category-filter {
            order: 2;
            flex: 1 1 220px;
            gap: 8px;
            min-width: 220px;
            margin: 0;
        }

        .stock-category-filter label,
        .stock-export-title {
            margin: 0;
            color: #555;
            font-weight: 600;
            white-space: nowrap;
        }

        .stock-category-filter .select2-container {
            width: 230px !important;
            max-width: 100%;
        }

        .stock-export-form {
            order: 1;
            gap: 8px;
            margin: 0;
            padding: 7px 9px;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            background: #f8f9fa;
        }

        .stock-export-title .fa {
            margin-right: 4px;
            color: #00a65a;
        }

        .stock-date-range {
            gap: 6px;
        }

        .stock-date-input {
            width: 140px;
        }

        .stock-date-separator {
            color: #777;
        }

        .stock-export-form .btn {
            white-space: nowrap;
        }

        @media (max-width: 767px) {
            .stock-category-filter,
            .stock-export-form {
                width: 100%;
            }

            .stock-category-filter .select2-container {
                flex: 1;
                width: auto !important;
            }

            .stock-export-form {
                justify-content: flex-start;
                margin-left: 0;
            }

            .stock-date-range {
                flex: 1;
            }

            .stock-date-input {
                flex: 1;
                width: auto;
                min-width: 120px;
            }
        }

        @media (max-width: 480px) {
            .stock-export-title {
                width: 100%;
            }

            .stock-export-form .btn {
                width: 100%;
            }
        }
    </style>
    <section class="content-header">
        <h1>Data Stok</h1>
    </section>
    <section class="content">
        <div class="row">
            <div class="col-xs-12">
                <div class="box">
                    <div class="box-header stock-box-header">
                        <div class="stock-controls">
                            <form method="GET" action="{{ route('laporan.stock') }}" class="stock-export-form">
                                <span class="stock-export-title"><i class="fa fa-calendar"></i> Periode Export</span>
                                <div class="stock-date-range">
                                    <label class="sr-only" for="stockDateFrom">Tanggal mulai</label>
                                    <input type="date" id="stockDateFrom" name="date_from" class="form-control input-sm stock-date-input" value="{{ now()->startOfMonth()->toDateString() }}" required>
                                    <span class="stock-date-separator">s/d</span>
                                    <label class="sr-only" for="stockDateTo">Tanggal akhir</label>
                                    <input type="date" id="stockDateTo" name="date_to" class="form-control input-sm stock-date-input" value="{{ now()->toDateString() }}" required>
                                </div>
                                <button type="submit" class="btn btn-sm btn-success">
                                    <i class="fa fa-file-excel-o"></i> Export Rekap Stok
                                </button>
                                <button type="submit" class="btn btn-sm btn-danger" formaction="{{ route('laporan.stock.pdf') }}" formtarget="_blank">
                                    <i class="fa fa-file-pdf-o"></i> Export PDF
                                </button>
                            </form>

                            <div class="stock-category-filter">
                                <label for="filterKategori"><i class="fa fa-filter"></i> Kategori</label>
                                <select id="filterKategori" class="form-control input-sm select2">
                                    <option value="">Semua Kategori</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="box-body table-responsive">
                        <table id="example1" class="table table-bordered table-striped">
                            <thead>
                                    <tr>
                                        <td>No</td>
                                        <td>Code</td>
                                        <td>Product</td>
                                        <td>Stok</td>
                                        <td>Konversi</td>
                                        <td>Harga Beli</td>
                                        <td>Created</td>
                                        <td>Action</td>
                                        <td style="display:none;">Kategori</td>
                                    </tr>
                                </thead>
                            <tbody>
                                @foreach ($stocks as $stock)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $stock->product->code }}</td>
                                    <td>{{ $stock->product->name }}</td>
                                    <td>
                                        <span class="text-{{ $stock->total_qty <= 0 ? 'danger' : ($stock->product->isLowStock() ? 'warning' : 'success') }}">
                                            {{ $stock->product->stockSummaryDisplay($stock->total_qty) }}
                                        </span>
                                    </td>
                                    <td>
                                        {{-- Kolom Konversi --}}
                                        {{ $stock->product->konversi_string }}
                                        @if($stock->product->satuan_terbesar && $stock->product->konversi_qty_terbesar)
                                            <br><small class="text-muted">{{ $stock->product->konversi_terbesar_string }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        {{-- Kolom Harga Beli (Menampilkan harga terbaru/tertinggi dari batch) --}}
                                        <button type="button" class="btn btn-xs btn-info btn-price-history"
                                            data-toggle="modal" data-target="#priceHistoryModal"
                                            data-id="{{ $stock->product_id }}">
                                            @currency($stock->harga_beli)
                                        </button>
                                    </td>
                                    <td>
                                        {{-- Kolom Created diubah ke tanggal update/input batch terbaru --}}
                                        {{ $stock->latest_created_at ? \Carbon\Carbon::parse($stock->latest_created_at)->format('h:i a / d-M-Y') : '-' }}
                                    </td>
                                    <td>
                                        {{-- Mengubah data-id menjadi product_id --}}
                                        <button type="button" class="btn btn-xs btn-primary btn-stock-history"
                                            data-toggle="modal" data-target="#stockHistoryModal"
                                            data-id="{{ $stock->product_id }}"> {{-- Menggunakan product_id --}}
                                            <i class="fa fa-history"></i> History
                                        </button>
                                    </td>
                                    <td style="display:none;">{{ $stock->product->category?->name ?? '' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <!-- Price History Modal -->
                        <div class="modal fade" id="priceHistoryModal" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                        <h4 class="modal-title">Price History (Harga Beli)</h4>
                                    </div>
                                    <div class="modal-body">
                                        <table class="table table-bordered table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>User</th>
                                                    <th>Change</th>
                                                </tr>
                                            </thead>
                                            <tbody id="priceHistoryBody">
                                                <tr>
                                                    <td colspan="3" class="text-center">Loading...</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Stock History Modal -->
                        <div class="modal fade" id="stockHistoryModal" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                        <h4 class="modal-title">Stock History</h4>
                                    </div>
                                    <div class="modal-body">
                                        <h5><b>Activity Log</b></h5>
                                        <div class="table-responsive text-nowrap">
                                            <table id="example2" class="table table-bordered table-sm">
                                                <thead>
                                                    <tr>
                                                        <th>Date</th>
                                                        <th>User</th>
                                                        <th>Event</th>
                                                        <th>Changes</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="activityBody">
                                                    <tr>
                                                        <td colspan="4" class="text-center">Loading...</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        <h5><b>Stock Movements</b></h5>
                                        <div class="table-responsive text-nowrap">
                                            <table id="example3" class="table table-bordered table-sm">
                                                <thead>
                                                    <tr>
                                                        <th>Date</th>
                                                        <th>User</th>
                                                        <th>Type</th>
                                                        <th>In</th>
                                                        <th>Out</th>
                                                        <th>Balance</th>
                                                        <th>Notes</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="movementBody">
                                                    <tr>
                                                        <td colspan="7" class="text-center">Loading...</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div> {{-- box-body --}}
                </div>
            </div>
        </div>
    </section>
@endsection
@section('page-script')
    <script>
        $(document).ready(function() {
            if ($.fn.DataTable.isDataTable('#example1')) {
                $('#example1').DataTable().destroy();
            }
            if ($.fn.DataTable.isDataTable('#example2')) {
                $('#example2').DataTable().destroy();
            }
            if ($.fn.DataTable.isDataTable('#example3')) {
                $('#example3').DataTable().destroy();
            }

            var table = $('#example1').DataTable({
                columnDefs: [{ visible: false, targets: [8] }] // 7 → 8
            });

            // Populate Kategori dropdown (column 7)
            table.column(8).data().unique().sort().each(function(val) {
                if (val && String(val).trim() !== '') {
                    $('#filterKategori').append($('<option>', { value: val, text: val }));
                }
            });

            function escReg(val) {
                return val.replace(/[\-\[\]\/\{\}\(\)\*\+\?\.\\\^\$\|]/g, '\\$&');
            }

            $('#filterKategori').on('change', function() {
                var val = $(this).val();
                table.column(8).search(val ? '^' + escReg(val) + '$' : '', true, false).draw();
            });

            $('#priceHistoryModal').on('show.bs.modal', function(event) {
                var button = $(event.relatedTarget);
                var id = button.data('id');
                var modal = $(this);
                modal.find('#priceHistoryBody').html(
                    '<tr><td colspan="3" class="text-center">Loading...</td></tr>');

                $.ajax({
                    url: '/product/' + id + '/price-history',
                    method: 'GET',
                    success: function(res) {
                        var rows = '';
                        if (res.data && res.data.length) {
                            res.data.forEach(function(item) {
                                var change = item.event === 'created' ?
                                    'Created → ' + Number(item.new).toLocaleString() :
                                    Number(item.old).toLocaleString() + ' → ' + Number(item.new).toLocaleString();
                                rows += '<tr><td>' + item.date + '</td><td>' + item.user + '</td><td>' + change + '</td></tr>';
                            });
                        } else {
                            rows = '<tr><td colspan="3" class="text-center">No changes found.</td></tr>';
                        }
                        modal.find('#priceHistoryBody').html(rows);
                    },
                    error: function() {
                        modal.find('#priceHistoryBody').html(
                            '<tr><td colspan="3" class="text-center text-danger">Error loading data.</td></tr>'
                        );
                    }
                });
            });

            $('#stockHistoryModal').on('show.bs.modal', function(event) {
                var button = $(event.relatedTarget);
                var id = button.data('id');

                $('#activityBody').html('<tr><td colspan="4" class="text-center">Loading...</td></tr>');
                $('#movementBody').html('<tr><td colspan="7" class="text-center">Loading...</td></tr>');

                if ($.fn.DataTable.isDataTable('#example2')) {
                    $('#example2').DataTable().destroy();
                }
                if ($.fn.DataTable.isDataTable('#example3')) {
                    $('#example3').DataTable().destroy();
                }

                $.get('/product/' + id + '/history', function(res) {

                    // Helper konversi qty — sama logic dengan Product::qtyDisplay() di PHP
                    function qtyDisplay(qty, product) {
                        if (!qty && qty !== 0) return '-';
                        qty = parseInt(qty) || 0;
                        var parts = [];

                        // Satuan dasar
                        parts.push(qty.toLocaleString('id-ID') + ' ' + (product.satuan || 'PCS'));

                        // Satuan besar
                        if (product.konversi_qty && product.satuan_besar) {
                            var satuanBesar = Math.floor(qty / product.konversi_qty);
                            if (satuanBesar > 0) {
                                parts.push(satuanBesar.toLocaleString('id-ID') + ' ' + product.satuan_besar);
                            }
                        }

                        // Satuan terbesar
                        if (product.konversi_qty && product.satuan_besar && product.konversi_qty_terbesar && product.satuan_terbesar) {
                            var totalSatuanBesar = qty / product.konversi_qty;
                            var satuanTerbesar = totalSatuanBesar / product.konversi_qty_terbesar;
                            var completeLargest = Math.floor(satuanTerbesar);
                            if (completeLargest > 0) {
                                var formatted = completeLargest.toLocaleString('id-ID');
                                parts.push(formatted + ' ' + product.satuan_terbesar);
                            }
                        }

                        return parts.join(' | ');
                    }

                    var product = res.product || {};

                    var aRows = '';
                    if (res.activities.length) {
                        res.activities.forEach(function(item) {
                            var changes = '';
                            if (item.event === 'created') {
                                changes = 'Stock created';
                            } else {
                                var old = item.properties.old || {};
                                var attr = item.properties.attributes || {};
                                changes = Object.keys(attr).map(function(k) {
                                    return k + ': ' + (old[k] ?? '?') + ' → ' + attr[k];
                                }).join('<br>');
                            }
                            aRows += '<tr><td>' + item.date + '</td><td>' + item.user +
                                '</td><td>' + item.event + '</td><td>' + changes + '</td></tr>';
                        });
                    } else {
                        aRows = '<tr><td colspan="4" class="text-center">No activity found.</td></tr>';
                    }
                    $('#activityBody').html(aRows);

                    var mRows = '';
                    if (res.movements.length) {
                        res.movements.forEach(function(item) {
                            var qtyIn      = item.qty_in  ?? 0;
                            var qtyOut     = item.qty_out ?? 0;
                            var balance    = item.balance ?? 0;

                            var displayIn      = qtyIn > 0      ? qtyDisplay(qtyIn, product)   : '-';
                            var displayOut     = qtyOut > 0     ? qtyDisplay(qtyOut, product)  : '-';
                            var displayBalance = qtyDisplay(balance, product);

                            mRows += '<tr>'
                                + '<td>' + item.date + '</td>'
                                + '<td>' + item.user + '</td>'
                                + '<td>' + item.type + '</td>'
                                + '<td>' + displayIn + '</td>'
                                + '<td>' + displayOut + '</td>'
                                + '<td><strong>' + displayBalance + '</strong></td>'
                                + '<td><small>' + (item.notes ?? '-') + '</small></td>'
                                + '</tr>';
                        });
                    } else {
                        mRows = '<tr><td colspan="7" class="text-center">No movements found.</td></tr>';
                    }
                    $('#movementBody').html(mRows);

                    $('#example2').DataTable();
                    $('#example3').DataTable();

                }).fail(function() {
                    $('#activityBody').html('<tr><td colspan="4" class="text-center text-danger">Error loading data.</td></tr>');
                    $('#movementBody').html('<tr><td colspan="7" class="text-center text-danger">Error loading data.</td></tr>');
                });
            });
        });
    </script>
@endsection
