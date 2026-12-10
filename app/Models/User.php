<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'role_id',
    'name',
    'email',
    'password',
    'phone',
    'address',
    'gender',
    'department',
    'designation',
    'company_name',
    'notes',
    'status',
    'profile',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function jobsAsEmployee(): HasMany
    {
        return $this->hasMany(Job::class, 'employee_id');
    }

    public function customerJobs(): HasMany
    {
        return $this->hasMany(Job::class, 'customer_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'customer_id');
    }

    public function supplierOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'supplier_id');
    }

    public function hasRole(string $roleName): bool
    {
        return strtolower(trim($this->role?->name ?? '')) === strtolower(trim($roleName));
    }

    public function profileImageUrl(): ?string
    {
        if (! $this->profile) {
            return null;
        }

        if (filter_var($this->profile, FILTER_VALIDATE_URL)) {
            return $this->profile;
        }

        if (str_starts_with($this->profile, 'images/users/')) {
            return Storage::disk('public')->url($this->profile);
        }

        return asset($this->profile);
    }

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
            'status' => 'integer',
        ];
    }
}
