@props(['url', 'idPrefix', 'merchants' => null])

<div class="card">
    <div class="card-body">
        @if ($merchants !== null)
            <div class="form-group">
                <label>{{ trans('admin.Merchant') }}</label>
                <select class="form-control select2 js-import-merchant" style="width: 100%;">
                    <option value="">{{ trans('admin.Select merchant') }}</option>
                    @foreach ($merchants as $merchant)
                        <option value="{{ $merchant->id }}">{{ $merchant->name }} ({{ $merchant->email }})</option>
                    @endforeach
                </select>
                <div class="small text-danger mt-1 d-none js-import-merchant-error">{{ trans('admin.Select merchant first') }}</div>
            </div>
        @endif
        <div class="row">
            <div class="col-md-8">
                <div class="form-group">
                    <label>{{ trans('admin.Import products') }}</label>
                    <label class="product-dropzone js-import-dropzone" for="{{ $idPrefix }}ImportFile">
                        <i class="fas fa-file-excel fa-2x"></i>
                        <div class="font-weight-bold mt-2">{{ trans('admin.Drop Excel file here or click to browse') }}</div>
                        <div class="small">{{ trans('admin.Import hint') }}</div>
                        <div class="small text-danger mt-1">{{ trans('admin.Images are required for every row') }}</div>
                        <div class="small">{{ trans('admin.Import images only') }}</div>
                    </label>
                    <input type="file" id="{{ $idPrefix }}ImportFile" class="d-none js-import-file" accept=".xlsx,.xls,.csv">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <button type="button" class="btn btn-info w-100 js-import-button">
                        <i class="fas fa-file-import"></i> {{ trans('admin.Import products') }}
                    </button>
                    <button type="button" class="btn btn-default w-100 mt-2 js-sample-button">
                        <i class="fas fa-download"></i> {{ trans('admin.Download sample') }}
                    </button>
                    <div class="mt-3 d-none js-import-progress-wrap" aria-live="polite">
                        <div class="d-flex justify-content-between product-card-meta">
                            <span class="js-import-progress-label">{{ trans('admin.Uploading') }}…</span>
                            <span class="js-import-progress-percent">0%</span>
                        </div>
                        <div class="completion-bar mt-1">
                            <span class="js-import-progress-bar" style="width: 0%"></span>
                        </div>
                    </div>
                    <div class="small text-muted mt-2 js-import-result"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
  (function () {
    var input = document.getElementById(@json($idPrefix . 'ImportFile'));
    var button = document.querySelector('.js-import-button');
    var sampleButton = document.querySelector('.js-sample-button');
    var zone = document.querySelector('.js-import-dropzone');
    var result = document.querySelector('.js-import-result');
    var progressWrap = document.querySelector('.js-import-progress-wrap');
    var progressBar = document.querySelector('.js-import-progress-bar');
    var progressPercent = document.querySelector('.js-import-progress-percent');
    if (!input || !button) return;

    function setProgress(percent) {
      if (progressBar) progressBar.style.width = percent + '%';
      if (progressPercent) progressPercent.textContent = percent + '%';
    }

    function showResult(payload, failed) {
      if (!result) return;
      if (failed) {
        result.innerHTML = '<span class="text-danger">' + (payload && payload.message ? payload.message : @json(trans('admin.Import failed'))) + '</span>';
        return;
      }
      var html = '<span class="text-success">' + @json(trans('admin.Imported')) + ': ' + (payload.created || 0) + ' ' + @json(trans('admin.Created')) + ' · ' + (payload.updated || 0) + ' ' + @json(trans('admin.Updated')) + '</span>';
      if (payload.errors && payload.errors.length) {
        html += '<div class="text-danger mt-1">' + payload.errors.map(function (e) { return '#' + e.row + ': ' + e.message; }).join('<br>') + '</div>';
      }
      result.innerHTML = html;
    }

    var merchantSelect = document.querySelector('.js-import-merchant');
    var merchantError = document.querySelector('.js-import-merchant-error');

    function run() {
      var file = input.files && input.files[0];
      if (!file) { showResult(null, true); return; }
      if (merchantSelect && !merchantSelect.value) {
        if (merchantError) merchantError.classList.remove('d-none');
        showResult(null, true);
        return;
      }
      if (merchantError) merchantError.classList.add('d-none');
      button.disabled = true;
      if (progressWrap) progressWrap.classList.remove('d-none');
      setProgress(0);

      ExcelImportService.import(file, @json($url), function (percent) { setProgress(percent); }, merchantSelect ? merchantSelect.value : null)
        .then(function (res) {
          button.disabled = false;
          setProgress(100);
          if (res && res.status === 'success') {
            showResult(res, false);
            setTimeout(function () { location.reload(); }, 1200);
          } else {
            showResult(res, true);
          }
        })
        .catch(function () {
          button.disabled = false;
          showResult(null, true);
        });
    }

    function downloadSample() {
      if (typeof XLSX === 'undefined') {
        ExcelExportService.init();
        setTimeout(downloadSample, 500);
        return;
      }
      var rows = [
        {
          name_ar: 'كرسي استيراد تجريبي',
          description_ar: 'وصف تجريبي بالعربي',
          price: '77.00',
          quantity: '6',
          images: 'https://picsum.photos/seed/sample-product-1/800/600, https://picsum.photos/seed/sample-product-2/800/600',
        },
        {
          name_ar: 'منتج بصورة واحدة فقط',
          description_ar: '',
          price: '',
          quantity: '2',
          images: 'https://picsum.photos/seed/sample-product-3/800/600',
        },
      ];
      var ws = XLSX.utils.json_to_sheet(rows);
      var wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, ws, 'Worksheet');
      XLSX.writeFile(wb, 'import-sample.xlsx');
    }

    button.addEventListener('click', run);
    if (sampleButton) sampleButton.addEventListener('click', downloadSample);

    if (zone) {
      ['dragenter', 'dragover'].forEach(function (evt) {
        zone.addEventListener(evt, function (e) { e.preventDefault(); zone.classList.add('drag-over'); });
      });
      ['dragleave', 'drop'].forEach(function (evt) {
        zone.addEventListener(evt, function (e) { e.preventDefault(); zone.classList.remove('drag-over'); });
      });
      zone.addEventListener('drop', function (e) {
        if (!e.dataTransfer || !e.dataTransfer.files.length) return;
        var dt = new DataTransfer();
        Array.prototype.forEach.call(e.dataTransfer.files, function (f) { dt.items.add(f); });
        input.files = dt.files;
      });
    }
  })();
</script>
