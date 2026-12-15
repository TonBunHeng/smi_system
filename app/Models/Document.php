<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    protected $fillable = ['registration_id', 'kind', 'name', 'path', 'uploaded_by'];

    protected $hidden = ['path'];

    public function registration()
    {
        return $this->belongsTo(Registration::class);
    }
}
