@extends('super.layout')
@section('title', $branch ? 'Edit branch' : 'Add branch')

@section('content')
<div class="sa-head">
    <div>
        <h1>{{ $branch ? 'Edit branch' : 'Add branch' }}</h1>
        <p>{{ $branch ? 'Changing the name also updates it for the branch\'s staff.' : 'After saving you can add the branch\'s admin account.' }}</p>
    </div>
</div>

<section class="sa-panel">
    <form class="sa-form" method="POST" action="{{ $branch ? route('super.branches.update', $branch) : route('super.branches.store') }}">
        @csrf
        @if($branch) @method('PUT') @endif

        <h2>Branch details</h2>
        <div class="sa-field">
            <label for="business_id">Business *</label>
            @if($branch)
                <input id="business_id" value="{{ optional($branch->business)->name ?? '—' }}" readonly>
                <span class="hint">A branch cannot be moved to another business.</span>
            @else
                @php
                    $selectedBusiness = (int) old('business_id', $prefillBusiness ?: ($businesses->count() === 1 ? $businesses->first()->id : 0));
                @endphp
                <select id="business_id" name="business_id" required>
                    <option value="">Choose a business</option>
                    @foreach($businesses as $biz)
                        <option value="{{ $biz->id }}" {{ $selectedBusiness === $biz->id ? 'selected' : '' }}>{{ $biz->name }} ({{ $biz->code }})</option>
                    @endforeach
                </select>
                @error('business_id')<span class="err">{{ $message }}</span>@enderror
            @endif
        </div>

        <div class="sa-field">
            <label for="name">Branch name *</label>
            <input id="name" name="name" value="{{ old('name', $branch->name ?? '') }}" maxlength="120" required>
            @error('name')<span class="err">{{ $message }}</span>@enderror
        </div>

        <div class="sa-field">
            <label for="code">Code {{ $branch ? '*' : '' }}</label>
            <input id="code" name="code" value="{{ old('code', $branch->code ?? '') }}" maxlength="20" {{ $branch ? 'required' : '' }} placeholder="{{ $branch ? '' : 'Leave blank to generate one' }}">
            <span class="hint">Letters, numbers and dashes. Must be unique.</span>
            @error('code')<span class="err">{{ $message }}</span>@enderror
        </div>

        <div class="sa-field">
            <label for="address">Address</label>
            <input id="address" name="address" value="{{ old('address', $branch->address ?? '') }}" maxlength="255">
            @error('address')<span class="err">{{ $message }}</span>@enderror
        </div>

        @if($branch)
        @php $activeChecked = session()->hasOldInput() ? (bool) old('is_active') : (bool) $branch->is_active; @endphp
        <label class="sa-check">
            <input type="checkbox" name="is_active" value="1" {{ $activeChecked ? 'checked' : '' }}>
            Branch is active (staff can sign in)
        </label>
        @endif

        <div class="sa-actions">
            <button type="submit" class="sa-btn">{{ $branch ? 'Save changes' : 'Create branch' }}</button>
            <a class="sa-btn sa-btn--ghost" href="{{ route('super.branches.index') }}">Cancel</a>
        </div>
    </form>
</section>
@endsection
