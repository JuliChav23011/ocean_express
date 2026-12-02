<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Iniciar sesión - Ocean Express</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body style="background-color: #f1f5f9;">

<div class="container min-vh-100 d-flex
            align-items-center justify-content-center">

    <div class="card border-0 shadow-sm"
         style="width: 100%; max-width: 420px;">

        <div class="card-body p-4 p-md-5">

            <h2 class="fw-bold text-center mb-2">
                Ocean Express
            </h2>

            <p class="text-muted text-center mb-4">
                Iniciar sesión
            </p>

            @if ($errors->any())
                <div class="alert alert-danger">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login.attempt') }}"
                  method="POST">

                @csrf

                <div class="mb-3">
                    <label class="form-label">
                        Correo electrónico
                    </label>

                    <input type="email"
                           name="email"
                           class="form-control"
                           value="{{ old('email') }}"
                           autocomplete="username"
                           required>
                </div>

                <div class="mb-4">
                    <label class="form-label">
                        Contraseña
                    </label>

                    <input type="password"
                           name="password"
                           class="form-control"
                           autocomplete="current-password"
                           required>
                </div>

                <button type="submit"
                        class="btn btn-primary w-100">
                    Iniciar sesión
                </button>

            </form>

        </div>
    </div>

</div>

</body>
</html>
