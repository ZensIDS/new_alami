@extends('layouts.master')

@section('title', 'Cabang')

@section('container')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>
            Data Cabang
        </h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="row">
            <div class="col-xs-12">
                <div class="box">
                    <div class="box-header">
                        <a href="{{ route('outlet.create') }}" class="btn btn-md bg-green">Tambah Cabang</a>
                    </div><!-- /.box-header -->
                    <div class="box-body table-responsive">
                        <table id="example1" class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <td>No</td>
                                    <td>Nama</td>
                                    <td>Jenis</td>
                                    <td>Kode Area</td>
                                    <td>Alamat</td>
                                    <td>Deskripsi</td>
                                    <td>Aksi</td>
                                </tr>
                            </thead>
                            @foreach ($outlets as $value)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $value->name }}</td>
                                    <td>{{ $value->jenis_outlet_label }}</td>
                                    <td>{{ $value->kode_area ?: '-' }}</td>
                                    <td>{{ $value->alamat }}</td>
                                    <td>{{ $value->desc }}</td>
                                    <td>
                                        <a class="btn btn-warning" href="{{ route('outlet.edit', $value->id) }}">Edit</a>
                                        <form action="{{ route('outlet.destroy', $value->id) }}" method="post"
                                            style="display: inline;">
                                            @method('delete')
                                            @csrf
                                            <button class="border-0 btn btn-danger"
                                                onclick="return confirm('Are you sure?')">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    </div><!-- /.box-body -->
                </div><!-- /.box -->
            </div><!-- /.col -->
        </div><!-- /.row -->
    </section><!-- /.content -->
@endsection
