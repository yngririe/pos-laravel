@extends('owner.layout')
@section('title', $item ? 'Edit menu item' : 'Add menu item')

@section('content')
<div class="sa-head">
    <div>
        <h1>{{ $item ? 'Edit menu item' : 'Add menu item' }}</h1>
        <p>These are the default prices for every branch.</p>
    </div>
</div>

<section class="sa-panel">
    <form class="sa-form" method="POST" enctype="multipart/form-data" action="{{ $item ? route('owner.menu.update', $item) : route('owner.menu.store') }}">
        @csrf
        @if($item) @method('PUT') @endif

        <div class="sa-grid">
            <div class="sa-field">
                <label for="name">Name *</label>
                <input id="name" name="name" value="{{ old('name', $item->name ?? '') }}" maxlength="100" required>
                @error('name')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div class="sa-field">
                <label for="category">Category *</label>
                <input id="category" name="category" list="category-list" value="{{ old('category', $item->category ?? '') }}" maxlength="50" required>
                <datalist id="category-list">
                    @foreach($categories as $category)<option value="{{ $category }}">@endforeach
                </datalist>
                @error('category')<span class="err">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="sa-grid">
            <div class="sa-field">
                <label for="price">Price (₱) *</label>
                <input id="price" type="number" name="price" step="0.01" min="0" max="999999.99" value="{{ old('price', $item->price ?? '') }}" required>
                @error('price')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div class="sa-field">
                <label for="discounted_price">Discounted price (₱)</label>
                <input id="discounted_price" type="number" name="discounted_price" step="0.01" min="0" value="{{ old('discounted_price', $item->discounted_price ?? '') }}">
                @error('discounted_price')<span class="err">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="sa-grid">
            <div class="sa-field">
                <label for="discounted_price_20">20% discount price (₱)</label>
                <input id="discounted_price_20" type="number" name="discounted_price_20" step="0.01" min="0" value="{{ old('discounted_price_20', $item->discounted_price_20 ?? '') }}">
                <span class="hint">Optional fixed price when a 20% discount is applied.</span>
                @error('discounted_price_20')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div class="sa-field">
                <label for="discounted_price_10">10% discount price (₱)</label>
                <input id="discounted_price_10" type="number" name="discounted_price_10" step="0.01" min="0" value="{{ old('discounted_price_10', $item->discounted_price_10 ?? '') }}">
                <span class="hint">Optional fixed price when a 10% discount is applied.</span>
                @error('discounted_price_10')<span class="err">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="sa-field">
            <label for="image">Photo</label>
            @if($item && $item->image)
                <img src="{{ asset($item->image) }}" alt="" style="width:96px;height:96px;border-radius:14px;object-fit:cover">
                <label class="sa-check"><input type="checkbox" name="remove_image" value="1"> Remove the current photo</label>
            @endif
            <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp">
            <span class="hint">JPG, PNG or WebP, up to 3 MB.</span>
            @error('image')<span class="err">{{ $message }}</span>@enderror
        </div>

        @php $activeChecked = session()->hasOldInput() ? (bool) old('is_active') : ($item ? (bool) $item->is_active : true); @endphp
        <label class="sa-check">
            <input type="checkbox" name="is_active" value="1" {{ $activeChecked ? 'checked' : '' }}>
            On the menu (shown in every branch)
        </label>

        <div class="sa-actions">
            <button type="submit" class="sa-btn">{{ $item ? 'Save changes' : 'Add item' }}</button>
            <a class="sa-btn sa-btn--ghost" href="{{ route('owner.menu.index') }}">Cancel</a>
        </div>
    </form>
</section>
@endsection
