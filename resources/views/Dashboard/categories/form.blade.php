<div class="card-body">
    <div class="row">
        @foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
            <div class="col-lg-6">
                @include('components.form.input', [
                    'type' => 'text',
                    'class' => 'form-control',
                    'attribute' => 'required',
                    'name' => "{$localeCode}[name]",
                    'value' => isset($data) ? $data->translate($localeCode)->name : old('name') ,
                    'label' => trans('admin.name'). " ({$properties['native']})",
                ])
            </div>
        @endforeach

        @php
            $isRootNode = (isset($data) && $data->level() === 0) || (!isset($data) && isset($level) && (int) $level === 0);
            $selectedParent = old('parent_id', isset($data) ? $data->parent_id : null);
            // Intended level: the node's own level on edit, or the level the
            // create page was opened for (?level=). Parent options are restricted
            // to exactly one level above it: Collection <- Category only,
            // Parent Collection <- Collection only.
            $intendedLevel = isset($data) ? $data->level() : (isset($level) ? (int) $level : null);
            $showCategoryParents = $intendedLevel === null || $intendedLevel === 1;
            $showCollectionParents = $intendedLevel === null || $intendedLevel === 2;
        @endphp
        <div class="col-lg-6">
            <div class="form-group">
                <label>{{ trans('admin.Parent') }}</label>
                @if ($isRootNode)
                    <input type="hidden" name="parent_id" value="">
                    <select class="form-control" disabled>
                        <option selected>— ({{ trans('admin.Categories') }})</option>
                    </select>
                @else
                    <select class="form-control select2" name="parent_id" style="width: 100%;" {{ $intendedLevel > 0 ? 'required' : '' }}>
                        <option value="">{{ trans('admin.Select') }}</option>
                        @if ($showCategoryParents)
                            <optgroup label="{{ trans('admin.Categories') }}">
                                @foreach ($categories->whereNull('parent_id') as $parentCategory)
                                    <option value="{{ $parentCategory->id }}" {{ (string) $selectedParent === (string) $parentCategory->id ? 'selected' : '' }}>{{ $parentCategory->name }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if ($showCollectionParents)
                            <optgroup label="{{ trans('admin.Collections') }}">
                                @foreach ($categories->filter(fn ($item) => $item->parent_id && optional($item->parent)->parent_id === null) as $parentCollection)
                                    <option value="{{ $parentCollection->id }}" {{ (string) $selectedParent === (string) $parentCollection->id ? 'selected' : '' }}>{{ $parentCollection->name }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                    @error('parent_id')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                @endif
            </div>
        </div>
    </div>
</div>