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

    public const RESIDENCY_PENDING = 'pending';

    public const RESIDENCY_APPROVED = 'approved';

    public const RESIDENCY_REJECTED = 'rejected';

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
        'residency_photo_path',
        'residency_ktp_path',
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
            'residency_reviewed_at' => 'datetime',
            'residency_version' => 'integer',
        ];
    }

    public function canSubmitReports(): bool
    {
        return $this->role === 'warga'
            && in_array($this->residency_status, [null, self::RESIDENCY_APPROVED], true);
    }

    public function requiresResidencyReview(): bool
    {
        return $this->role === 'warga' && ! $this->canSubmitReports();
    }

    public function canResubmitResidency(bool $hasKtpPhoto): bool
    {
        return $this->residency_status === self::RESIDENCY_REJECTED
            || ($this->residency_status === self::RESIDENCY_PENDING && ! $hasKtpPhoto);
    }

    public function queueResidencyReview(): void
    {
        $this->forceFill([
            'residency_status' => self::RESIDENCY_PENDING,
            'residency_version' => (int) $this->residency_version + 1,
            'residency_reviewed_at' => null,
            'residency_reviewed_by' => null,
            'residency_note' => null,
            'residency_photo_path' => null,
        ]);
    }

    public function landingRoute(): string
    {
        return match ($this->role) {
            'warga' => $this->canSubmitReports() ? 'reports.index' : 'residency.show',
            'admin', 'petugas', 'kades' => 'staff.index',
            'super_admin' => 'accounts.index',
            default => 'home',
        };
    }
}
