@if ($blogs->isEmpty())
    <p class="mt2">{{ __('Henüz blog yazısı yok.') }}</p>
@endif
<div class="row">
    @foreach ($blogs as $blog)
        <div class="col-lg-4">@include('blogs.partials.card')</div>
    @endforeach
</div>
<div class="mt2">{{ $blogs->links() }}</div>
