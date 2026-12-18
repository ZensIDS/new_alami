<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 22px 24px 28px 24px; }
        .stok-table { table-layout: fixed; }
        .stok-table th, .stok-table td { font-size: 8.5px; }
        .stok-table td.num { text-align: right; }
        .stok-table tr.total td { background-color: #FFF2CC; font-weight: bold; }
        .stok-table tr { page-break-inside: avoid; }
        .page-break { page-break-after: always; }
        .chunk-note { text-align: right; font-size: 8px; color: #555; margin-bottom: 3px; }
        .summary-table td.label { font-weight: bold; text-align: center; vertical-align: middle; background-color: #EEF3FB; }
        .summary-table tr.section-start td { border-top: 1.5px solid #333; }
    </style>
</head>

<body>
    @php
        $fmt = function ($value) {
            $value = round((float) $value, 4);
            if ($value == 0) {
                return '0';
            }

            return rtrim(rtrim(number_format($value, 4, ',', '.'), '0'), ',');
        };
        $chunks = $data['chunks'];
        $totalChunks = count($chunks);
    @endphp

    @include('exports.pdf._header')
    <div class="report-title">REKAP STOK HARIAN</div>
    <div class="report-periode">Periode: {{ $data['period'] }}</div>

    @if ($totalChunks === 0)
        <table>
            <tr><td class="tc">Tidak ada data stok pada periode yang dipilih.</td></tr>
        </table>
    @endif

    @foreach ($chunks as $chunkIndex => $chunkProducts)
        @if ($chunkIndex > 0)
            <div class="report-title">REKAP STOK HARIAN (lanjutan)</div>
            <div class="report-periode">Periode: {{ $data['period'] }}</div>
        @endif
        <div class="chunk-note">Bagian {{ $chunkIndex + 1 }} dari {{ $totalChunks }}</div>

        <table class="stok-table">
            <colgroup>
                <col style="width:4%">
                <col style="width:16%">
                @foreach ($chunkProducts as $product)
                    <col style="width:{{ 80 / (count($chunkProducts) * 3) }}%">
                    <col style="width:{{ 80 / (count($chunkProducts) * 3) }}%">
                    <col style="width:{{ 80 / (count($chunkProducts) * 3) }}%">
                @endforeach
            </colgroup>
            <thead>
                <tr>
                    <th rowspan="2">No</th>
                    <th rowspan="2">Customer PO</th>
                    @foreach ($chunkProducts as $product)
                        <th colspan="3">{{ $product->name }}</th>
                    @endforeach
                </tr>
                <tr>
                    @foreach ($chunkProducts as $product)
                        <th>{{ $product->satuan ?: 'PCS' }}</th>
                        <th>{{ $product->satuan_besar ?: '-' }}</th>
                        <th>{{ $product->satuan_terbesar ?: '-' }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($data['rows'] as $rowIndex => $row)
                    <tr class="{{ $rowIndex % 2 == 1 ? 'alt' : '' }}">
                        <td class="tc">{{ $rowIndex + 1 }}</td>
                        <td>{{ $row['name'] }}</td>
                        @foreach ($chunkProducts as $product)
                            @php $values = $exporter->quantitiesFor($product, (float) ($row['quantities'][$product->id] ?? 0)); @endphp
                            <td class="num">{{ $fmt($values[0]) }}</td>
                            <td class="num">{{ $fmt($values[1]) }}</td>
                            <td class="num">{{ $fmt($values[2]) }}</td>
                        @endforeach
                    </tr>
                @endforeach
                <tr class="total">
                    <td colspan="2" class="tc">TOTAL</td>
                    @foreach ($chunkProducts as $product)
                        @php
                            $sumQty = 0;
                            foreach ($data['rows'] as $row) {
                                $sumQty += (float) ($row['quantities'][$product->id] ?? 0);
                            }
                            $values = $exporter->quantitiesFor($product, $sumQty);
                        @endphp
                        <td class="num">{{ $fmt($values[0]) }}</td>
                        <td class="num">{{ $fmt($values[1]) }}</td>
                        <td class="num">{{ $fmt($values[2]) }}</td>
                    @endforeach
                </tr>
            </tbody>
        </table>

        <div class="page-break"></div>
    @endforeach

    <div class="report-title">RINGKASAN STOK HARIAN</div>
    <div class="report-periode">{{ $data['dateLabel'] }}</div>

    @if ($totalChunks === 0 || ! $data['hasData'])
        <table>
            <tr><td class="tc">Tidak ada data stok pada periode yang dipilih.</td></tr>
        </table>
    @else
        <table class="summary-table" style="width:70%; margin:0 auto;">
            <thead>
                <tr>
                    <th style="width:14%">Keterangan</th>
                    <th style="width:30%">Produk</th>
                    <th style="width:12%">Satuan Kecil</th>
                    <th style="width:12%">Satuan Besar</th>
                    <th style="width:12%">Satuan Terbesar</th>
                    <th style="width:20%">Satuan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data['sections'] as $section)
                    @foreach ($section['items'] as $itemIndex => $item)
                        <tr class="{{ $itemIndex === 0 ? 'section-start' : '' }}">
                            @if ($itemIndex === 0)
                                <td class="label" rowspan="{{ count($section['items']) }}">{{ $section['label'] }}</td>
                            @endif
                            <td>{{ $item['product']->name }}</td>
                            <td class="tr">{{ $fmt($item['values'][0]) }}</td>
                            <td class="tr">{{ $fmt($item['values'][1]) }}</td>
                            <td class="tr">{{ $fmt($item['values'][2]) }}</td>
                            <td class="tc">{{ $item['units'] }}</td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    @endif
</body>

</html>
