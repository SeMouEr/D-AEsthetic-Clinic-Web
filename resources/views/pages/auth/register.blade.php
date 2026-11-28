@extends('components.layouts.public')

@section('title', "Daftar — " . ($clinicContact['name'] ?? "D'AEsthetic Clinic by dr. Eny"))

@section('content')
<script>
    // Redirect back to the page before (or home) and open the register modal
    (function () {
        var ref = document.referrer;
        var origin = window.location.origin;
        if (ref && ref.startsWith(origin) && !ref.includes('/login') && !ref.includes('/register')) {
            window.location.replace(ref + (ref.includes('?') ? '&' : '?') + 'modal=register');
        } else {
            window.location.replace(origin + '/?modal=register');
        }
    }());
</script>
<noscript>
    <meta http-equiv="refresh" content="0;url=/?modal=register">
</noscript>
@endsection
