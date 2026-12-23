@extends('index')

@section('content')
    <div class="{{ auth()->check() ? 'info-page' : '' }}">
        @auth
            @include('user.partials.user_management')
        @endauth
        <div>
            @yield('account')
        </div>
    </div>
@endsection
