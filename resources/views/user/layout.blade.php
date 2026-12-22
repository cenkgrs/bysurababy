@extends('index')

@section('content')
    <div class="row mt2">
        @auth
            <div class="col-lg-2">
                @include('user.partials.user_management')
            </div>
        @endauth
        <div class="{{ auth()->check() ? 'col-lg-10' : 'col-lg-12' }}">
            @yield('account')
        </div>
    </div>
@endsection
