<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One period during which a supervisor was responsible for a placement. */
class SupervisorAssignment extends Model
{
    public $timestamps = false;

    protected $fillable = ['registration_id', 'supervisor_id', 'assigned_by', 'assigned_at', 'ended_at'];

    protected function casts(): array
    {
        return ['assigned_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    public function registration()
    {
        return $this->belongsTo(Registration::class);
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function assigner()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
