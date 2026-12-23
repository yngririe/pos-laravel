@extends('owner.layout')
@section('title', $item ? 'Edit menu item' : 'Add menu item')

@section('content')
@php
    $active = session()->hasOldInput() ? (bool) old('is_active') : (bool) ($item->is_active ?? true);
    $photo = $item && $item->image ? asset($item->image) : null;
@endphp
<div class="sa-head"><h1>{{ $item ? $item->name : 'New menu item' }}</h1></div>

<form class="sa-form mf" method="POST" enctype="multipart/form-data" action="{{ $item ? route('owner.menu.update', $item) : route('owner.menu.store') }}">
    @csrf
    @if($item) @method('PUT') @endif

    <div class="mf-main">
        <section class="mf-card">
            <h2>Item</h2>
            <div class="sa-field">
                <label for="name">Name</label>
                <input id="name" name="name" value="{{ old('name', $item->name ?? '') }}" maxlength="100" placeholder="Ube Milkshake" required>
            </div>
            <div class="sa-field">
                <label for="category">Category</label>
                <input id="category" name="category" value="{{ old('category', $item->category ?? '') }}" maxlength="50" required>
                <div class="sa-chips">@foreach($categories as $c)<button type="button" data-category="{{ $c }}">{{ $c }}</button>@endforeach<button type="button" data-new-category>+ Add category</button></div>
                <small>A new category gets its own tab on the cashier screen.</small>
            </div>
        </section>

        <section class="mf-card">
            <h2>Default price</h2>
            <div class="sa-field mf-money mf-big">
                <label for="price">Price (₱)</label>
                <input id="price" name="price" type="number" step="0.01" min="0" max="999999.99" inputmode="decimal" value="{{ old('price', $item->price ?? '') }}" required>
            </div>
            <details @if(($item->discounted_price ?? null) !== null || ($item->discounted_price_20 ?? null) !== null || ($item->discounted_price_10 ?? null) !== null) open @endif>
                <summary>Add discount prices</summary>
                <div class="mf-three">
                    @foreach(['discounted_price' => 'Discounted', 'discounted_price_20' => '20% off', 'discounted_price_10' => '10% off'] as $key => $label)
                        <div class="sa-field">
                            <label for="{{ $key }}">{{ $label }}</label>
                            <input id="{{ $key }}" name="{{ $key }}" type="number" step="0.01" min="0" inputmode="decimal" value="{{ old($key, $item->$key ?? '') }}">
                        </div>
                    @endforeach
                </div>
            </details>
        </section>

        <section class="mf-card">@include('owner.menu.branches')</section>
    </div>

    <aside class="mf-side">
        <section class="mf-card">
            <label class="mf-photo">
                <img id="mf-img" alt="" @if($photo) src="{{ $photo }}" @else hidden @endif>
                <span>{{ $photo ? 'Change photo' : 'Add photo' }}<small>JPG, PNG or WebP, up to 3 MB</small></span>
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
            </label>
            @if($photo)<label class="sa-check"><input type="checkbox" name="remove_image" value="1"> Remove photo</label>@endif
            <div class="mf-preview" aria-live="polite"><strong id="mf-name"></strong><span id="mf-price"></span></div>
            <label class="sa-check"><input class="mf-switch" type="checkbox" name="is_active" value="1" @checked($active)> Show on menu</label>
            <div class="mf-save">
                <button type="submit" class="sa-btn">{{ $item ? 'Save changes' : 'Add item' }}</button>
                <a class="sa-btn sa-btn--ghost" href="{{ route('owner.menu.index') }}">Cancel</a>
            </div>
        </section>
    </aside>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.querySelector('.mf'), price = form.elements.price;
    var rows = Array.from(form.querySelectorAll('.mf-branch'));
    function preview() {
        document.getElementById('mf-name').textContent = form.elements.name.value || 'Item name';
        document.getElementById('mf-price').textContent = '₱' + (Number(price.value) || 0).toFixed(2);
    }
    function follow(row) {
        var custom = row.dataset.custom === '1';
        if (!custom) row.querySelectorAll('[data-follow]').forEach(function (i) { i.value = form.elements[i.dataset.follow].value; });
        row.querySelector('.mf-tag').hidden = !custom;
        row.querySelector('.mf-reset').hidden = !custom;
    }
    rows.forEach(function (row) {
        row.addEventListener('input', function (e) { if (e.target.dataset.follow) { row.dataset.custom = '1'; follow(row); } });
        row.querySelector('.mf-reset').addEventListener('click', function () { row.dataset.custom = '0'; follow(row); });
        follow(row);
    });
    form.addEventListener('input', function (e) {
        if (!e.target.dataset.follow) rows.forEach(follow);
        preview();
    });
    form.querySelectorAll('[data-category]').forEach(function (b) {
        b.addEventListener('click', function () { form.elements.category.value = b.dataset.category; });
    });
    form.querySelector('[data-new-category]').addEventListener('click', function () {
        var input = form.elements.category;
        input.value = '';
        input.placeholder = 'Type the new category name';
        input.focus();
    });
    form.elements.image.addEventListener('change', function () {
        var file = this.files[0], img = document.getElementById('mf-img');
        if (file) { img.src = URL.createObjectURL(file); img.hidden = false; }
    });
    preview();
})();
</script>
@endpush
