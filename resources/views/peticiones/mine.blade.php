@extends('layouts.public')

@section('title', 'Change.org - Mis peticiones')

@section('content')
    <!-- CABECERA -->
    <header class="mt-2 text-md-center">
        <h1 class="titulo-peticiones">Mis peticiones</h1>
    </header>

    <!-- LISTADO -->
    <section class="mt-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="h4 fw-bold mb-0">
                Tus peticiones
                @if ($peticiones->total())
                    <span class="text-muted fw-normal">({{ $peticiones->total() }})</span>
                @endif
            </h2>
        </div>

        <div class="row">
            @forelse ($peticiones as $peticion)
                @php
                    $archivo = $peticion->files->first();
                    $urlImagen = $peticion->imagen_url;

                    if ($archivo) {
                        $rutaLimpia = ltrim($archivo->file_path, '/');

                        if (file_exists(public_path('storage/' . $rutaLimpia))) {
                            $urlImagen = asset('storage/' . $rutaLimpia);
                        } elseif (file_exists(public_path($rutaLimpia))) {
                            $urlImagen = asset($rutaLimpia);
                        } elseif (file_exists(public_path('storage/peticiones/' . $archivo->name))) {
                            $urlImagen = asset('storage/peticiones/' . $archivo->name);
                        } else {
                            $urlImagen = asset('peticiones/' . $archivo->name);
                        }
                    }
                @endphp

                <div class="col-12 col-md-6 col-lg-3 mb-4">
                    <div class="card h-100 tarjeta-pet">
                        <div class="position-relative">
                            <a href="{{ route('peticiones.show', $peticion->id) }}">
                                <img src="{{ $urlImagen }}" class="card-img-top" alt="{{ $peticion->titulo }}">
                            </a>
                            <a href="{{ route('peticiones.show', $peticion->id) }}" class="flecha-card d-none d-md-flex">
                                <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                        <div class="card-body">
                            <span class="patrocinada">Creada por ti</span>
                            <h5 class="titulo-pet mt-1">{{ $peticion->titulo }}</h5>
                            <p class="text-muted small mb-2">{{ $peticion->categoria?->nombre }}</p>
                            <p class="firmas mb-0"><i class="bi bi-pen"></i> {{ $peticion->firmantes }} firmas</p>
                        </div>
                        <div class="card-footer bg-white border-0 d-flex flex-wrap gap-2">
                            <a href="{{ route('peticiones.show', $peticion->id) }}"
                               class="btn btn-outline-secondary text-dark fw-bold flex-fill">Ver</a>
                            <a href="{{ route('peticiones.edit', $peticion->id) }}"
                               class="btn btn-outline-secondary text-dark fw-bold flex-fill">Editar</a>

                            @if (Auth::id() === $peticion->user_id)
                                <form method="POST"
                                      action="{{ route('peticiones.delete', $peticion->id) }}"
                                      class="w-100"
                                      onsubmit="return confirm('¿Seguro que quieres eliminar esta petición y sus imágenes?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger fw-bold w-100">
                                        <i class="bi bi-trash"></i> Eliminar
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card tarjeta-explorar text-center py-5">
                        <i class="bi bi-inbox icono-explorar"></i>
                        <p class="fw-bold fs-5 mb-1">No tienes ninguna petición creada</p>
                        <p class="text-muted mb-4">Empieza creando tu primera petición.</p>
                    </div>
                </div>
            @endforelse
        </div>

        @if ($peticiones instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <div class="d-flex justify-content-center mt-4">
                {{ $peticiones->onEachSide(1)->links('pagination::bootstrap-4') }}
            </div>
        @endif
    </section>
@endsection
