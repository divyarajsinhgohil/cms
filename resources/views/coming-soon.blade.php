@extends('layouts.app')

@section('content')
<div class="coming-soon-wrap animate-fade-up">
    <div class="card coming-soon-card text-center">
        <div class="card-body">
            <div class="coming-soon-icon mx-auto mb-4" aria-hidden="true">
                <i class="{{ $icon }}"></i>
            </div>

            <div class="campus-eyebrow text-primary mb-2">Coming soon</div>
            <h1 class="coming-soon-title mb-3">{{ $title }} is on its way</h1>
            <p class="coming-soon-text mx-auto mb-4">{{ $message }}</p>

            <div class="d-flex justify-content-center gap-2 flex-wrap">
                <a href="{{ route('dashboard') }}" class="btn btn-primary px-4">
                    <i class="fa-solid fa-house me-1" aria-hidden="true"></i> Back to dashboard
                </a>
                <button type="button" class="btn btn-outline-primary px-4" onclick="history.length > 1 ? history.back() : location.assign('{{ route('dashboard') }}')">
                    <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> Go back
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    .coming-soon-wrap { min-height: calc(100vh - 260px); display: flex; align-items: center; justify-content: center; }
    .coming-soon-card { width: 100%; max-width: 620px; padding: 2.5rem 1.5rem; }
    .coming-soon-icon { width: 84px; height: 84px; border-radius: 22px; display: grid; place-items: center;
        background: var(--bs-primary-bg-subtle); color: var(--cms-primary); font-size: 2.1rem; }
    .coming-soon-title { font-family: Georgia, serif; font-weight: 400; font-size: clamp(1.7rem, 3vw, 2.3rem); letter-spacing: -.02em; }
    .coming-soon-text { max-width: 460px; font-size: .95rem; color: var(--cms-text-muted); }
</style>
@endsection
