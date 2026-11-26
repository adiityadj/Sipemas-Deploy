@props(['items'])

<dl {{ $attributes->class(['kpi-grid']) }} aria-label="Ringkasan statistik">
    @foreach ($items as $item)
        <div @class(['kpi-card', 'kpi-card--'.$item['tone']]) data-motion-reveal>
            <dt>{{ $item['label'] }}</dt>
            <dd>
                <span>{{ is_int($item['value']) ? number_format($item['value'], 0, ',', '.') : $item['value'] }}</span>
                <span class="kpi-icon"><x-ui-icon :name="$item['icon']" /></span>
            </dd>
        </div>
    @endforeach
</dl>
