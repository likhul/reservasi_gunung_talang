@extends('layouts.app')

@section('title', 'Informasi Cuaca | Gunung Talang')

@section('content')
    <div class="mb-3">
        <h1 class="h4 fw-bold mb-1">Informasi Cuaca Kawasan Puncak</h1>
        <p class="small text-muted mb-0">Prakiraan kawasan puncak Gunung Talang (2.597 mdpl) sebagai bahan pertimbangan persiapan pendakian.</p>
    </div>
    @include('partials.widget-cuaca')
@endsection
