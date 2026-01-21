<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JeahBook extends Model
{
    use HasFactory;

    protected $table = 'jeah_books';

    protected $fillable = [
        'cate_id',
        'books_name',
        'cover_img',
        'status',
    ];

    protected $casts = [
        'cate_id' => 'integer',
        'status' => 'integer',
    ];

    public function category()
    {
        return $this->belongsTo(JeahCategory::class, 'cate_id');
    }

    public function chapters()
    {
        return $this->hasMany(JeahChapter::class, 'book_id');
    }
}
