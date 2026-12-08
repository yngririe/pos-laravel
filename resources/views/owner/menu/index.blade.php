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

<div class="sa-table-wrap">
    @if(count($items))
    <table class="sa-table">
        <thead>
            <tr><th>Item</th><th>Category</th><th>Price</th><th>Discounted</th><th>20% price</th><th>10% price</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
        @foreach($items as $item)
            <tr>
                <td>
                    <div style="display:flex;align-items:center;gap:12px">
                        @if($item->image)<img src="{{ asset($item->image) }}" alt="" style="width:40px;height:40px;border-radius:10px;object-fit:cover">@endif
                        <strong>{{ $item->name }}</strong>
                    </div>
                </td>
                <td>{{ $item->category }}</td>
                <td>₱{{ number_format($item->price, 2) }}</td>
                <td>{{ $item->discounted_price !== null ? '₱' . number_format($item->discounted_price, 2) : '—' }}</td>
                <td>{{ $item->discounted_price_20 !== null ? '₱' . number_format($item->discounted_price_20, 2) : '—' }}</td>
                <td>{{ $item->discounted_price_10 !== null ? '₱' . number_format($item->discounted_price_10, 2) : '—' }}</td>
                <td>@if($item->is_active)<span class="sa-badge sa-badge--on">On menu</span>@else<span class="sa-badge sa-badge--off">Hidden</span>@endif</td>
                <td>
                    <div class="row-actions">
                        <a class="sa-btn sa-btn--ghost sa-btn--sm" href="{{ route('owner.menu.edit', $item->id) }}">Edit</a>
                        <form method="POST" action="{{ route('owner.menu.toggle', $item->id) }}">
                            @csrf
                            <button type="submit" class="sa-btn sa-btn--ghost sa-btn--sm">{{ $item->is_active ? 'Hide' : 'Show' }}</button>
                        </form>
                        <form method="POST" action="{{ route('owner.menu.destroy', $item->id) }}" onsubmit="return confirm('Delete this item? Past orders keep its name and price.')">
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
        <div class="sa-empty">No menu items yet. Add the first one.</div>
    @endif
</div>
@endsection
