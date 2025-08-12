<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'balance',
        'api_key',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
    ];

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function updateBalance(float $amount): void
    {
        $this->increment('balance', $amount);
        $this->refresh();
    }

    public function generateApiKey(): void
    {
        $this->update(['api_key' => \Str::random(32)]);
    }
}
