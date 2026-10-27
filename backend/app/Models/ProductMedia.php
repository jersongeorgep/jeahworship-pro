<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductMedia extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'path',
        'is_primary',
        'disk',
        'mime_type',
        'size',
        'position',
        'alt_text',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'size' => 'integer',
        'position' => 'integer',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * The public URL of the stored file.
     */
    public function getUrlAttribute(): string
    {
        if (str_starts_with((string) $this->path, 'http')) {
            return (string) $this->path;
        }

        return asset('storage/'.$this->path);
    }
}
