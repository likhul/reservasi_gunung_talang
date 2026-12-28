@extends('layouts.app')

@section('title', 'Informasi Cuaca | Gunung Talang')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-1">Informasi Cuaca Kawasan Puncak</h1>
            <p class="small text-muted mb-0">Prakiraan kawasan puncak Gunung Talang (2.597 mdpl) sebagai bahan pertimbangan persiapan pendakian.</p>
        </div>
    </div>
    @include('partials.widget-cuaca', ['tanpaKartu' => true])
@endsection
