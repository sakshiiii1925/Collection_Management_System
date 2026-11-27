<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'mobile_number', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Role => dashboard route name. Order matters: first match wins.
     */
    public const DASHBOARD_ROUTES = [
        'Super Admin' => 'dashboard',
        'Manager' => 'manager.dashboard',
        'Branch Manager' => 'branch-manager.dashboard',
        'Product Manager' => 'product-manager.dashboard',
        'TCO Manager' => 'tco-manager.dashboard',
        'TCO' => 'tco.dashboard',
        'FOS' => 'fos.dashboard',
        'TEAM LEADER' => 'team-leader.dashboard',
        'HR Executive' => 'hr-executive.dashboard',
    ];

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('Super Admin');
    }

    /**
     * Route name of this user's own dashboard, or null if none assigned.
     */
    public function dashboardRoute(): ?string
    {
        foreach (self::DASHBOARD_ROUTES as $role => $route) {
            if ($this->hasRole($role) && Route::has($route)) {
                return $route;
            }
        }

        return null;
    }

    /**
     * Employee relation.
     */
    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }
}
