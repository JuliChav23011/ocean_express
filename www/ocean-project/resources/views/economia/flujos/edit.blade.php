@extends('layouts.app')

@section('title', 'Editar flujo de efectivo')

@section('content')

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

<div class="container-fluid py-4">

    <div class="mb-4">

        <h2 class="fw-bold">
            <i class="bi bi-pencil-square"></i>
            Editar flujo de efectivo
        </h2>

        <p class="text-muted">
            Modifique los datos del movimiento registrado.
        </p>

        <a href="{{ route('economia.flujos.index') }}"
           class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i>
            Regresar
        </a>

    </div>

    <div class="card shadow-sm border-0">

        <div class="card-body p-4">

            <form method="POST"
                  action="{{ route('economia.flujos.update', $flujo) }}">

                @csrf
                @method('PUT')

                @include('economia.flujos.form')

            </form>

        </div>

    </div>

</div>

@endsection
