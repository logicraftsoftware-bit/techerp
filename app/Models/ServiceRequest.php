<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceRequest extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['purchase_date' => 'date', 'amc_start_date' => 'date', 'amc_end_date' => 'date', 'paid_amount' => 'decimal:2', 'preferred_date' => 'date', 'latitude' => 'decimal:7', 'longitude' => 'decimal:7'];
    }

    protected static function booted(): void
    {
        static::creating(function (ServiceRequest $request): void {
            if ($request->request_code) {
                return;
            }

            do {
                $request->request_code = 'SR-'.now()->format('ymd').'-'.random_int(1000, 9999);
            } while (static::where('request_code', $request->request_code)->exists());
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class)->withTrashed();
    }

    public function machineCategory(): BelongsTo
    {
        return $this->belongsTo(MachineCategory::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function referredByTechnician(): BelongsTo
    {
        return $this->belongsTo(Technician::class, 'referred_by_technician_id');
    }

    public function referredByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by_user_id');
    }

    public function amcPlans(): BelongsToMany
    {
        return $this->belongsToMany(AmcPlan::class)->withTimestamps();
    }

    public function scopeForTechnician(Builder $query, int $technicianId): Builder
    {
        $match = fn ($assignments) => $assignments->when($technicianId, fn ($q) => $q->where('technician_id', $technicianId));

        return $query->when($technicianId, fn ($q) => $q->whereHas('workAssignments', $match))
            ->withCount(['workAssignments' => $match])
            ->with(['workAssignments' => fn ($q) => $match($q)->with('technician')]);
    }

    public function workAssignments(): HasMany
    {
        return $this->hasMany(WorkAssignment::class);
    }

    public function customerAmcTagging(): BelongsTo
    {
        return $this->belongsTo(CustomerAmcTagging::class);
    }
}
