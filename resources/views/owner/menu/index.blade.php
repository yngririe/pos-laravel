@extends('owner.layout')
@section('title', 'Menu')

@section('content')
<div class="sa-head">
    <div>
        <h1>Menu</h1>
        <p>The master menu shared by all your branches. Hiding an item here hides it in every branch. Prices set here are the default for every branch.</p>
    </div>
    <a class="sa-btn" href="{{ route('owner.menu.create') }}">Add item</a>
</div>

@if(count($branches))
    <nav class="ow-chips" aria-label="Branch prices">
        <a href="{{ route('owner.menu.index') }}" @if(!$branch) aria-current="true" @endif>All branches</a>
        @foreach($branches as $b)
            <a href="{{ route('owner.menu.index', ['branch' => $b->id]) }}" @if($branch && $branch->id === $b->id) aria-current="true" @endif>{{ $b->name }}</a>
        @endforeach
    </nav>
@endif

<div class="sa-table-wrap">
    @if(count($items))
    <table class="sa-table">
        <thead>
            <tr><th>Item</th><th>Category</th><th>Price</th><th>Discount prices</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
        @foreach($items as $item)
            <tr>
                <td>
                    <div style="display:flex;align-items:center;gap:12px">
                        @if($item->image)<img src="{{ asset($item->image) }}" alt="" style="width:40px;height:40px;border-radius:10px;object-fit:cover">@endif
                        <strong>{{ $item->name }}</strong>
                        @if($item->tag)<span class="sa-badge sa-badge--off">{{ $item->tag }}</span>@endif
                    </div>
                </td>
                <td>{{ $item->category }}</td>
                <td>₱{{ number_format($item->price, 2) }}</td>
                <td>
                    @php $deals = array_filter(['Discounted' => $item->discounted_price, '20% off' => $item->discounted_price_20, '10% off' => $item->discounted_price_10], fn ($v) => $v !== null); @endphp
                    @forelse($deals as $label => $value)<div>{{ $label }}: ₱{{ number_format($value, 2) }}</div>@empty None @endforelse
                </td>
                <td>@if($item->is_active)<span class="sa-badge sa-badge--on">On menu</span>@else<span class="sa-badge sa-badge--off">Hidden</span>@endif</td>
                <td>
                    <div class="row-actions">
                        <a class="sa-btn sa-btn--ghost sa-btn--sm" href="{{ route('owner.menu.edit', $item->id) }}">Edit</a>
                        <form method="POST" action="{{ route('owner.menu.toggle', $item->id) }}">
                            @csrf
                            <button type="submit" class="sa-btn sa-btn--ghost sa-btn--sm">{{ $item->is_active ? 'Hide' : 'Show' }}</button>
                        </form>
                        <form method="POST" action="{{ route('owner.menu.destroy', $item->id) }}" data-confirm="Delete this item? Past orders keep its name and price.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="sa-btn sa-btn--sm sa-btn--danger">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @else
        <div class="sa-empty"><p>No menu items yet.</p><a class="sa-btn" href="{{ route('owner.menu.create') }}">Add menu item</a></div>
    @endif
</div>
@endsection
