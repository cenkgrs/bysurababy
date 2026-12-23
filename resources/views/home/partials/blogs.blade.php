@if ($blogs->isNotEmpty())
<div class="home-section">
    @include('home.partials.section_head', ['text' => __('Blog Yazıları'), 'link' => route('blogs')])
    <div class="row">
        @foreach ($blogs as $blog)
            <div class="col-lg-4">@include('blogs.partials.card')</div>
        @endforeach
    </div>
</div>
@endif
