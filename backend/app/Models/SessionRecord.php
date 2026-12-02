<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SessionRecord extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = [
        'uuid', 'patient_file_id', 'appointment_id', 'date',
        'service_id', 'coupon_id', 'service_name', 'service_price',
        'discount_amount', 'original_service_price',
        'total_materials_cost', 'net_profit', 'performed_by', 'notes',
        'payment_method', 'payment_amount', 'payment_confirmed_at', 'payment_confirmed_by',
        'clinical_confirmed_at', 'clinical_confirmed_by', 'clinical_notes',
    ];

    protected $casts = [
        'date'                   => 'date',
        'service_price'          => 'float',
        'discount_amount'        => 'float',
        'original_service_price' => 'float',
        'total_materials_cost'   => 'float',
        'net_profit'             => 'float',
        'payment_amount'         => 'float',
        'payment_confirmed_at'   => 'datetime',
        'clinical_confirmed_at'  => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();
        static::creating(static fn($m) => $m->uuid ??= (string) Str::uuid());
    }

    public function patientFile()
    {
        return $this->belongsTo(PatientFile::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    public function materialUsages()
    {
        return $this->hasMany(SessionMaterialUsage::class);
    }

    public function photos()
    {
        return $this->hasMany(PatientPhoto::class, 'session_id');
    }

    public function paymentConfirmedByUser()
    {
        return $this->belongsTo(User::class, 'payment_confirmed_by');
    }

    public function clinicalConfirmedByUser()
    {
        return $this->belongsTo(User::class, 'clinical_confirmed_by');
    }

    public function needsClinicalConfirm(): bool
    {
        return $this->payment_confirmed_at !== null && $this->clinical_confirmed_at === null;
    }
}
