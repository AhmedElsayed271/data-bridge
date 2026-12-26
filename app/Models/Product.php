<?php

namespace App\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model implements TranslatableContract
{
    use HasFactory, SoftDeletes, Translatable;

    public $translatedAttributes = ['name', 'description'];

    protected $table = 'products';

    protected $guarded = [];

    protected $casts = [
        'price' => 'decimal:2',
        'quantity' => 'integer',
        'status' => 'integer',
        'exported_at' => 'datetime',
    ];

    public function merchant()
    {
        return $this->belongsTo(Merchant::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function primaryImage()
    {
        return $this->images->first();
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public function isActive()
    {
        return (int) $this->status === 1;
    }

    public function translationField($locale, $field)
    {
        $translation = $this->relationLoaded('translations')
            ? $this->translations->firstWhere('locale', $locale)
            : $this->translations()->where('locale', $locale)->first();

        return $translation?->{$field};
    }

    public function displayName()
    {
        return $this->translationField(app()->getLocale(), 'name')
            ?? $this->translationField('en', 'name')
            ?? $this->translationField('ar', 'name')
            ?? $this->sku
            ?? ('#' . $this->id);
    }

    /**
     * Arabic-only entry: required for completeness/export are the
     * Arabic name, Arabic description and price. Keys are stable
     * identifiers used by blades/JS.
     */
    public function missingRequiredFields()
    {
        $checks = [
            'name_ar' => $this->translationField('ar', 'name'),
            'description_ar' => $this->translationField('ar', 'description'),
            'price' => $this->price,
        ];

        return collect($checks)
            ->filter(fn ($value) => $value === null || trim((string) $value) === '')
            ->keys()
            ->all();
    }

    /**
     * Recommended for quality (affect the percentage, never block completion).
     */
    public function missingRecommendedFields()
    {
        $missing = [];

        if ((int) $this->quantity <= 0) {
            $missing[] = 'quantity';
        }

        $imagesCount = $this->relationLoaded('images') ? $this->images->count() : $this->images()->count();
        if ($imagesCount < 1) {
            $missing[] = 'images';
        }

        return $missing;
    }

    public function completionPercent()
    {
        $total = 5; // 3 required + 2 recommended
        $filled = $total - (count($this->missingRequiredFields()) + count($this->missingRecommendedFields()));

        return (int) round($filled / $total * 100);
    }

    public function isComplete()
    {
        return empty($this->missingRequiredFields());
    }
}
