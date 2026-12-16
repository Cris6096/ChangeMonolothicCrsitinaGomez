@extends('layouts.admin')

@section('content')
    <style>
        .imagen {
            width: 100%;
            height: 100%;
        }
    </style>
    <div class="container">
        <h2 class="py-5 text-center">Categorías Creadas</h2>

        <div class="">
            {{-- Agregar categoría --}}
            <div class="mb-3">
                <a href="{{ route('admin.categorias.create') }}" class="btn btn-success">Agregar Categoría</a>
            </div>

            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @foreach($categorias as $categoria)
                <div class="card flex-row m-auto mb-2">
                    <div class="card-body my-auto mx-4">
                        <p class="card-text">{{ $categoria->nombre }}</p>
                    </div>

                    {{-- Botones de Editar y Eliminar --}}
                    <div class="card-body my-auto ml-auto">
                        <a href="{{ route('admin.categorias.edit', $categoria->id) }}" class="btn btn-primary mr-2">Editar</a>
                        <form action="{{ route('admin.categorias.delete', $categoria->id) }}" method="post">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">Eliminar</button>
                        </form>
                    </div>
                </div>
            @endforeach

            {!! $categorias->links() !!}
        </div>
    </div>
@endsection

