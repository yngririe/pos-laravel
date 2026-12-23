@if($branchSelection && count($branches))
    <h2>Branches</h2>
    <p class="sa-opt">Each price follows the default until you change it.</p>
    @foreach($branches as $b)
        @php
            $row = $overrides[$b->id] ?? null;
            $custom = $row && ($row->price !== null || $row->discounted_price !== null || $row->discounted_price_20 !== null || $row->discounted_price_10 !== null);
            $value = fn ($key) => old("branches.{$b->id}.{$key}", $row?->$key ?? ($row?->price === null ? ($item->$key ?? '') : ''));
        @endphp
        <fieldset class="mf-branch" data-custom="{{ $custom || old("branches.{$b->id}.price") !== null && old("branches.{$b->id}.price") != old('price') ? 1 : 0 }}">
            <div class="mf-row">
                <input type="hidden" name="branches[{{ $b->id }}][sold]" value="0">
                <label class="sa-check"><input class="mf-switch" type="checkbox" name="branches[{{ $b->id }}][sold]" value="1" aria-label="Sold at {{ $b->name }}" @checked(old("branches.{$b->id}.sold", $row?->sold_here ?? $item?->all_branches ?? true))> <strong>{{ $b->name }}</strong></label>
                <span class="sa-badge mf-tag" hidden>Custom price</span>
                <div class="sa-field mf-money">
                    <input name="branches[{{ $b->id }}][price]" data-follow="price" aria-label="Price at {{ $b->name }}" type="number" step="0.01" min="0" inputmode="decimal" value="{{ $value('price') }}">
                </div>
            </div>
            <details>
                <summary>Discount prices</summary>
                <div class="mf-three">
                    @foreach(['discounted_price' => 'Discounted', 'discounted_price_20' => '20% off', 'discounted_price_10' => '10% off'] as $key => $label)
                        <div class="sa-field">
                            <label for="b{{ $b->id }}-{{ $key }}">{{ $label }}</label>
                            <input id="b{{ $b->id }}-{{ $key }}" name="branches[{{ $b->id }}][{{ $key }}]" data-follow="{{ $key }}" type="number" step="0.01" min="0" inputmode="decimal" value="{{ $value($key) }}">
                        </div>
                    @endforeach
                </div>
            </details>
            <button type="button" class="sa-show mf-reset" hidden>Use default price</button>
        </fieldset>
    @endforeach
    <input type="hidden" name="all_branches" value="0">
    <label class="sa-check"><input class="mf-switch" type="checkbox" name="all_branches" value="1" @checked(old('all_branches', $item?->all_branches ?? true))> Also sell in new branches</label>
@elseif(!$branchSelection)
    <h2>Branches</h2>
    <p class="sa-alert sa-alert--err">Branch prices are off. Run <code>php artisan migrate</code> to turn them on.</p>
@endif
