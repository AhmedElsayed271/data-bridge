<div class="card-body">
    <div class="row">
        @foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
            <div class="col-lg-6">
                <div class="form-group">
                    <label>{{ trans('admin.Name') }} ({{ $properties['native'] }})</label>
                    <input type="text" class="form-control" name="{{ $localeCode }}[name]" value="{{ isset($data) ? $data->translate($localeCode)?->name : old("{$localeCode}.name") }}">
                    @error("{$localeCode}.name")
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            </div>
        @endforeach

        <div class="col-lg-6">
            @include('components.form.input', [
                'class' => 'form-control',
                'name' => "sku",
                'value' => isset($data) ? $data->sku : old('sku'),
                'label' => trans('admin.SKU'),
            ])
        </div>

        <div class="col-lg-6">
            @include('components.form.input', [
                'type' => 'number',
                'class' => 'form-control',
                'attribute' => 'min="0" step="0.01"',
                'name' => "price",
                'value' => isset($data) ? $data->price : old('price'),
                'label' => trans('admin.Price'),
            ])
        </div>

        <div class="col-lg-6">
            @include('components.form.input', [
                'type' => 'number',
                'class' => 'form-control',
                'attribute' => 'min="0" step="1"',
                'name' => "quantity",
                'value' => isset($data) ? $data->quantity : old('quantity', 0),
                'label' => trans('admin.Quantity'),
            ])
        </div>

        <div class="col-lg-6">
            @include('components.form.select', [
                'collection' => $merchants,
                'index' => 'id',
                'select' => isset($data) ? $data->merchant_id : old('merchant_id'),
                'name' => 'merchant_id',
                'label' => trans('admin.Merchant'),
                'class' => 'form-control select2',
            ])
        </div>

        <div class="col-lg-6">
            <div class="form-group">
                <label>{{ trans('admin.Category') }}</label>
                <select class="form-control select2" name="category_id" style="width: 100%;">
                    <option value="">{{ trans('admin.Select') }}</option>
                    @foreach ($categories as $collection)
                        <option value="{{ $collection->id }}" @selected((string) old('category_id', isset($data) ? $data->category_id : '') === (string) $collection->id)>{{ $collection->parent?->name }} &gt; {{ $collection->name }}</option>
                    @endforeach
                </select>
                @error('category_id')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="col-lg-6">
            <div class="form-group">
                <label>{{ trans('admin.Status') }}</label>
                <select class="form-control" name="status" style="width: 100%;">
                    @php $selectedStatus = old('status', isset($data) ? $data->status : 1); @endphp
                    <option value="1" {{ (string) $selectedStatus === '1' ? 'selected' : '' }}>{{ trans('admin.Active') }}</option>
                    <option value="0" {{ (string) $selectedStatus === '0' ? 'selected' : '' }}>{{ trans('admin.Inactive') }}</option>
                </select>
                @error('status')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
        </div>

        @foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
            <div class="col-lg-6">
                <div class="form-group">
                    <label>{{ trans('admin.Description') }} ({{ $properties['native'] }})</label>
                    <textarea class="form-control" name="{{ $localeCode }}[description]" rows="4">{{ isset($data) ? $data->translate($localeCode)?->description : old("{$localeCode}.description") }}</textarea>
                    @error("description.{$localeCode}")
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            </div>
        @endforeach

        <div class="col-12">
            <h3 class="section-title">{{ trans('admin.Images') }}</h3>
            <div class="form-group">
                <label>{{ trans('admin.Upload images') }}</label>
                <label class="product-dropzone js-dropzone" for="productImagesInput">
                    <i class="fas fa-cloud-arrow-up fa-2x"></i>
                    <div class="font-weight-bold mt-2">{{ trans('admin.Drop images here or click to browse') }}</div>
                    <div class="small">{{ trans('admin.Image upload hint') }}</div>
                </label>
                <input type="file" id="productImagesInput" class="form-control js-product-images-input d-none" name="images[]" multiple accept="image/*">
                <div class="row js-product-images-preview"></div>
                @error('images')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
                @error('images.*')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            @if (isset($data) && $data->images->isNotEmpty())
                <div class="row">
                    @foreach ($data->images as $image)
                        <div class="col-lg-3 col-6 product-thumb-item">
                            <img src="{{ $image->url }}" class="product-thumb" alt="">
                            <a href="{{ route('dashboard.products.images.destroy', [$data->id, $image->id]) }}" class="btn btn-danger btn-sm" onclick="return confirm('{{ trans('admin.Are you sure about this procedure') }}');">
                                <i class="fas fa-trash"></i> {{ trans('admin.Delete image') }}
                            </a>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-muted">{{ trans('admin.No images') }}</p>
            @endif
        </div>
    </div>
</div>

<script>
  document.querySelectorAll('.js-product-images-input').forEach(function (input) {
    var box = document.querySelector('.js-product-images-preview');
    if (!box) return;
    input.addEventListener('change', function () {
      box.innerHTML = '';
      Array.prototype.forEach.call(input.files, function (file) {
        if (!file.type.startsWith('image/')) return;
        var wrap = document.createElement('div');
        wrap.className = 'col-lg-3 col-6 product-thumb-item';
        var img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        img.className = 'product-thumb';
        img.alt = file.name;
        var caption = document.createElement('div');
        caption.className = 'small text-muted';
        caption.textContent = file.name;
        wrap.appendChild(img);
        wrap.appendChild(caption);
        box.appendChild(wrap);
      });
    });
  });

  document.querySelectorAll('.js-dropzone').forEach(function (zone) {
    var input = document.getElementById(zone.getAttribute('for'));
    if (!input) return;
    ['dragenter', 'dragover'].forEach(function (evt) {
      zone.addEventListener(evt, function (e) { e.preventDefault(); zone.classList.add('drag-over'); });
    });
    ['dragleave', 'drop'].forEach(function (evt) {
      zone.addEventListener(evt, function (e) { e.preventDefault(); zone.classList.remove('drag-over'); });
    });
    zone.addEventListener('drop', function (e) {
      if (!e.dataTransfer || !e.dataTransfer.files.length) return;
      var dt = new DataTransfer();
      Array.prototype.forEach.call(e.dataTransfer.files, function (file) { dt.items.add(file); });
      input.files = dt.files;
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
  });
</script>
