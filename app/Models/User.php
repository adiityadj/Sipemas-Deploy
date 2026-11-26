<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = [
        'warga' => 'Warga',
        'admin' => 'Admin Desa',
        'petugas' => 'Petugas Penanganan',
        'kades' => 'Kepala Desa',
        'super_admin' => 'Super Admin',
    ];

    public const COMMUNITY_ROLES = ['warga', 'petugas', 'kades'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'role',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'nik_hash',
        'phone',
        'address',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone' => 'encrypted',
            'address' => 'encrypted',
            'password' => 'hashed',
        ];
    }

    public function landingRoute(): string
    {
        return match ($this->role) {
            'warga' => 'reports.index',
            'admin', 'petugas', 'kades' => 'staff.index',
            'super_admin' => 'accounts.index',
            default => 'home',
        };
    }
}
