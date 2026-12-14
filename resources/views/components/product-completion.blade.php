@php
    $missingLabels = [
        'name_en' => trans('admin.Name') . ' (English)',
        'name_ar' => trans('admin.Name') . ' (العربية)',
        'description_en' => trans('admin.Description') . ' (English)',
        'description_ar' => trans('admin.Description') . ' (العربية)',
        'price' => trans('admin.Price'),
    ];
    $missingRequired = $product->missingRequiredFields();
    $missingText = collect($missingRequired)->map(fn ($key) => $missingLabels[$key] ?? $key)->implode(', ');
@endphp

<div>
    <div class="d-flex justify-content-between align-items-center product-card-meta">
        <span>{{ trans('admin.Completion') }} {{ $product->completionPercent() }}%</span>
        @if ($product->isComplete())
            <span class="badge badge-success">{{ trans('admin.Complete') }}</span>
        @endif
    </div>
    <div class="completion-bar mt-1">
        <span class="{{ $product->isComplete() ? 'complete' : '' }}" style="width: {{ $product->completionPercent() }}%"></span>
    </div>
    @unless ($product->isComplete())
        <div class="small text-danger mt-1">{{ trans('admin.Missing') }}: {{ $missingText }}</div>
    @endunless
</div>
