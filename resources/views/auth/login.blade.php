<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login - CMS User</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-xl shadow-md p-6">
        <h1 class="text-2xl font-semibold text-slate-800 mb-1">Login CMS User</h1>
        <p class="text-sm text-slate-500 mb-6">Masuk menggunakan email dan password.</p>

        <div id="login-alert" class="hidden mb-4 rounded-md p-3 text-sm"></div>

        <div class="space-y-4">
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input id="email" type="email" class="w-full rounded-md border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-slate-400" placeholder="nama@email.com">
                <p id="error-email" class="text-sm text-red-600 mt-1"></p>
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                <input id="password" type="password" class="w-full rounded-md border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-slate-400" placeholder="********">
                <p id="error-password" class="text-sm text-red-600 mt-1"></p>
            </div>
            <button id="btn-login" type="button" class="w-full bg-slate-800 text-white rounded-md py-2.5 font-medium hover:bg-slate-700 transition">Masuk</button>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
        $(function () {
            const csrfToken = $('meta[name="csrf-token"]').attr('content');

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            function resetErrors() {
                $('#error-email').text('');
                $('#error-password').text('');
            }

            function showAlert(message, isError = true) {
                const alertBox = $('#login-alert');
                alertBox.removeClass('hidden bg-red-100 text-red-700 bg-emerald-100 text-emerald-700');
                alertBox.addClass(isError ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700');
                alertBox.text(message);
            }

            $('#btn-login').on('click', function () {
                resetErrors();
                showAlert('', false);
                $('#login-alert').addClass('hidden');

                $.ajax({
                    url: '{{ route("login.ajax") }}',
                    method: 'POST',
                    data: {
                        email: $('#email').val(),
                        password: $('#password').val()
                    },
                    success: function (response) {
                        showAlert(response.message, false);
                        window.location.href = response.data.redirect;
                    },
                    error: function (xhr) {
                        if (xhr.status === 422 && xhr.responseJSON?.errors) {
                            const errors = xhr.responseJSON.errors;
                            if (errors.email) {
                                $('#error-email').text(errors.email[0]);
                            }
                            if (errors.password) {
                                $('#error-password').text(errors.password[0]);
                            }
                            showAlert(xhr.responseJSON.message ?? 'Validasi gagal.');
                            return;
                        }

                        showAlert(xhr.responseJSON?.message ?? 'Login gagal, silakan coba lagi.');
                    }
                });
            });
        });
    </script>
</body>
</html>
