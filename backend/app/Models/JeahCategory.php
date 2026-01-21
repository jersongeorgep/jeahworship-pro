<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JeahCategory extends Model
{
    use HasFactory;

    protected $table = 'jeah_category';

    protected $fillable = [
        'cate_name',
        'status',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    public function books()
    {
        return $this->hasMany(JeahBook::class, 'cate_id');
    }
}
