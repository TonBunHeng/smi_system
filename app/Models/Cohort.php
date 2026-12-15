<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * An academic cohort (student group): academic year, semester, department,
 * major and batch. The text columns mirror the linked records so existing
 * reports and certificates keep their values.
 */
class Cohort extends Model
{
    protected $fillable = ['academic_year_id', 'department_id', 'major_id', 'academic_year', 'semester', 'department', 'major', 'batch'];

    protected static function booted(): void
    {
        static::saving(function (Cohort $cohort) {
            if ($cohort->academic_year_id && $cohort->isDirty('academic_year_id')) {
                $cohort->academic_year = AcademicYear::find($cohort->academic_year_id)?->name ?? $cohort->academic_year;
            }
            if ($cohort->major_id && $cohort->isDirty('major_id')) {
                $major = Major::with('department')->find($cohort->major_id);
                $cohort->major = $major?->name ?? $cohort->major;
                $cohort->department_id = $major?->department_id ?? $cohort->department_id;
                $cohort->department = $major?->department?->name ?? $cohort->department;
            }
        });
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function departmentRecord()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function majorRecord()
    {
        return $this->belongsTo(Major::class, 'major_id');
    }

    public function registrations()
    {
        return $this->hasMany(Registration::class);
    }

    public function students()
    {
        return $this->hasMany(User::class)->where('role', 'intern');
    }

    public function getLabelAttribute(): string
    {
        return implode(' · ', array_filter([$this->academic_year, $this->semester, $this->department, $this->major, $this->batch], 'strlen'));
    }
}
