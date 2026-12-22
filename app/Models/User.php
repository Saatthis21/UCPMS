<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $primaryKey = 'user_id';

    protected $fillable = [
        'ptj_id',
        'staff_id',
        'user_name',
        'email',
        'user_phone_number',
        'role',
        'finance_permission',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'signature_path',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function canPrepareVoucher(): bool
    {
        return $this->is_active && $this->role === 'finance_officer'
            && $this->ptj_id !== null && $this->finance_permission === 'preparer';
    }

    public function canPrepareLocalOrder(): bool
    {
        return $this->is_active && $this->role === 'finance_officer'
            && $this->ptj_id !== null && $this->finance_permission !== 'approver';
    }

    public function canApproveVoucher(): bool
    {
        return $this->is_active && $this->role === 'finance_officer'
            && $this->ptj_id === null && $this->finance_permission === 'approver';
    }

    public function ptjDepartment(): BelongsTo
    {
        return $this->belongsTo(PtjDepartment::class, 'ptj_id', 'ptj_id');
    }

    public function procurementRequests(): HasMany
    {
        return $this->hasMany(ProcurementRequest::class, 'user_id', 'user_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class, 'user_id', 'user_id');
    }

    public function deliveryOrders(): HasMany
    {
        return $this->hasMany(DeliveryOrder::class, 'user_id', 'user_id');
    }


    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'user_id', 'user_id');
    }
}