<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JeahBook extends Model
{
    use HasFactory;

    protected $table = 'jeah_books';

    protected $fillable = [
        'cate_id',       // Language ID (Legacy name)
        'category_id',   // New Category ID
        'books_name',    // Title
        'description',   // New field
        'cover_img',
        'status',
    ];

    public function language()
    {
        return $this->belongsTo(JeahCategory::class, 'cate_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function chapters()
    {
        return $this->hasMany(JeahChapter::class, 'book_id');
    }
}
