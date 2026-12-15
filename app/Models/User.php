<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, Notifiable;

    protected $fillable = ['name', 'avatar', 'email', 'password', 'phone', 'role', 'status', 'last_login_at', 'student_id', 'birth_date', 'location', 'major', 'cv_path', 'cv_name'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'last_login_at' => 'datetime', 'birth_date' => 'date', 'password' => 'hashed'];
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
