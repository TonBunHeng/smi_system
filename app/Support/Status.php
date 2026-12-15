<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Translated labels and badge tones for record statuses. */
class Status
{
    private const TONES = [
        'pending' => 'warning', 'under_review' => 'info', 'approved' => 'success', 'rejected' => 'danger',
        'assigned' => 'info', 'in_progress' => 'teal', 'completed' => 'success', 'cancelled' => 'neutral',
        'active' => 'success', 'inactive' => 'neutral', 'draft' => 'neutral', 'open' => 'success', 'closed' => 'neutral',
        'submitted' => 'info', 'verified' => 'success', 'revoked' => 'danger', 'published' => 'success',
    ];

    public static function label(?string $status): string
    {
        return $status === null || $status === '' ? '—' : __(Str::of($status)->replace('_', ' ')->ucfirst()->toString());
    }

    public static function tone(?string $status): string
    {
        return self::TONES[$status] ?? 'neutral';
    }
}
