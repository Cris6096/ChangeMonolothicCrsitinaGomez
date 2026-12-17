<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración</title>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700;900&display=swap" rel="stylesheet">
    <link href="{{ asset('estilos.css') }}" rel="stylesheet">
</head>
<body>
<div id="app">
    <!-- Barra de navegación -->
    <nav class="navbar navbar-expand-md navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="{{ route('admin.peticiones.index') }}">
               Volver a Inicio
            </a>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Menú lateral -->
            <nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-danger sidebar d-flex">
                <div class="position-sticky">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="btn btn-light" href="{{ route('admin.peticiones.index') }}">
                                Peticiones
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-light" href="{{ route('admin.categorias.index') }}">
                                Categorías
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-light" href="{{ route('admin.users.index') }}">
                                Usuarios
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-light">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="btn btn-light">Cerrar sesión</button>
                                </form>
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Contenido principal -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                @yield('content')
            </main>
        </div>
    </div>
</div>


</body>
</html>
