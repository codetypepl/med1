<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Order extends Model
{
    use HasFactory;

    protected $table = 'orders';

    protected $fillable = [
        'patient_id',
        'order_id',
        'order_date',
        'status',
    ];

    protected $casts = [
        'order_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $hidden = [
        'patient_id',
        'created_at',
        'updated_at',
    ];


    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id', 'id');
    }

    public function testResults(): HasMany
    {
        return $this->hasMany(TestResult::class, 'order_id', 'id')
                    ->orderBy('performed_at', 'asc');
    }

    public function getFormattedResultsAttribute()
    {
        return $this->testResults->map(function (TestResult $result) {
            return [
                'name' => $result->test_name,
                'value' => $result->test_value,
                'reference' => $result->test_reference ?? '',
            ];
        });
    }

    public static function findOrCreateForPatient(int $patientId, string $orderId, ?Carbon $orderDate = null): Order
    {
        if ($patientId <= 0) {
            throw new \InvalidArgumentException('Patient ID must be a positive integer');
        }

        if (empty(trim($orderId))) {
            throw new \InvalidArgumentException('Order ID cannot be empty');
        }

        $orderDate = $orderDate ?? now();

        return self::firstOrCreate(
            [
                'patient_id' => $patientId,
                'order_id' => $orderId,
            ],
            [
                'order_date' => $orderDate,
                'status' => 'completed',
            ]
        );
    }

}