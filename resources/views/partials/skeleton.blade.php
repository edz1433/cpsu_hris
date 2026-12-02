{{--
    Skeleton placeholder (styles: template/dist/css/skeleton.css).
      @include('partials.skeleton', ['type' => 'doc', 'label' => 'Preparing the DTR...'])
      @include('partials.skeleton', ['type' => 'cards', 'count' => 6])
    type:  doc   - a printed page (DTR, leave card, reports)
           cards - a grid of cards
    class: extra classes for each card (cards only)
--}}
@php
    $skType = $type ?? 'cards';
    $skLabel = $label ?? 'Loading...';
    $skCount = $count ?? 4;
    $skClass = $class ?? '';
@endphp

@if ($skType === 'doc')
    <div class="sk-wrap" role="status">
        <span class="sr-only">{{ $skLabel }}</span>
        <div class="sk-doc" aria-hidden="true">
            <div class="sk-doc-head">
                <span class="sk sk-circle"></span>
                <span class="sk sk-line is-mid" style="width:55%"></span>
                <span class="sk sk-line is-short" style="width:38%"></span>
                <span class="sk sk-line is-tiny" style="width:28%"></span>
            </div>
            <span class="sk sk-line is-mid"></span>
            <span class="sk sk-line is-short"></span>
            <div class="sk-doc-table">
                @for ($i = 0; $i < 5; $i++)<span class="sk is-head"></span>@endfor
                @for ($i = 0; $i < 40; $i++)<span class="sk"></span>@endfor
            </div>
        </div>
        <div class="sk-doc-label" aria-hidden="true">{{ $skLabel }}</div>
    </div>
@else
    @for ($i = 0; $i < $skCount; $i++)
        <div class="sk-card {{ $skClass }}">
            @if ($i === 0)<span class="sr-only" role="status">{{ $skLabel }}</span>@endif
            <div class="sk-card-head">
                <span class="sk sk-circle"></span>
                <div>
                    <span class="sk sk-line is-mid"></span>
                    <span class="sk sk-line is-short"></span>
                </div>
            </div>
            <span class="sk sk-line"></span>
            <span class="sk sk-line is-mid"></span>
        </div>
    @endfor
@endif
