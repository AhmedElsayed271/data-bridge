@php
    $existingImages = isset($data) ? $data->images : collect();
    $existingCount = $existingImages->count();
    $initialStatus = old('status', isset($data) ? $data->status : 1);
    $initialQty = isset($data) ? (int) $data->quantity : 0;
    $initialQtyClass = $initialQty > 5 ? 'qty-available' : ($initialQty > 0 ? 'qty-low' : 'qty-out');
    $initialQtyWord = $initialQty > 5 ? trans('admin.Available') : ($initialQty > 0 ? trans('admin.Low stock') : trans('admin.Out of stock'));
    $checklistLabels = [
        'name_en' => trans('admin.Name') . ' (English)',
        'name_ar' => trans('admin.Name') . ' (العربية)',
        'description_en' => trans('admin.Description') . ' (English)',
        'description_ar' => trans('admin.Description') . ' (العربية)',
        'price' => trans('admin.Price'),
        'quantity' => trans('admin.Quantity'),
        'category' => trans('admin.Category'),
        'sku' => trans('admin.SKU'),
        'images' => trans('admin.Images'),
    ];
    $initialChecks = [
        'name_en' => filled(isset($data) ? $data->translate('en')?->name : null),
        'name_ar' => filled(isset($data) ? $data->translate('ar')?->name : null),
        'description_en' => filled(isset($data) ? $data->translate('en')?->description : null),
        'description_ar' => filled(isset($data) ? $data->translate('ar')?->description : null),
        'price' => isset($data) && $data->price !== null && $data->price !== '',
        'quantity' => $initialQty > 0,
        'category' => isset($data) && !empty($data->category_id),
        'sku' => isset($data) && trim((string) $data->sku) !== '',
        'images' => $existingCount > 0,
    ];
    $initialPercent = (int) round(array_sum($initialChecks) / count($initialChecks) * 100);
@endphp

<div class="card preview-card product-preview-sticky" data-existing-images="{{ $existingCount }}">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-eye"></i> {{ trans('admin.Preview') }}</h3>
    </div>
    <div class="card-body">
        @if ($existingImages->isNotEmpty())
            <img id="jsPreviewMain" src="{{ $existingImages->first()->url }}" class="product-preview-main" style="height: 260px;" alt="">
        @else
            <div id="jsPreviewEmpty" class="product-preview-empty" style="height: 260px;">
                <span><i class="fas fa-image fa-2x"></i><br>{{ trans('admin.No images') }}</span>
            </div>
        @endif

        <div class="row mt-2" id="jsPreviewThumbs">
            @foreach ($existingImages as $image)
                <div class="col-lg-3 col-4 mb-2">
                    <button type="button" class="product-preview-thumb js-preview-thumb" data-full="{{ $image->url }}" style="height: 64px;">
                        <img src="{{ $image->url }}" class="product-preview-thumb" style="height: 64px;" alt="">
                    </button>
                </div>
            @endforeach
        </div>
        <div class="row" id="jsNewThumbs"></div>

        <div class="mt-2">
            <span id="jsPreviewStatus" class="badge {{ (string) $initialStatus === '1' ? 'badge-success' : 'badge-danger' }}">
                {{ (string) $initialStatus === '1' ? trans('admin.Active') : trans('admin.Inactive') }}
            </span>
            <span id="jsPreviewCategory" class="badge badge-primary">{{ optional($data ?? null)->category?->name ?: '—' }}</span>
        </div>

        <h4 id="jsPreviewName" class="font-weight-bold mt-2 mb-1">{{ isset($data) && $data->name ? $data->name : trans('admin.Product') }}</h4>
        <div class="product-card-meta"><i class="fas fa-barcode"></i> <span id="jsPreviewSku">{{ isset($data) && $data->sku ? $data->sku : '—' }}</span></div>

        @isset($merchants)
            <div class="product-card-meta"><i class="fas fa-store"></i> <span id="jsPreviewMerchant">{{ optional($data ?? null)->merchant?->name ?: '—' }}</span></div>
        @endisset

        @if (auth('merchant')->check() && !isset($merchants))
            <div class="product-card-meta"><i class="fas fa-store"></i> {{ auth('merchant')->user()->name }}</div>
        @endif

        <p id="jsPreviewDesc" class="product-card-desc mt-2">{{ isset($data) && $data->description ? $data->description : '—' }}</p>

        <div class="border-top mt-3 pt-3">
            <div class="d-flex justify-content-between align-items-center">
                <span class="font-weight-bold">{{ trans('admin.Completion') }}</span>
                <span id="jsCompletionPercent" class="product-card-price" style="font-size: 1rem;">{{ $initialPercent }}%</span>
            </div>
            <div class="completion-bar mt-2">
                <span id="jsCompletionBar" style="width: {{ $initialPercent }}%"></span>
            </div>
            <ul class="completion-list" id="jsCompletionList">
                @foreach ($checklistLabels as $checkKey => $checkLabel)
                    <li data-check="{{ $checkKey }}" data-label="{{ $checkLabel }}" class="{{ $initialChecks[$checkKey] ? 'checklist-ok' : 'checklist-missing' }}">{{ $initialChecks[$checkKey] ? '✓' : '✗' }} {{ $checkLabel }}</li>
                @endforeach
            </ul>
        </div>

        <div class="d-flex justify-content-between align-items-center border-top mt-3 pt-3">
            <span>
                <span id="jsPreviewPrice" class="product-card-price">{{ isset($data) && $data->price !== null ? $data->price : '—' }}</span>
                <span id="jsPreviewQuantity" class="qty-badge {{ $initialQtyClass }}">{{ $initialQty }} {{ $initialQtyWord }}</span>
            </span>
            <span class="product-card-meta"><i class="fas fa-images"></i> <span id="jsPreviewCount">{{ $existingCount }}</span> {{ trans('admin.Images') }}</span>
        </div>
    </div>
