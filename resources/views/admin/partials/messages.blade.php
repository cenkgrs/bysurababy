@if (session('success_message'))
    <div class="alert alert-success" role="status">{{ session('success_message') }}</div>
@endif

@if (session('error_message'))
    <div class="alert alert-danger" role="alert">{{ session('error_message') }}</div>
@endif

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif
