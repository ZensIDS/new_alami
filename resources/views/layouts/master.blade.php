<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title')</title>
    <!-- Tell the browser to be responsive to screen width -->
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">

    <link rel="icon" href="{{ $companyLogo }}" type="image/png">
    @laravelPWA
    @auth
        @php
            // Identitas offline: hash 64 karakter (hex) per user. Dipakai service worker untuk
            // memisahkan cache antar user dan antrean offline antar akun.
            $offlineUserScope = hash_hmac('sha256', 'alami-offline-user:'.auth()->id(), (string) config('app.key'));
            $offlineWarmUrls = [];
            foreach ([
                'dashboard', 'penjualan.branch-index', 'penjualan.create', 'refund.index', 'refund.create',
                'customer-penjualan.index', 'customer-penjualan.create', 'customer-penjualan.options',
            ] as $offlineRouteName) {
                if (\Illuminate\Support\Facades\Route::has($offlineRouteName)) {
                    $offlineWarmUrls[] = route($offlineRouteName, [], false);
                }
            }
        @endphp
        <meta name="offline-user-scope" content="{{ $offlineUserScope }}">
        <meta name="offline-warm-urls" content="{{ json_encode($offlineWarmUrls) }}">
    @endauth

    <!-- Bootstrap 3.3.5 -->
    <link rel="stylesheet" href="{{ asset('assets/adminlte/bootstrap/css/bootstrap.min.css') }}">
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('assets/adminlte/plugins/datatables/dataTables.bootstrap.css') }}">
    <link rel="stylesheet"
        href="{{ asset('assets/adminlte/plugins/datatables/extensions/Responsive/css/dataTables.responsive.css') }}">
    <!-- Datetimepicker -->
    <link href="{{ asset('assets/adminlte/plugins/datepicker/bootstrap-datepicker.min.css') }}" rel="stylesheet"
        type="text/css" />
    <link href="{{ asset('assets/adminlte/plugins/datepicker/datepicker3.css') }}" rel="stylesheet" type="text/css" />
    <!-- Daterangepicker -->
    <link href="{{ asset('assets/adminlte/plugins/daterangepicker/daterangepicker-bs3.css') }}" rel="stylesheet"
        type="text/css" />

    <!-- Ionicons -->
    <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.4.0/css/font-awesome.min.css">
    <!-- Select2 -->
    <link rel="stylesheet" href="{{ asset('assets/adminlte/plugins/select2/select2.min.css') }}">
    <!-- Theme style -->
    {{-- <link rel="stylesheet" href="{{ asset('/AdminLTE-2/dist/css/AdminLTE.min.css') }}"> --}}
    <!-- AdminLTE Skins. Choose a skin from the css/skins folder instead of downloading all of them to reduce the load. -->
    {{-- <link rel="stylesheet" href="{{ asset('/AdminLTE-2/dist/css/skins/_all-skins.min.css') }}"> --}}

    <!-- Google Font -->
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600,700,300italic,400italic,600italic">
    <!-- Theme style -->
    <link rel="stylesheet" href="{{ asset('assets/zenTheme/css/AdminLTE.min.css') }}">
    <!-- Skins -->
    <link rel="stylesheet" href="{{ asset('assets/zenTheme/css/_all-skins.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/zenTheme/css/custom.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/zenTheme/css/admin-style.css') }}">
    @viteReactRefresh
    @vite(['resources/js/app.js'])
</head>

