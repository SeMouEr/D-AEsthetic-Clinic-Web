@extends('layouts.admin')

@section('content')
<div class="max-w-4xl mx-auto space-y-6 pb-16">
    <x-admin.page-header title="Ubah Slide Banner" subtitle="Sesuaikan teks headline, foto slide, atau link CTA untuk slide ini." />
    
    @include('pages.admin.hero-slides.form', ['slide' => $slide])
</div>
@endsection
