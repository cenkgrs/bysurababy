@if ($marquee->isNotEmpty())
{{-- Şerit kesintisiz dönsün diye içerik iki kez yazılır; ekran okuyucu yalnızca ilkini okur. --}}
<div class="marquee">
    <div class="marquee-track">
        @foreach ([false, true] as $copy)
            <ul @if ($copy) aria-hidden="true" @endif>
                @for ($i = 0; $i < max(1, (int) ceil(8 / $marquee->count())); $i++)
                    @foreach ($marquee as $text)
                        <li @if ($i > 0) aria-hidden="true" @endif>{{ $text }}</li>
                    @endforeach
                @endfor
            </ul>
        @endforeach
    </div>
</div>
@endif