<body class="hold-transition skin-purple sidebar-mini @yield('body_class')">
    <div id="offline-sync-indicator" class="alert alert-info" role="status" aria-live="polite"
        style="display:none; position:fixed; right:16px; bottom:16px; z-index:9999; margin:0; max-width:360px; box-shadow:0 2px 8px rgba(0,0,0,.2);">
        <span id="offline-sync-label">Online</span>
        <button type="button" id="offline-sync-button" class="btn btn-xs btn-default" style="display:none; margin-left:8px;">
            Sinkronkan sekarang
        </button>
        <button type="button" id="offline-discard-button" class="btn btn-xs btn-danger" style="display:none; margin-left:8px;">
            Hapus data gagal
        </button>
    </div>
    <div class="wrapper">
        @include('sweetalert::alert')

        <!-- Main Header -->
        <header class="main-header">

            <!-- Logo -->
            <a href="/" class="logo">
                <!-- mini logo for sidebar mini 50x50 pixels -->
                <span class="logo-mini"><b>ALAMI</b></span>
                <!-- logo for regular state and mobile devices -->
                <span class="logo-lg"><b>PR. Tunas Mandiri</b></span>
            </a>

            <!-- Header Navbar -->
            <nav class="navbar navbar-static-top" role="navigation">
                <!-- Sidebar toggle button-->
                <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">
                    <span class="sr-only">Toggle navigation</span>
                </a>
                <!-- Navbar Right Menu -->
                <div class="navbar-custom-menu">
                    <ul class="nav navbar-nav">
                        @if (auth()->user()->role != 'staff-outlet')
                        <!-- Notifications -->
                        <li class="dropdown notifications-menu">
                            <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                                <i class="fa fa-bell-o"></i>
                                @if(isset($lowStockCount) && $lowStockCount > 0)
                                <span class="label label-danger">{{ $lowStockCount }}</span>
                                @endif
                            </a>
                            <ul class="dropdown-menu" style="width: 400px;">
                                <li class="header">{{ $lowStockCount ?? 0 }} produk hampir habis</li>
                                <li>
                                    <ul class="menu" style="max-height:300px;overflow-y:auto;">
                                        @if(isset($lowStockProducts))
                                        @foreach($lowStockProducts as $product)
                                        <li>
                                            <a href="{{ route('product.index') }}">
                                                <i class="fa fa-warning text-yellow"></i>
                                                <b>{{ $product->name }}</b> — hampir habis, stock <span class="text-danger">{{ $product->available_stock_qty }}</span>/{{ $product->effective_min_qty }}
                                            </a>
                                        </li>
                                        @endforeach
                                        @endif
                                    </ul>
                                </li>
                            </ul>
                        </li>
                        @endif
                        <!-- User Account Menu -->
                        <li class="dropdown user user-menu">
                            <!-- Menu Toggle Button -->
                            <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                                <!-- The user image in the navbar-->
                                <img src="{{ $companyLogo }}" class="user-image" alt="Logo">
                                <!-- hidden-xs hides the username on small devices so only the image appears. -->
                                <span class="hidden-xs">{{ Auth::user()->name }}</span>
                            </a>
                            <ul class="dropdown-menu">
                                <!-- Menu Footer-->
                                <li class="user-footer">
                                    <div class="pull-left">
                                        <a href="{{ route('profile.edit') }}" class="btn btn-default btn-flat">
                                            Ganti Password
                                        </a>
                                    </div>
                                    <div class="pull-right">
                                        <form action="{{ route('logout') }}" method="POST" data-offline-skip="true"
                                            data-clear-offline-cache="true">
                                            @csrf
                                            <button class="btn btn-default btn-flat">Logout</button>
                                        </form>
                                    </div>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </nav>
        </header>
        @include('layouts.sidebar')

        <!-- Content Wrapper. Contains page content -->
        <div class="content-wrapper">
            @yield('container')
        </div><!-- /.content-wrapper -->

        <!-- Main Footer -->
        <footer class="main-footer">
            <strong>
                Copyright &copy; {{ date('Y') }} POS | Developed by <a href="#">PT. Decaaindo. Surya
                    Persada</a>.
            </strong>
            <!-- Default to the left -->

        </footer>
    </div><!-- ./wrapper -->

    <!-- REQUIRED JS SCRIPTS -->

    <!-- jQuery 2.1.4 -->
    <script src="{{ asset('assets/adminlte/plugins/jQuery/jQuery-2.1.4.min.js') }}"></script>
    <!-- Bootstrap 3.3.5 -->
    <script src="{{ asset('assets/adminlte/bootstrap/js/bootstrap.min.js') }}"></script>
    <!-- Select2 -->
    <script src="{{ asset('assets/adminlte/plugins/select2/select2.full.min.js') }}"></script>
    <!-- Datepicker -->
    <script src="{{ asset('assets/adminlte/plugins/datepicker/bootstrap-datepicker.min.js') }}"></script>
    <!-- AdminLTE App -->
    <script src="{{ asset('assets/adminlte/dist/js/app.min.js') }}"></script>
    <!-- DataTables -->
    <script src="{{ asset('assets/adminlte/plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/adminlte/plugins/datatables/dataTables.bootstrap.min.js') }}"></script>
    <!-- SlimScroll -->
    <script src="{{ asset('assets/adminlte/plugins/slimScroll/jquery.slimscroll.min.js') }}"></script>
    <!-- FastClick -->
    <script src="{{ asset('assets/adminlte/plugins/fastclick/fastclick.min.js') }}"></script>
    <!-- bootstrap time picker -->
    <script src="{{ asset('assets/adminlte/plugins/datepicker/bootstrap-datepicker.min.js') }}"></script>
    <script src="{{ asset('assets/adminlte/plugins/datepicker/bootstrap-datepicker.js') }}"></script>
    <!-- datetimerange -->
    <script src="{{ asset('assets/adminlte/plugins/daterangepicker/moment.js') }}"></script>
    <script src="{{ asset('assets/adminlte/plugins/daterangepicker/daterangepicker.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/moment/moment.min.js"></script>
    <!-- page script -->
    <script>
        window.normalizeNumericInput = function(value) {
            return String(value ?? '').replace(/[^\d]/g, '');
        };

        window.formatNumberWithCommas = function(value) {
            var digits = window.normalizeNumericInput(value);
            return digits ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, ',') : '';
        };

        $(function() {
            $(".select2").select2();
            $("#example1").DataTable();

            //Date picker
            $('#datepicker').datepicker({
                autoclose: true
            });

            $('.rupiah-input').each(function() {
                $(this).val(window.formatNumberWithCommas($(this).val()));
            });
        });

        $(document).on('input', 'input[type="number"]', function() {
            var value = $(this).val();
            if (value === '' || value === null) {
                return;
            }

            var stripped = String(value).replace(/^0+(?=\d)/, '');
            if (stripped !== value) {
                $(this).val(stripped);
            }
        });

        $(document).on('input', '.rupiah-input', function() {
            $(this).val(window.formatNumberWithCommas($(this).val()));
        });

        $(document).on('submit', 'form', function() {
            $(this).find('.rupiah-input').each(function() {
                $(this).val(window.normalizeNumericInput($(this).val()));
            });
        });
    </script>
    <script src="{{ asset('js/offline-queue.js') }}"></script>
    @yield('page-script')
</body>

</html>
