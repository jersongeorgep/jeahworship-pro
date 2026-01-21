<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LocalFh extends Model
{
    use HasFactory;

    protected $table = 'local_fhs'; // IMPORTANT

    protected $fillable = [
        'center_id',
        'code',
        'localName',
        'address',
        'contact',
    ];
    
    public function center(){
     return $this->belongsTo(CenterFaithhome::class, 'center_id');
     }

    public $timestamps = true;
}
