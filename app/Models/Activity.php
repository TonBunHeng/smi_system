<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function record(string $event, Model $model): void
    {
        if (! auth()->id()) {
            return;
        }
        static::create(['actor_id' => auth()->id(), 'action' => $event, 'subject' => class_basename($model),
            'reference' => (string) $model->getKey(), 'created_at' => now()]);
    }
}
