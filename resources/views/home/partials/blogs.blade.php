@if ($blogs->isNotEmpty())
    <h2 class="h5 color-primary text-center mt2 mb2">{{ __('Blog Yazıları') }}</h2>
    <div class="row">
        @foreach ($blogs as $blog)
            <div class="col-lg-4">@include('blogs.partials.card')</div>
        @endforeach
    </div>
@endif