</div>

<script>
  (function () {
    var card = document.querySelector('.product-preview-sticky');
    if (!card) return;

    var existingCount = parseInt(card.getAttribute('data-existing-images') || '0', 10);
    var activeText = @json(trans('admin.Active'));
    var inactiveText = @json(trans('admin.Inactive'));
    var productText = @json(trans('admin.Product'));
    var qtyAvailableText = @json(trans('admin.Available'));
    var qtyLowText = @json(trans('admin.Low stock'));
    var qtyOutText = @json(trans('admin.Out of stock'));

    function byName(name) { return document.querySelector('[name="' + name + '"]'); }
    function setText(id, value) { var el = document.getElementById(id); if (el) el.textContent = value; }
    function dash(value) { return value === null || value === undefined || String(value).trim() === '' ? '—' : value; }
    function selectedText(select) {
      if (!select || select.selectedIndex < 0) return '—';
      return select.options[select.selectedIndex].text || '—';
    }
    function ensureMain(src) {
      var main = document.getElementById('jsPreviewMain');
      if (!main) {
        main = document.createElement('img');
        main.id = 'jsPreviewMain';
        main.className = 'product-preview-main';
        main.style.height = '260px';
        var empty = document.getElementById('jsPreviewEmpty');
        if (empty) empty.style.display = 'none';
        card.querySelector('.card-body').insertBefore(main, document.getElementById('jsPreviewThumbs'));
      }
      main.src = src;
    }
    function refreshCount(extra) {
      setText('jsPreviewCount', existingCount + (extra || 0));
    }

    function refreshChecklist(withHighlight) {
      var imagesEl = byName('images[]');
      var checks = {
        name_en: !!((byName('en[name]') || {}).value || '').trim(),
        name_ar: !!((byName('ar[name]') || {}).value || '').trim(),
        description_en: !!((byName('en[description]') || {}).value || '').trim(),
        description_ar: !!((byName('ar[description]') || {}).value || '').trim(),
        price: ((byName('price') || {}).value || '') !== '',
        quantity: parseInt((byName('quantity') || {}).value, 10) > 0,
        category: !!((byName('category_id') || {}).value || ''),
        sku: !!((byName('sku') || {}).value || '').trim(),
        images: existingCount + (imagesEl ? imagesEl.files.length : 0) > 0
      };

      var filled = 0;
      var requiredKeys = ['name_en', 'name_ar', 'description_en', 'description_ar', 'price'];
      var requiredFilled = 0;
      document.querySelectorAll('#jsCompletionList li').forEach(function (li) {
        var ok = !!checks[li.getAttribute('data-check')];
        if (ok) filled++;
        if (ok && requiredKeys.indexOf(li.getAttribute('data-check')) !== -1) requiredFilled++;
        li.textContent = (ok ? '✓ ' : '✗ ') + li.getAttribute('data-label');
        li.className = ok ? 'checklist-ok' : 'checklist-missing';
      });

      var percent = Math.round(filled / 9 * 100);
      setText('jsCompletionPercent', percent + '%');
      var bar = document.getElementById('jsCompletionBar');
      if (bar) {
        bar.style.width = percent + '%';
        bar.className = requiredFilled === requiredKeys.length ? 'complete' : '';
      }

      if (withHighlight) {
        card.classList.remove('preview-updated');
        void card.offsetWidth;
        card.classList.add('preview-updated');
      }
    }

    var currentLocale = @json(app()->getLocale());
    var nameInput = byName(currentLocale + '[name]') || byName('name');
    if (nameInput) nameInput.addEventListener('input', function () { setText('jsPreviewName', dash(nameInput.value) === '—' ? productText : nameInput.value); });

    var skuInput = byName('sku');
    if (skuInput) skuInput.addEventListener('input', function () { setText('jsPreviewSku', dash(skuInput.value)); });

    var priceInput = byName('price');
    if (priceInput) priceInput.addEventListener('input', function () { setText('jsPreviewPrice', dash(priceInput.value)); });

    var quantityInput = byName('quantity');
    if (quantityInput) quantityInput.addEventListener('input', function () {
      var badge = document.getElementById('jsPreviewQuantity');
      if (!badge) return;
      var n = parseInt(quantityInput.value, 10);
      if (isNaN(n)) { badge.textContent = dash(quantityInput.value); badge.className = 'qty-badge qty-out'; return; }
      if (n > 5) { badge.textContent = n + ' ' + qtyAvailableText; badge.className = 'qty-badge qty-available'; }
      else if (n > 0) { badge.textContent = n + ' ' + qtyLowText; badge.className = 'qty-badge qty-low'; }
      else { badge.textContent = n + ' ' + qtyOutText; badge.className = 'qty-badge qty-out'; }
    });

    var descriptionInput = byName(currentLocale + '[description]') || byName('description');
    if (descriptionInput) descriptionInput.addEventListener('input', function () { setText('jsPreviewDesc', dash(descriptionInput.value)); });

    var statusSelect = byName('status');
    if (statusSelect) statusSelect.addEventListener('change', function () {
      var badge = document.getElementById('jsPreviewStatus');
      if (!badge) return;
      var isActive = statusSelect.value === '1';
      badge.textContent = isActive ? activeText : inactiveText;
      badge.className = 'badge ' + (isActive ? 'badge-success' : 'badge-danger');
    });

    var categorySelect = byName('category_id');
    if (categorySelect) categorySelect.addEventListener('change', function () { setText('jsPreviewCategory', selectedText(categorySelect)); });

    var merchantSelect = byName('merchant_id');
    if (merchantSelect) merchantSelect.addEventListener('change', function () { setText('jsPreviewMerchant', selectedText(merchantSelect)); });

    var imagesInput = byName('images[]');
    if (imagesInput) imagesInput.addEventListener('change', function () {
      var box = document.getElementById('jsNewThumbs');
      if (box) box.innerHTML = '';
      var first = true;
      Array.prototype.forEach.call(imagesInput.files, function (file) {
        if (!file.type.startsWith('image/')) return;
        var src = URL.createObjectURL(file);
        if (first) { ensureMain(src); first = false; }
        if (box) {
          var wrap = document.createElement('div');
          wrap.className = 'col-lg-3 col-4 mb-2';
          var btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'product-preview-thumb js-preview-thumb';
          btn.style.height = '64px';
          btn.setAttribute('data-full', src);
          var img = document.createElement('img');
          img.src = src;
          img.className = 'product-preview-thumb';
          img.style.height = '64px';
          img.alt = file.name;
          btn.appendChild(img);
          wrap.appendChild(btn);
          box.appendChild(wrap);
        }
      });
      refreshCount(imagesInput.files.length);
    });

    document.querySelectorAll('form input, form select, form textarea').forEach(function (el) {
      el.addEventListener('input', function () { refreshChecklist(true); });
      el.addEventListener('change', function () { refreshChecklist(true); });
    });
    refreshChecklist(false);

    document.addEventListener('click', function (e) {
      var thumb = e.target.closest('.js-preview-thumb');
      if (thumb) ensureMain(thumb.getAttribute('data-full'));
    });
  })();
</script>
