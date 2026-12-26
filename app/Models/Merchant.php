<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Merchant extends Authenticatable
{
    use HasFactory, SoftDeletes, Notifiable;

    protected $table = 'merchants';

    protected $guarded = [];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'status' => 'integer',
        'can_create_products' => 'boolean',
        'can_edit_products' => 'boolean',
        'can_delete_products' => 'boolean',
        'can_upload_images' => 'boolean',
        'can_import_products' => 'boolean',
    ];

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function isActive()
    {
        return (int) $this->status === 1;
    }

    public function getImage()
    {
        return asset('uploads/users/default.jpg');
    }
}
