<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CenterFaithhome extends Model
{
    use HasFactory;

    protected $table = 'center_faithhome';  // <---- IMPORTANT

    protected $fillable = [
        'center_code',
        'centerName',
    ];
    
    public function localFaithhomes()
    {
        return $this->hasMany(LocalFh::class, 'center_id');
    }
}
