@extends('layouts.admin')

@section('content')
<div class="max-w-3xl mx-auto space-y-6 pb-16">
    <x-admin.page-header title="Ubah Profil Tim" subtitle="Perubahan yang disimpan akan tersinkron ke halaman Tentang Klinik." />
    @include('pages.admin.team-members.form', ['member' => $member])
</div>
@endsection
