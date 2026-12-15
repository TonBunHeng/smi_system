<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    protected $fillable = ['registration_id', 'serial', 'details', 'issued_by', 'revoked_at', 'revoked_by', 'revoked_reason'];

    protected function casts(): array
    {
        return ['details' => 'array', 'revoked_at' => 'datetime'];
    }

    public function isValid(): bool
    {
        return $this->revoked_at === null;
    }

    public function revoker()
    {
        return $this->belongsTo(User::class, 'revoked_by')->withTrashed();
    }

    public function verifyUrl(): string
    {
        return route('certificates.verify', ['serial' => $this->serial]);
    }

    public function registration()
    {
        return $this->belongsTo(Registration::class);
    }
}
