<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductExport extends Model
{
    use HasFactory;

    protected $table = 'product_exports';

    protected $guarded = [];

    protected $casts = [
        'rows_count' => 'integer',
    ];
}
