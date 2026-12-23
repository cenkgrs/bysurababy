@if ($blogs->isNotEmpty())
<h2 class="section-title">{{ __('Diğer Bloglar') }}</h2>
<div class="row">
    @foreach ($blogs as $blog)
        <div class="col-lg-4">@include('blogs.partials.card')</div>
    @endforeach
</div>
@endif
