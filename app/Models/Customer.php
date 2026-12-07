<?php

namespace App\Models;

use App\Notifications\CustomerPasswordReset;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Customer extends Authenticatable
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'password', 'google_id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new CustomerPasswordReset($token));
    }

    public static function findByEmail(string $email): ?self
    {
        return static::query()->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($email))])->first();
    }
}
