@if(count($operationCards))
<section class="ops-section" aria-labelledby="ops-heading">
    <div class="ops-section__head">
        <h2 id="ops-heading"><i class="fas fa-tasks" aria-hidden="true"></i> Operational attention</h2>
        <span>Live work queues</span>
    </div>
    <div class="ops-grid">
        @foreach($operationCards as $card)
            <a class="ops-card" href="{{ route($card['route'], $card['parameters'] ?? []) }}">
                <span class="ops-card__icon"><i class="fas fa-{{ $card['icon'] }}" aria-hidden="true"></i></span>
                <span class="ops-card__count">{{ number_format($card['count']) }}</span>
                <strong>{{ $card['label'] }}</strong>
                <small>{{ $card['hint'] }}</small>
                <span class="ops-card__link">Open queue <i class="fas fa-arrow-right" aria-hidden="true"></i></span>
            </a>
        @endforeach
    </div>
</section>
@endif
