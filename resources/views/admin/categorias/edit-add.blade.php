@extends('layouts.admin')

@section('content')
    @php
        $esEdicion = isset($categoria);
    @endphp



    <div class="container">
        <h2 class="py-5 text-center">
            {{ $esEdicion ? 'Editar Categoría' : 'Agregar Categoría' }}
        </h2>

        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card m-auto" style="max-width: 600px;">
            <div class="card-body p-4">
                <form
                    method="POST"
                    action="{{ $esEdicion ? route('admin.categorias.update', $categoria->id) : route('admin.categorias.store') }}"
                >
                    @csrf
                    @if ($esEdicion)
                        @method('PUT')
                    @endif

                    <div class="mb-3">
                        <label for="nombre" class="form-label"><strong>Nombre de la categoría</strong></label>
                        <input
                            type="text"
                            id="nombre"
                            name="nombre"
                            value="{{ old('nombre', $esEdicion ? $categoria->nombre : '') }}"
                            class="form-control @error('nombre') is-invalid @enderror"
                            maxlength="25"
                            required
                        >
                        @error('nombre')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <a href="{{ route('admin.categorias.index') }}" class="btn btn-secondary">Volver</a>
                        <button type="submit" class="btn {{ $esEdicion ? 'btn-primary' : 'btn-success' }}">
                            {{ $esEdicion ? 'Actualizar Categoría' : 'Guardar Categoría' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
