<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class MaterialOrTool extends Model
{
    use SoftDeletes;
    protected $table = 'materials_tools';

    protected $fillable = [
        'uuid', 'name', 'type', 'unit_price', 'unit',
        'stock_quantity', 'supplier', 'notes',
    ];

    protected $casts = [
        'unit_price'     => 'float',
        'stock_quantity' => 'integer',
    ];

    protected static function boot(): void
    {
        parent::boot();
        static::creating(static fn($m) => $m->uuid ??= (string) Str::uuid());
    }

    public function sessionUsages()
    {
        return $this->hasMany(SessionMaterialUsage::class, 'material_id');
    }

    public function services()
    {
        return $this->belongsToMany(Service::class, 'service_material', 'material_id', 'service_id')
            ->withPivot('default_quantity')
            ->withTimestamps();
    }

    public function practitionerTypes()
    {
        return $this->belongsToMany(PractitionerType::class, 'material_practitioner_type', 'material_id', 'practitioner_type_id')
            ->withTimestamps();
    }
}
