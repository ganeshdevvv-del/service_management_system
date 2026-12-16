<?php

namespace App\Models;

use App\Mail\WelcomeEmail;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

#[Fillable(['role_id', 'name', 'email', 'password', 'phone', 'address', 'gender', 'notes', 'status', 'profile'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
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

    public function sendWelcomeEmail(): void
    {
        try {
            Mail::to($this->email)->send(new WelcomeEmail($this));
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    public static function forRole(string $role): Builder
    {
        return self::whereHas('role', function (Builder $query) use ($role): void {
            $query->whereRaw('LOWER(name) = ?', [strtolower($role)]);
        });
    }

    public static function activeForRole(string $role): Builder
    {
        return self::forRole($role)->where('status', 1);
    }

    public static function activeRoleRule(string $role): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($role): void {
            if (! self::activeForRole($role)->whereKey($value)->exists()) {
                $fail("An active {$role} account is required.");
            }
        };
    }

    /** @return Collection<int, User> */
    public static function activeUsersWithRole(string $role): Collection
    {
        return self::activeForRole($role)->orderBy('name')->get(['id', 'name']);
    }

    public static function applySearch(Builder $users, ?string $search): void
    {
        $search = trim($search ?? '');
        if ($search !== '') {
            $users->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function sidebarLinks(): array
    {
        $role = strtolower(trim($this->role?->name ?? 'admin'));

        return config("sidebars.{$role}", config('sidebars.admin'));
    }

    public function nextStatus(): int
    {
        return $this->status === 1 ? 2 : 1;
    }

    public function statusLabel(): string
    {
        return $this->status === 1 ? 'Active' : 'Inactive';
    }

    public function dashboardRoute(): ?string
    {
        $role = strtolower(trim($this->role?->name ?? ''));

        return in_array($role, ['admin', 'manager', 'customer', 'employee', 'supplier'], true)
            ? $role.'.dashboard'
            : null;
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

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => 'integer',
        ];
    }
}
