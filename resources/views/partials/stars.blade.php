@php
    $ratingValue = (float) ($rating ?? 0);
    $filled = (int) round($ratingValue);
@endphp
<span class="stars" role="img" aria-label="Rated {{ number_format($ratingValue, 1) }} out of 5">
    @for($i = 1; $i <= 5; $i++)
        <svg class="star {{ $i <= $filled ? 'star-on' : '' }}" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M12 2.6l2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.4l-5.8 3.1 1.1-6.5L2.6 9.4l6.5-.9z"/></svg>
    @endfor
</span>
