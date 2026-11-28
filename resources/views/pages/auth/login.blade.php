@extends('components.layouts.public')

@section('title', "Masuk — " . ($clinicContact['name'] ?? "D'AEsthetic Clinic by dr. Eny"))

@section('content')
<script>
    // Redirect back to the page before (or home) and open the login modal
    (function () {
        var ref = document.referrer;
        var origin = window.location.origin;
        // Only use referrer if it belongs to the same origin and is not the login/register page
        if (ref && ref.startsWith(origin) && !ref.includes('/login') && !ref.includes('/register')) {
            window.location.replace(ref + (ref.includes('?') ? '&' : '?') + 'modal=login');
        } else {
            window.location.replace(origin + '/?modal=login');
        }
    }());
</script>
<noscript>
    <meta http-equiv="refresh" content="0;url=/?modal=login">
</noscript>
@endsection
