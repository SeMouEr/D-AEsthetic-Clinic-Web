@extends('components.layouts.public')

@section('content')
    <div class="flex items-center justify-center min-h-[calc(100vh-160px)] py-12 px-4 bg-surface-muted">
        <div class="w-full max-w-md p-6 sm:p-8 bg-surface-raised border border-border-default rounded-lg shadow-none">
            @yield('auth-content')
        </div>
    </div>
@endsection
