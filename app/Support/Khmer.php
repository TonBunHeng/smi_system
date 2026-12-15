<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\Carbon;

class Khmer
{
    public const MONTHS = [1 => 'មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ'];

    public static function digits($v): string
    {
        if (app()->getLocale() === 'en') {
            return (string) $v;
        }

        return strtr((string) $v, ['0' => '០', '1' => '១', '2' => '២', '3' => '៣', '4' => '៤', '5' => '៥', '6' => '៦', '7' => '៧', '8' => '៨', '9' => '៩']);
    }

    /** ២០ មីនា ២០២៣ */
    public static function date($d): string
    {
        if (! $d) {
            return '—';
        }
        // Stored times are UTC; dates are shown as they fall in Cambodia (date-only values keep their day).
        $d = Carbon::parse($d)->timezone(config('iis.timezone'));
        if (Setting::get('date_format') === 'numeric') {
            return self::digits($d->format('d/m/Y'));
        }
        if (app()->getLocale() === 'en') {
            return $d->format('d M Y');
        }

        return self::digits($d->day).' '.self::MONTHS[$d->month].' '.self::digits($d->year);
    }

    /** មីនា ២០២៣ */
    public static function monthYear($d): string
    {
        $d = Carbon::parse($d);

        return app()->getLocale() === 'en' ? $d->format('M Y') : self::MONTHS[$d->month].' '.self::digits($d->year);
    }

    /** ២០ មីនា ២០២៣ · 14:05 (Cambodian time) */
    public static function datetime($d): string
    {
        if (! $d) {
            return '—';
        }

        return self::date($d).' · '.self::digits(Carbon::parse($d)->timezone(config('iis.timezone'))->format('H:i'));
    }

    /** មិថុនា - កញ្ញា ២០២៦ */
    public static function range($a, $b): string
    {
        if (! $a || ! $b) {
            return '—';
        }
        $a = Carbon::parse($a);
        $b = Carbon::parse($b);
        if (app()->getLocale() === 'en') {
            return $a->format('M Y').' – '.$b->format('M Y');
        }

        return self::MONTHS[$a->month].' - '.self::MONTHS[$b->month].' '.self::digits($b->year);
    }

    /** ២ ម៉ោងមុន / ៥ នាទីមុន / ២ ថ្ងៃមុន */
    public static function since($d): string
    {
        if (app()->getLocale() === 'en') {
            return Carbon::parse($d)->locale('en')->diffForHumans();
        }
        $s = max(0, now()->timestamp - Carbon::parse($d)->timestamp);
        if ($s < 60) {
            return 'ឥឡូវនេះ';
        }
        if ($s < 3600) {
            return self::digits(intdiv($s, 60)).' នាទីមុន';
        }
        if ($s < 86400) {
            return self::digits(intdiv($s, 3600)).' ម៉ោងមុន';
        }
        if ($s < 7 * 86400) {
            return self::digits(intdiv($s, 86400)).' ថ្ងៃមុន';
        }
        if ($s < 30 * 86400) {
            return self::digits(intdiv($s, 7 * 86400)).' សប្តាហ៍មុន';
        }

        return self::digits(intdiv($s, 30 * 86400)).' ខែមុន';
    }

    /** ថ្ងៃនេះ / ម្សិលមិញ / ១សប្តាហ៍មុន / មិនទាន់ចូល */
    public static function lastSeen($d): string
    {
        if (! $d) {
            return __('Never');
        }
        if (app()->getLocale() === 'en') {
            return self::since($d);
        }
        $d = Carbon::parse($d);
        if ($d->isToday()) {
            return 'ថ្ងៃនេះ';
        }
        if ($d->isYesterday()) {
            return 'ម្សិលមិញ';
        }
        $days = (int) $d->startOfDay()->diffInDays(now()->startOfDay(), true);
        if ($days < 7) {
            return self::digits($days).'ថ្ងៃមុន';
        }
        if ($days < 30) {
            return self::digits(intdiv($days, 7)).'សប្តាហ៍មុន';
        }

        return self::digits(intdiv($days, 30)).'ខែមុន';
    }

    /** 19-25 មីនា 2026  /  29 កុម្ភៈ-04 មីនា 2026 (Latin digits, as in the mobile design) */
    public static function periodShort($a, $b): string
    {
        $a = Carbon::parse($a);
        $b = Carbon::parse($b);
        if ($a->month === $b->month && $a->year === $b->year) {
            return sprintf('%02d-%02d %s %d', $a->day, $b->day, self::MONTHS[$b->month], $b->year);
        }

        return sprintf('%02d %s-%02d %s %d', $a->day, self::MONTHS[$a->month], $b->day, self::MONTHS[$b->month], $b->year);
    }

    public static function status(string $s): string
    {
        if (app()->getLocale() === 'en') {
            return ucfirst($s);
        }

        return ['active' => 'សកម្ម', 'pending' => 'រង់ចាំអនុម័ត', 'inactive' => 'អសកម្ម', 'rejected' => 'បានបដិសេធ',
            'open' => 'កំពុងបើក', 'draft' => 'សេចក្តីព្រាង', 'closed' => 'បានបិទ'][$s] ?? $s;
    }
}
