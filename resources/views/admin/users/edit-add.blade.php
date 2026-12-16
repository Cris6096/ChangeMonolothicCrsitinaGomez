@extends('layouts.admin')

@section('content')
    @php
        $esEdicion = isset($user);
    @endphp

    <div class="container">
        <h2 class="py-5 text-center">
            {{ $esEdicion ? 'Editar Usuario' : 'Agregar Usuario' }}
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
                    action="{{ $esEdicion ? route('admin.users.update', $user->id) : route('admin.users.store') }}"
                >
                    @csrf
                    @if ($esEdicion)
                        @method('PUT')
                    @endif

                    <div class="mb-3">
                        <label for="name" class="form-label"><strong>Nombre</strong></label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name', $esEdicion ? $user->name : '') }}"
                            class="form-control @error('name') is-invalid @enderror"
                            required
                        >
                        @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label"><strong>Email</strong></label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email', $esEdicion ? $user->email : '') }}"
                            class="form-control @error('email') is-invalid @enderror"
                            required
                        >
                        @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">
                            <strong>Contraseña</strong>
                            @if ($esEdicion)
                                <small class="text-muted">(déjala en blanco para no cambiarla)</small>
                            @endif
                        </label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            {{ $esEdicion ? '' : 'required' }}
                        >
                        @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label"><strong>Confirmar contraseña</strong></label>
                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            class="form-control"
                            {{ $esEdicion ? '' : 'required' }}
                        >
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Volver</a>
                        <button type="submit" class="btn {{ $esEdicion ? 'btn-primary' : 'btn-success' }}">
                            {{ $esEdicion ? 'Actualizar Usuario' : 'Guardar Usuario' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
