@php
    $ikon = $ikon ?? 'empty';
    $judul = $judul ?? 'Belum ada data.';
    $pesan = $pesan ?? null;
    $ctaLabel = $ctaLabel ?? null;
    $ctaUrl = $ctaUrl ?? null;
@endphp

<div class="gt-empty-state">
    <div class="mb-2 text-muted">
        @include('partials.icon', ['name' => $ikon, 'size' => 28])
    </div>
    <div class="fw-semibold text-body mb-1">{{ $judul }}</div>
    @if ($pesan)
        <p class="small text-muted mb-3">{{ $pesan }}</p>
    @endif
    @if ($ctaLabel && $ctaUrl)
        <a href="{{ $ctaUrl }}" class="btn btn-primary btn-sm">{{ $ctaLabel }}</a>
    @endif
</div>
