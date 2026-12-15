<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, Notifiable, SoftDeletes;

    protected $fillable = ['name', 'avatar', 'email', 'password', 'phone', 'role', 'status', 'last_login_at', 'student_id', 'birth_date', 'location', 'major', 'cv_path', 'cv_name', 'department_id', 'major_id', 'cohort_id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'last_login_at' => 'datetime', 'birth_date' => 'date', 'password' => 'hashed'];
    }

    protected static function booted(): void
    {
        // Keep the text major (used by the mobile API) and the department in step with the linked major.
        static::saving(function (User $user) {
            if ($user->major_id && $user->isDirty('major_id')) {
                $major = Major::find($user->major_id);
                $user->major = $major?->name ?? $user->major;
                $user->department_id = $major?->department_id ?? $user->department_id;
            }
        });
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function majorRecord()
    {
        return $this->belongsTo(Major::class, 'major_id');
    }

    public function cohort()
    {
        return $this->belongsTo(Cohort::class);
    }

    public function placements()
    {
        return $this->hasMany(Registration::class, 'intern_id');
    }

    public function supervisedPlacements()
    {
        return $this->hasMany(Registration::class, 'supervisor_id');
    }

    /** Active users this user may message: administrators, plus their students or supervisors. Administrators may message anyone. */
    public function messageContacts(): Builder
    {
        $query = static::where('status', 'active')->whereKeyNot($this->id);
        if (! $this->isAdministrator()) {
            $peers = Registration::visibleTo($this)->select($this->isStudent() ? 'supervisor_id' : 'intern_id');
            $query->where(fn ($q) => $q->administrators()->orWhereIn('id', $peers));
        }

        return $query;
    }

    public function unreadMessageCount(): int
    {
        return Message::where('to_user_id', $this->id)->whereNull('read_at')->whereIn('from_user_id', $this->messageContacts()->select('id'))->count();
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SuperAdmin->value;
    }

    /** Super Admins and Admins. */
    public function isAdministrator(): bool
    {
        return in_array($this->role, Role::administrators(), true);
    }

    public function isSupervisor(): bool
    {
        return $this->role === Role::Supervisor->value;
    }

    public function isStudent(): bool
    {
        return $this->role === Role::Student->value;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function getRoleLabelAttribute(): string
    {
        return Role::labelFor($this->role);
    }

    public function hasPermission(string $module, string $action = 'view'): bool
    {
        return $this->isSuperAdmin() || RolePermission::allows($this->role, $module, $action);
    }

    /** Whether this user may manage the given account: only Super Admins manage administrators. */
    public function canManageAccount(User $account): bool
    {
        return $this->isSuperAdmin() || ! $account->isAdministrator();
    }

    public function scopeAdministrators(Builder $query): Builder
    {
        return $query->whereIn('role', Role::administrators());
    }

    public static function defaultAvatar(): string
    {
        $svg = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'><circle cx='32' cy='32' r='32' fill='#d9d9d9'/><circle cx='32' cy='25' r='11' fill='#6b78b8'/><path d='M10 56c3-13 13-18 22-18s19 5 22 18a32 32 0 0 1-44 0z' fill='#6b78b8'/></svg>";

        return 'data:image/svg+xml,'.rawurlencode($svg);
    }

    public function getAvatarUrlAttribute(): string
    {
        return $this->avatar ? asset('storage/'.$this->avatar) : self::defaultAvatar();
    }
}
