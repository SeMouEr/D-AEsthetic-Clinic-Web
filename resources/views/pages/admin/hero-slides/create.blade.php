@extends('layouts.admin')

@section('content')
<div class="max-w-4xl mx-auto space-y-6 pb-16">
    <x-admin.page-header title="Tambah Slide Banner" subtitle="Tambahkan foto slide baru beserta teks promosi untuk carousel beranda." />
    
    @include('pages.admin.hero-slides.form', ['slide' => $slide])
</div>
@endsection
