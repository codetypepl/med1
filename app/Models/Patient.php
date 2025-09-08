<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;
use Tymon\JWTAuth\Contracts\JWTSubject;

class Patient extends Authenticatable implements JWTSubject
{
    use HasFactory;

    protected $table = 'patients';

    protected $fillable = [
        'patient_id',
        'name',
        'surname',
        'sex',
        'birth_date',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $hidden = [];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'patient_id', 'id')
                    ->orderBy('order_date', 'desc');
    }

    public function testResults()
    {
        return $this->hasManyThrough(
            TestResult::class,
            Order::class,
            'patient_id',
            'order_id',
            'id',
            'id'
        )->orderBy('performed_at', 'desc');
    }

    public static function findByCredentials(string $login, string $password): ?Patient
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $password)) {
            throw new \InvalidArgumentException('Password must be in YYYY-MM-DD format');
        }

        if (empty(trim($login))) {
            throw new \InvalidArgumentException('Login cannot be empty');
        }

        try {
            $birthDate = Carbon::createFromFormat('Y-m-d', $password);
        } catch (\Exception $e) {
            throw new \InvalidArgumentException('Invalid birth date format');
        }

        return self::whereRaw("CONCAT(LOWER(name), LOWER(surname)) = LOWER(?)", [$login])
                   ->whereDate('birth_date', $birthDate)
                   ->first();
    }

    public function getFullNameAttribute(): string
    {
        return $this->name . ' ' . $this->surname;
    }

    public function getLoginAttribute(): string
    {
        return $this->name . $this->surname;
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'patient_id' => $this->patient_id,
            'name' => $this->name,
            'surname' => $this->surname,
            'login' => $this->login,
        ];
    }

    public function getFormattedBirthDateAttribute(): string
    {
        return $this->birth_date->format('Y-m-d');
    }

    public function getAuthIdentifierName()
    {
        return 'id';
    }

    public function getAuthIdentifier()
    {
        return $this->getKey();
    }

    public function getAuthPassword()
    {
        return $this->birth_date->format('Y-m-d');
    }

    public function getRememberToken()
    {
        return null;
    }

    public function setRememberToken($value)
    {
    }

    public function getRememberTokenName()
    {
        return null;
    }
}