<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JeahChapter extends Model
{
    use HasFactory;

    protected $table = 'jeah_chapters';

    protected $fillable = [
        'book_id',
        'chapter_number',
        'chapter_title',
        'chapter',
        'status',
        'orders',
    ];

    protected $casts = [
        'book_id' => 'integer',
        'chapter_number' => 'integer',
        'status' => 'integer',
        'orders' => 'integer',
    ];

    public function book()
    {
        return $this->belongsTo(JeahBook::class, 'book_id');
    }
}
