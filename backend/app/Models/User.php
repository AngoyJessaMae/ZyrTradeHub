<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Auth\Passwords\CanResetPassword;

class User extends Authenticatable implements CanResetPasswordContract
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, SoftDeletes, CanResetPassword;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'role_id',
        'status',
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
            'password' => 'hashed',
        ];
    }

    public function role() { return $this->belongsTo(Role::class); }
    public function vendorProfile() { return $this->hasOne(VendorProfile::class); }
    public function customerProfile() { return $this->hasOne(CustomerProfile::class); }
    public function addresses() { return $this->hasMany(Address::class); }
    public function stockMovements() { return $this->hasMany(StockMovement::class, 'created_by'); }
    public function paymentSubmissions() { return $this->hasMany(PaymentSubmission::class, 'submitted_by'); }
    public function auditLogs() { return $this->hasMany(AuditLog::class); }
    public function paymentCollections() { return $this->hasMany(\App\Models\Payment::class, 'collected_by'); }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role?->slug, $roles, true);
    }
}
