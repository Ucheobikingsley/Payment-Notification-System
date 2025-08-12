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

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'balance',
        'api_key',
        'is_active',
        'is_admin',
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
            'balance' => 'decimal:2',
            'is_active' => 'boolean',
            'is_admin' => 'boolean',
        ];
    }

    /**
     * Get the user's payments (as sender)
     */
    public function sentPayments()
    {
        return $this->hasMany(Payment::class, 'sender_id');
    }

    /**
     * Get the user's received payments
     */
    public function receivedPayments()
    {
        return $this->hasMany(Payment::class, 'recipient_id');
    }

    /**
     * Update user's balance
     */
    public function updateBalance(float $amount): bool
    {
        $this->balance = max(0, $this->balance + $amount);
        return $this->save();
    }

    /**
     * Generate a new API key for the user
     */
    public function generateApiKey(): string
    {
        $this->api_key = 'pk_' . bin2hex(random_bytes(16));
        $this->balance = 0;
        $this->is_active = true;
        $this->save();
        return $this->api_key;
    }

    /**
     * Check if user has sufficient balance
     */
    public function hasSufficientBalance(float $amount): bool
    {
        return $this->balance >= $amount;
    }

    /**
     * Check if user is an admin
     */
    public function isAdmin(): bool
    {
        return $this->is_admin === true;
    }

    /**
     * Check if user can manage payments (admin or self)
     */
    public function canManagePayments(User $targetUser = null): bool
    {
        if ($this->isAdmin()) {
            return true;
        }
        
        // Regular users can only manage their own payments
        return $targetUser === null || $this->id === $targetUser->id;
    }
}
