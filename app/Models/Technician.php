<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Technician extends Authenticatable
{
    use HasApiTokens, Notifiable, SoftDeletes;

    protected $guarded = ['id'];

    protected $hidden = ['password'];

    protected static function booted(): void
    {
        static::creating(function (Technician $technician) {
            if ($technician->employee_code) {
                return;
            }

            $prefix = str($technician->name)->upper()->replaceMatches('/[^A-Z]/', '')->substr(0, 2)->padRight(2, 'X');
            do {
                $code = $prefix.random_int(100000, 999999);
            } while (self::withTrashed()->where('employee_code', $code)->exists());

            $technician->employee_code = $code;
        });
    }

    protected function casts(): array
    {
        return ['date_of_birth' => 'date', 'joining_date' => 'date', 'id_card_valid_till' => 'date', 'monthly_salary' => 'decimal:2', 'daily_salary' => 'decimal:2', 'hourly_rate' => 'decimal:2', 'overtime_rate' => 'decimal:2', 'monthly_paid_leave_days' => 'integer'];
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reporting_manager_id');
    }

    public function departmentMaster(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function reportingUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporting_user_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(self::class, 'reporting_manager_id');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class)->withPivot(['skill_level', 'experience_years', 'certification', 'certification_expiry', 'remarks'])->withTimestamps();
    }

    public function commissionTypes(): BelongsToMany
    {
        return $this->belongsToMany(CommissionType::class, 'commission_type_technician')->withTimestamps();
    }

    public function workAssignments(): HasMany
    {
        return $this->hasMany(WorkAssignment::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(TechnicianLeave::class);
    }

    public function salaryRecords(): HasMany
    {
        return $this->hasMany(SalaryRecord::class);
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    public function loginLogs(): HasMany
    {
        return $this->hasMany(TechnicianLoginLog::class);
    }
}
