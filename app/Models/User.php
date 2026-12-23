<?php

namespace App\Models;

use App\Services\Access\AccessResolver;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin' && $this->canUseWorkspace();
    }

    public function canUseWorkspace(): bool
    {
        // Local opt-in is not an authorization grant. Production stays off
        // until security review and institutional rollout gates are met.
        return app()->environment(['local', 'testing'])
            && config('siprodi.bootstrap_panel_enabled') === true
            && app(AccessResolver::class)->assignments($this)->isNotEmpty();
    }
}
