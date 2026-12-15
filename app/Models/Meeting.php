<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Meeting extends Model {
    protected $fillable = ['intern_id','supervisor_id','title','topic','starts_at','ends_at'];
    protected function casts(): array { return ['starts_at' => 'datetime', 'ends_at' => 'datetime']; }
}
