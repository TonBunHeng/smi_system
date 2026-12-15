<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One entry in a report's review thread: a decision, a comment or a resubmission. */
class ReportFeedback extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'report_feedback';

    protected $fillable = ['report_id', 'author_id', 'decision', 'comment'];

    public function report()
    {
        return $this->belongsTo(Report::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
