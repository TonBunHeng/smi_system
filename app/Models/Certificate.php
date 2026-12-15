<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    protected $fillable = ['registration_id', 'serial', 'details'];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    public function registration()
    {
        return $this->belongsTo(Registration::class);
    }
}
