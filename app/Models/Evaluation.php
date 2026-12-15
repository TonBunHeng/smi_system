<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Evaluation extends Model {
    protected $fillable = ['intern_id','supervisor_id','professionalism','communication','notes','evaluated_at'];
    protected function casts(): array { return ['professionalism' => 'float', 'communication' => 'float', 'evaluated_at' => 'date']; }
}
