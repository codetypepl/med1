<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class TestResult extends Model
{
    use HasFactory;

    protected $table = 'test_results';

    protected $fillable = [
        'order_id',
        'test_name',
        'test_value',
        'test_reference',
        'performed_at',
    ];

    protected $casts = [
        'performed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $hidden = [
        'id',
        'order_id',
        'performed_at',
        'created_at',
        'updated_at',
    ];


    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }

    public function patient()
    {
        return $this->hasOneThrough(
            Patient::class,
            Order::class,
            'id',
            'id',
            'order_id',
            'patient_id'
        );
    }

    public static function createForOrder(
        int $orderId,
        string $testName,
        string $testValue,
        ?string $testReference = null,
        ?Carbon $performedAt = null
    ): TestResult {
        if ($orderId <= 0) {
            throw new \InvalidArgumentException('Order ID must be a positive integer');
        }

        if (empty(trim($testName))) {
            throw new \InvalidArgumentException('Test name cannot be empty');
        }

        if (empty(trim($testValue))) {
            throw new \InvalidArgumentException('Test value cannot be empty');
        }

        $performedAt = $performedAt ?? now();

        return self::create([
            'order_id' => $orderId,
            'test_name' => trim($testName),
            'test_value' => trim($testValue),
            'test_reference' => $testReference ? trim($testReference) : null,
            'performed_at' => $performedAt,
        ]);
    }

}