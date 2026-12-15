<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use SoftDeletes;

    public const KINDS = ['cv' => 'CV', 'agreement' => 'Agreement', 'request' => 'Request letter', 'certificate' => 'Certificate', 'other' => 'Other'];

    protected $fillable = ['registration_id', 'kind', 'name', 'path', 'uploaded_by', 'status', 'reviewed_by', 'reviewed_at', 'review_note'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withTrashed();
    }

    protected $hidden = ['path'];

    public function registration()
    {
        return $this->belongsTo(Registration::class)->withTrashed();
    }
}
