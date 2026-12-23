@php $off = $total - $active; $pct = $total ? round($active / $total * 100) : 0; @endphp
<aside class="sa-rail">
    <div class="sa-donut" style="--p: {{ $pct }}%" role="img" aria-label="{{ $active }} of {{ $total }} active"><strong>{{ $total }}</strong></div>
    <div class="sa-card"><h2>Active</h2><div class="num">{{ $active }}</div></div>
    <div class="sa-card sa-card--sand"><h2>Disabled</h2><div class="num">{{ $off }}</div></div>
</aside>
