<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerAmcTagging extends Model
{
    public const CUSTOMER_TYPES = ['in_warranty' => 'In Warranty', 'amc' => 'AMC', 'out_of_warranty' => 'Out Of Warranty', 'purchase' => 'Purchase'];

    public const WARRANTY_TYPES = ['in_warranty', 'out_of_warranty'];

    protected $fillable = ['customer_type', 'customer_id', 'machine_id', 'amc_plan_id', 'service_count', 'payment_collected_by', 'paid_amount', 'payment_method', 'payment_remarks', 'purchase_date', 'start_date', 'end_date', 'created_by'];

    protected function casts(): array
    {
        return ['service_count' => 'integer', 'paid_amount' => 'decimal:2', 'purchase_date' => 'date', 'start_date' => 'date', 'end_date' => 'date'];
    }

    public function getCustomerTypeLabelAttribute(): string
    {
        return self::CUSTOMER_TYPES[$this->customer_type] ?? 'Out Of Warranty';
    }

    public static function calculateEndDate(CarbonInterface $startDate, string $duration): CarbonInterface
    {
        $years = match ($duration) {
            '1_year' => 1,
            '2_years' => 2,
            '3_years' => 3,
            default => throw new \InvalidArgumentException('Unsupported AMC duration.'),
        };

        return $startDate->copy()->addYearsNoOverflow($years)->subDay();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function amcPlan(): BelongsTo
    {
        return $this->belongsTo(AmcPlan::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class)->orderBy('amc_service_number');
    }
}
