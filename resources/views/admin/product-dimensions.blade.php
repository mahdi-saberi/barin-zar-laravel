@php
    $dimensionFields = \App\Support\ProductDimensions::FIELDS;
    $savedDimensions = $entry?->product_dimensions ?? [];
    $selectedCategory = old('category', $record['category'] ?? array_key_first($categories));
    $braceletStyle = old('bracelet_style', isset($savedDimensions['bangle']) ? 'bangle' : 'bracelet');
    $pieceLabels = $categories + ['bangle' => 'النگو'];
@endphp
<div class="admin-field-wide admin-dimensions" data-product-dimensions>
    <h3>ابعاد محصول</h3>
    <p data-set-dimension-hint @if($selectedCategory !== 'set') hidden @endif>ابعاد قطعه‌های موجود در سرویس را وارد کنید. بخش قطعه‌های دیگر را خالی بگذارید.</p>
    <label data-bracelet-style-field @if($selectedCategory !== 'bracelet') hidden @endif>نوع دستبند
        <select name="bracelet_style" @disabled($selectedCategory !== 'bracelet')>
            <option value="bracelet" @selected($braceletStyle !== 'bangle')>دستبند</option>
            <option value="bangle" @selected($braceletStyle === 'bangle')>النگوی گرد</option>
        </select>
    </label>
    @if(is_string($record['dimensions'] ?? null) && $record['dimensions'] !== '')
        <p>ابعاد قبلی <strong>{{ $record['dimensions'] }}</strong></p>
    @endif
    @foreach($dimensionFields as $type => $definitions)
        @php
            $visible = $selectedCategory === 'set' || ($selectedCategory === 'bracelet' ? $type === $braceletStyle : $type === $selectedCategory);
        @endphp
        <fieldset class="admin-dimension-piece" data-dimension-type="{{ $type }}" @disabled(!$visible) @if(!$visible) hidden @endif>
            <legend>{{ $pieceLabels[$type] }}</legend>
            <div class="admin-fields">
                @foreach($definitions as $key => [$label, $unit, $max, $primary])
                    @php
                        $errorKey = "measurements.$type.$key";
                        $value = old($errorKey, $savedDimensions[$type][$key] ?? '');
                    @endphp
                    <label>{{ $label }} ({{ $unit }})
                        <input type="text" inputmode="decimal" maxlength="8" name="measurements[{{ $type }}][{{ $key }}]"
                            value="{{ is_scalar($value) ? $value : '' }}"
                            @if($primary) data-primary-dimension @endif
                            @required((!$entry || $type === 'bangle') && $visible && $primary && $selectedCategory !== 'set')
                            @if($errors->has($errorKey)) aria-invalid="true" @endif>
                        @error($errorKey)<small>{{ $message }}</small>@enderror
                    </label>
                @endforeach
            </div>
        </fieldset>
    @endforeach
    @error('measurements')<p role="alert">{{ $message }}</p>@enderror
</div>
