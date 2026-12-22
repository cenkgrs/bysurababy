@if ($blogs->isNotEmpty())
<div class="row mt5">
    <h5 class="mb-0">{{ __('Diğer Bloglar') }}</h5>
    @foreach ($blogs as $blog)
        <div class="col-lg-4">@include('blogs.partials.card')</div>
    @endforeach
</div>
@endif
