@extends('layouts.master')

@section('title', 'Documentos')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/documentos.css') }}">
@endpush

@section('content')
@php
    $usuario = auth()->user();
    $nombreCompleto = trim((string) ($usuario->name ?? ''));
    $primerNombre = $nombreCompleto !== '' ? explode(' ', $nombreCompleto)[0] : '';
    $hora = now()->hour;
    $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
@endphp

<div class="doc-app" id="docApp" data-anio="{{ $datos['anio'] ?? now()->year }}">
    <section class="doc-main" aria-label="Estadística de unidades">
        <header class="doc-saludo">
            <div class="doc-saludo-acentos" aria-hidden="true">
                <span></span>
                <span></span>
                <span></span>
            </div>
            <div class="doc-saludo-fila">
                <div>
                    <h1 class="doc-saludo-titulo">{{ $saludo }}{{ $primerNombre ? ', ' . $primerNombre : '' }}</h1>
                    <p class="doc-saludo-sub">Resumen de tu actividad de los últimos 7 días.</p>
                </div>
                <span class="doc-saludo-fecha">
                    <i class="fas fa-calendar-day" aria-hidden="true"></i>
                    {{ now()->format('d/m/Y') }}
                </span>
            </div>
        </header>

        <header class="doc-topbar">
            <label class="doc-buscador" for="docBuscar">
                <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                <span class="doc-sr-only">Buscar unidad</span>
                <input
                    type="search"
                    id="docBuscar"
                    placeholder="Buscar unidad en el detalle del mes..."
                    autocomplete="off"
                >
            </label>
        </header>

        <nav class="doc-migas" id="docMigas" aria-label="Migas de pan"></nav>

        <div id="docContenido" class="doc-contenido" aria-live="polite"></div>
    </section>

    @include('documentos.partials.panel')
</div>

<script id="doc-datos" type="application/json">{!! json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endsection

@push('scripts')
<script src="{{ asset('js/documentos/utilidades.js') }}"></script>
<script src="{{ asset('js/documentos/graficas.js') }}"></script>
<script src="{{ asset('js/documentos/componentes.js') }}"></script>
<script src="{{ asset('js/documentos/app.js') }}"></script>
@endpush
