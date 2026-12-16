@extends('layouts.admin')
@section('content')
    <style>
        .imagen {
            width: 100%;
            height: 220px;
            object-fit: cover;
        }
    </style>
    <div class="container">
        <h2 class="py-5 text-center">Peticiones Creadas</h2>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="mb-3">
            <a href="{{ route('admin.peticiones.create') }}" class="btn btn-success">Agregar Petición</a>
        </div>

        <div>
            @foreach($peticiones as $peticion)
                @php
                    $primerArchivo = $peticion->files->first();
                    $rutaImagen = null;

                    if ($primerArchivo) {
                        $rutaLimpia = ltrim($primerArchivo->file_path, '/');

                        if (file_exists(public_path('storage/' . $rutaLimpia))) {
                            $rutaImagen = asset('storage/' . $rutaLimpia);
                        } elseif (file_exists(public_path($rutaLimpia))) {
                            $rutaImagen = asset($rutaLimpia);
                        } elseif (file_exists(public_path('storage/peticiones/' . $primerArchivo->name))) {
                            $rutaImagen = asset('storage/peticiones/' . $primerArchivo->name);
                        } else {
                            $rutaImagen = asset('peticiones/' . $primerArchivo->name);
                        }
                    }
                @endphp

                <div class="card flex-row m-auto mb-3 overflow-hidden">
                    <div class="w-25 flex-shrink-0">
                        @if($rutaImagen)
                            <img class="card-img-left imagen" src="{{ $rutaImagen }}" alt="{{ $peticion->titulo }}"/>
                        @endif
                    </div>

                    <div class="card-body my-auto mx-4">
                        <h4 class="card-title h5 h4-sm">{{ $peticion->titulo }}</h4>
                        <p class="card-text">{{ $peticion->descripcion }}</p>

                        <p class="card-text"><strong>Destinatario:</strong> {{ $peticion->destinatario }}</p>
                        <p class="card-text"><strong>Firmantes:</strong> {{ $peticion->firmantes }}</p>
                        <p class="card-text"><strong>Estado:</strong> {{ $peticion->estado }}</p>

                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <a href="{{ route('admin.peticiones.show', $peticion->id) }}" class="btn btn-danger">Ver detalle</a>
                            <a href="{{ route('admin.peticiones.edit', $peticion->id) }}" class="btn btn-danger">Update</a>

                            <form method="POST" action="{{ route('admin.peticiones.estado', $peticion->id) }}" class="d-inline m-0">
                                @csrf
                                @method('PUT')
                                <button type="submit" class="btn btn-danger">Cambiar estado</button>
                            </form>

                            <form method="post" action="{{ route('admin.peticiones.delete', $peticion->id) }}" class="d-inline m-0">
                                @csrf
                                @method('DELETE')
                                <button onclick="return confirm('¿Estás seguro de que quieres eliminar esta petición?')" type="submit" class="btn btn-danger">Delete</button>
                            </form>
                        </div>

                    </div>
                </div>
            @endforeach

            @if ($peticiones instanceof \Illuminate\Pagination\LengthAwarePaginator)
                <div class="d-flex justify-content-center mt-4">
                    {{ $peticiones->onEachSide(1)->links('pagination::bootstrap-4') }}
                </div>
            @endif
        </div>
    </div>
@endsection
