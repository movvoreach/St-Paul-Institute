<!DOCTYPE html>
<html lang="km">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard | LMS')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Kantumruy+Pro:wght@400;500;600;700&family=Moul&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('backend/dist/css/khmer-font.css') }}?v={{ filemtime(public_path('backend/dist/css/khmer-font.css')) }}">
    <link rel="icon" type="image/png" href="{{ asset('backend/dist/img/spilogo.png') }}">
    <link rel="stylesheet" href="{{ asset('backend/plugins/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/dist/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-business.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-sidebar.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-sidebar.css')) }}">
    <link rel="stylesheet" href="{{ asset('backend/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/plugins/datatables-buttons/css/buttons.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-tables.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-tables.css')) }}">
    <link rel="stylesheet" href="{{ asset('backend/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">

    @stack('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-ui.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-ui.css')) }}">
    <style>
        /* Sidebar + layout frame live in backend/dist/css/admin-sidebar.css */

        body {
            font-family: var(--app-font);
        }

        h1,
        h2,
        h3,
        .h1,
        .h2,
        .h3,
        .main-sidebar .brand-text {
            font-family: var(--heading-font);
        }

        button,
        input,
        select,
        textarea,
        .select2-container,
        .dataTables_wrapper {
            font-family: var(--app-font) !important;
        }

        .form-control,
        .custom-select,
        .select2-container--bootstrap4 .select2-selection {
            border: 1px solid #ced4da;
            border-radius: 4px;
            box-shadow: none;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }

        .form-control:hover,
        .custom-select:hover,
        .select2-container--bootstrap4 .select2-selection:hover {
            border-color: #a9d6ef;
        }

        .form-control:focus,
        .custom-select:focus,
        .select2-container--bootstrap4.select2-container--focus .select2-selection,
        .select2-container--bootstrap4.select2-container--open .select2-selection {
            border-color: #a9d6ef;
            box-shadow: 0 0 0 0.2rem rgba(5, 104, 160, 0.25);
            outline: 0;
        }

        .form-control[readonly] {
            background-color: #ffffff;
            cursor: default;
        }

        .dataTables_wrapper {
            position: relative;
        }

        .modal-dialog > form {
            width: 100%;
        }

        .modal-content {
            border: 0;
            border-radius: 14px;
            box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.28);
        }

        .modal-header,
        .modal-footer {
            padding: 16px 22px;
        }

        .modal-body {
            padding: 20px 22px;
        }

        .modal-backdrop.show {
            opacity: 0.45;
        }

        .dataTables_processing,
        .dataTables_wrapper.is-searching::after {
            position: absolute;
            top: 55%;
            left: 50%;
            z-index: 10;
            min-width: 150px;
            padding: 10px 16px;
            color: #ffffff;
            text-align: center;
            background: rgba(5, 104, 160, 0.92);
            border-radius: 4px;
            box-shadow: 0 0.25rem 0.75rem rgba(0, 0, 0, 0.18);
            transform: translate(-50%, -50%);
        }

        .dataTables_wrapper.is-searching::after {
            content: "កំពុងស្វែងរក...";
        }

    </style>
</head>

<body class="hold-transition sidebar-mini layout-fixed">
    <div class="wrapper">
        @include('partials.header')
        @include('partials.sidebar')

        <div class="content-wrapper">
            <section class="content mt-5">
                <div class="container-fluid pt-3">
                    @yield('content')
                </div>
            </section>
        </div>

        @include('partials.footer')
    </div>

    @include('partials.logout-modal')

    <script src="{{ asset('backend/plugins/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/datatables-buttons/js/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/datatables-buttons/js/buttons.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/select2/js/select2.full.min.js') }}"></script>
    <script src="{{ asset('backend/dist/js/adminlte.min.js') }}"></script>
    <script src="{{ asset('backend/dist/js/admin-business.js') }}"></script>
    <script>
        $(function() {
            $('.select2bs4').select2({
                theme: 'bootstrap4'
            });

            // No sorting on row numbers / action buttons; keep the server's order.
            $('.datatable').each(function() {
                $(this).find('thead th').each(function() {
                    const label = $(this).text().trim();
                    if (label === '#' || label === 'ល.រ' || label === 'សកម្មភាព' || $(this).hasClass('no-sort')) {
                        $(this).attr('data-orderable', 'false');
                    }
                });
            });

            $('.datatable').DataTable({
                responsive: true,
                lengthChange: true,
                autoWidth: false,
                pageLength: 10,
                order: [],
                processing: true,
                language: {
                    processing: 'កំពុងដំណើរការ...',
                    search: '',
                    searchPlaceholder: 'ស្វែងរក...',
                    lengthMenu: 'បង្ហាញ _MENU_ ជួរ',
                    info: 'បង្ហាញ _START_ ដល់ _END_ នៃ _TOTAL_ ជួរ',
                    infoEmpty: 'មិនមានទិន្នន័យ',
                    infoFiltered: '(ចម្រាញ់ពី _MAX_ ជួរ)',
                    zeroRecords: 'រកមិនឃើញទិន្នន័យ',
                    emptyTable: 'មិនមានទិន្នន័យក្នុងតារាង',
                    paginate: {
                        first: 'ដំបូង',
                        previous: '‹ ថយក្រោយ',
                        next: 'បន្ទាប់ ›',
                        last: 'ចុងក្រោយ'
                    }
                },
                initComplete: function() {
                    // Hide an "actions" column that is empty for everyone (no edit/delete permission).
                    const api = this.api();
                    api.columns().every(function() {
                        const header = $(this.header()).text().trim();
                        if (header !== 'សកម្មភាព') return;
                        const empty = this.nodes().toArray().every(td => !td.querySelector('a, button, form, input, select'));
                        if (empty) this.visible(false);
                    });
                }
            }).on('preDraw.dt', function() {
                $(this).closest('.dataTables_wrapper').addClass('is-searching');
            }).on('draw.dt', function() {
                const wrapper = $(this).closest('.dataTables_wrapper');
                setTimeout(function() {
                    wrapper.removeClass('is-searching');
                }, 250);
            });
        });
    </script>

    @stack('scripts')
</body>

</html>
