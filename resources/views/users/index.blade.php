<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>CMS User</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
    <style>
        #users-table_wrapper {
            font-size: 0.875rem;
        }

        #users-table thead th,
        #users-table tbody td {
            padding: 0.5rem 0.625rem;
            vertical-align: top;
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen p-4 md:p-8">
    <div class="max-w-7xl mx-auto">
        <div class="bg-white rounded-xl shadow-md p-4 md:p-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-6">
                <div>
                    <h1 class="text-2xl font-semibold text-slate-800">CMS Manajemen User</h1>
                    <div class="px-3 py-1.5 rounded-md bg-slate-100 text-slate-700 text-xs md:text-sm">
                        Login sebagai: <span class="font-semibold">{{ auth()->user()->name }}</span>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 justify-end">
                    <button id="btn-add" type="button" class="px-4 py-2 rounded-md bg-emerald-600 text-white hover:bg-emerald-500">Tambah User</button>
                    <button id="btn-logout" type="button" class="px-4 py-2 rounded-md bg-slate-800 text-white hover:bg-slate-700">Logout</button>
                </div>
            </div>

            <div class="overflow-x-auto max-w-6xl mx-auto">
                <table id="users-table" class="display w-full text-sm">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Email</th>
                            <th>Nama</th>
                            <th>Foto Profil</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    <div id="user-modal" class="hidden fixed inset-0 bg-black/40 z-40 items-center justify-center p-4">
        <div class="bg-white w-full max-w-lg rounded-xl shadow-lg p-6">
            <h2 id="modal-title" class="text-xl font-semibold text-slate-800 mb-4">Tambah User</h2>

            <div id="form-alert" class="hidden mb-4 rounded-md p-3 text-sm"></div>

            <div class="space-y-4">
                <input type="hidden" id="user-id">

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="email">Email</label>
                    <input id="email" type="email" class="w-full rounded-md border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-slate-400">
                    <p id="error-email" class="text-sm text-red-600 mt-1"></p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="name">Nama</label>
                    <input id="name" type="text" class="w-full rounded-md border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-slate-400">
                    <p id="error-name" class="text-sm text-red-600 mt-1"></p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="password">Password</label>
                    <input id="password" type="password" class="w-full rounded-md border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-slate-400" placeholder="Wajib saat create, opsional saat update">
                    <p id="error-password" class="text-sm text-red-600 mt-1"></p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="profile_photo">Foto Profil</label>
                    <input id="profile_photo" type="file" accept="image/*" class="w-full rounded-md border border-slate-300 px-3 py-2">
                    <p id="error-profile_photo" class="text-sm text-red-600 mt-1"></p>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-2">
                <button id="btn-cancel" type="button" class="px-4 py-2 rounded-md border border-slate-300 text-slate-700 hover:bg-slate-100">Batal</button>
                <button id="btn-save" type="button" class="px-4 py-2 rounded-md bg-slate-800 text-white hover:bg-slate-700">Simpan</button>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $(function () {
            const csrfToken = $('meta[name="csrf-token"]').attr('content');
            let mode = 'create';

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            const table = $('#users-table').DataTable({
                processing: true,
                serverSide: true,
                pageLength: 10,
                order: [[1, 'asc']],
                ajax: {
                    url: '{{ route("users.datatable") }}',
                    type: 'GET'
                },
                columns: [
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        className: 'text-center font-medium text-slate-600',
                        render: function (_data, _type, _row, meta) {
                            return meta.row + meta.settings._iDisplayStart + 1;
                        }
                    },
                    { data: 'email', name: 'email' },
                    { data: 'name', name: 'name' },
                    {
                        data: 'photo_url',
                        orderable: false,
                        searchable: false,
                        render: function (value) {
                            if (!value) {
                                return '<div class="w-[100px] h-[100px] bg-slate-200 rounded flex items-center justify-center text-slate-500">No Image</div>';
                            }
                            return `<img src="${value}" alt="Foto Profil" class="w-[100px] h-[100px] object-cover rounded">`;
                        }
                    },
                    {
                        data: 'id',
                        orderable: false,
                        searchable: false,
                        render: function (id) {
                            return `
                                <div class="flex gap-2">
                                    <button class="btn-edit px-2.5 py-1 rounded bg-amber-500 text-white hover:bg-amber-400 text-xs" data-id="${id}">Edit</button>
                                    <button class="btn-delete px-2.5 py-1 rounded bg-red-600 text-white hover:bg-red-500 text-xs" data-id="${id}">Hapus</button>
                                </div>
                            `;
                        }
                    }
                ]
            });

            function resetForm() {
                $('#user-id').val('');
                $('#email').val('').prop('disabled', false);
                $('#name').val('');
                $('#password').val('');
                $('#profile_photo').val('');
                $('#error-email, #error-name, #error-password, #error-profile_photo').text('');
                $('#form-alert').addClass('hidden').text('').removeClass('bg-red-100 text-red-700 bg-emerald-100 text-emerald-700');
            }

            function showModal() {
                $('#user-modal').removeClass('hidden').addClass('flex');
            }

            function hideModal() {
                $('#user-modal').addClass('hidden').removeClass('flex');
            }

            function setAlert(message, isError = true) {
                const alertBox = $('#form-alert');
                alertBox.removeClass('hidden bg-red-100 text-red-700 bg-emerald-100 text-emerald-700');
                alertBox.addClass(isError ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700');
                alertBox.text(message);
            }

            function handleValidationErrors(errors) {
                $('#error-email').text(errors?.email?.[0] ?? '');
                $('#error-name').text(errors?.name?.[0] ?? '');
                $('#error-password').text(errors?.password?.[0] ?? '');
                $('#error-profile_photo').text(errors?.profile_photo?.[0] ?? '');
            }

            $('#btn-add').on('click', function () {
                mode = 'create';
                resetForm();
                $('#modal-title').text('Tambah User');
                showModal();
            });

            $('#btn-cancel').on('click', function () {
                hideModal();
            });

            $(document).on('click', '.btn-edit', function () {
                const id = $(this).data('id');
                mode = 'edit';
                resetForm();
                $('#modal-title').text('Edit User');

                $.ajax({
                    url: `/users/${id}`,
                    method: 'GET',
                    success: function (response) {
                        const user = response.data;
                        $('#user-id').val(user.id);
                        $('#email').val(user.email).prop('disabled', true);
                        $('#name').val(user.name);
                        showModal();
                    },
                    error: function (xhr) {
                        Swal.fire('Gagal', xhr.responseJSON?.message ?? 'Gagal mengambil data user.', 'error');
                    }
                });
            });

            $('#btn-save').on('click', function () {
                $('#error-email, #error-name, #error-password, #error-profile_photo').text('');
                $('#form-alert').addClass('hidden');

                const id = $('#user-id').val();
                const formData = new FormData();
                formData.append('name', $('#name').val());
                formData.append('password', $('#password').val());

                const photoFile = $('#profile_photo')[0].files[0];
                if (photoFile) {
                    formData.append('profile_photo', photoFile);
                }

                let url = '{{ route("users.store") }}';
                if (mode === 'create') {
                    formData.append('email', $('#email').val());
                } else {
                    url = `/users/${id}`;
                    formData.append('_method', 'PUT');
                }

                $.ajax({
                    url: url,
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (response) {
                        hideModal();
                        table.ajax.reload(null, false);
                        Swal.fire('Sukses', response.message, 'success');
                    },
                    error: function (xhr) {
                        if (xhr.status === 422 && xhr.responseJSON?.errors) {
                            handleValidationErrors(xhr.responseJSON.errors);
                            setAlert(xhr.responseJSON.message ?? 'Validasi gagal.');
                            return;
                        }

                        setAlert(xhr.responseJSON?.message ?? 'Terjadi kesalahan.');
                    }
                });
            });

            $(document).on('click', '.btn-delete', function () {
                const id = $(this).data('id');

                Swal.fire({
                    title: 'Hapus user?',
                    text: 'Data yang dihapus tidak bisa dikembalikan.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, hapus',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (!result.isConfirmed) {
                        return;
                    }

                    $.ajax({
                        url: `/users/${id}`,
                        method: 'POST',
                        data: {
                            _method: 'DELETE'
                        },
                        success: function (response) {
                            table.ajax.reload(null, false);
                            Swal.fire('Sukses', response.message, 'success');
                        },
                        error: function (xhr) {
                            Swal.fire('Gagal', xhr.responseJSON?.message ?? 'Gagal menghapus user.', 'error');
                        }
                    });
                });
            });

            $('#btn-logout').on('click', function () {
                $.ajax({
                    url: '{{ route("logout.ajax") }}',
                    method: 'POST',
                    success: function (response) {
                        window.location.href = response.data.redirect;
                    },
                    error: function () {
                        Swal.fire('Gagal', 'Logout gagal.', 'error');
                    }
                });
            });
        });
    </script>
</body>
</html>
