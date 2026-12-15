<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Program extends Model { protected $fillable=['employment_type','company_id','title','department','description','slots','start_date','end_date','status']; public function company(){return $this->belongsTo(Company::class);} public function registrations(){return $this->hasMany(Registration::class);} }
