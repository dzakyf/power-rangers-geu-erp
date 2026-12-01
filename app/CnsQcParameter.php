<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Master QC Parameter definition for CNS Quality Control & Inventory QC.
 */
class CnsQcParameter extends Model
{
    protected $table = 'cns_qc_parameters';

    protected $fillable = [
        'code',
        'name',
        'unit',
        'default_method',
        'tolerance_min',
        'tolerance_max',
        'is_mandatory_basic',
        'is_mandatory_outbound',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'tolerance_min'         => 'decimal:2',
        'tolerance_max'         => 'decimal:2',
        'is_mandatory_basic'    => 'boolean',
        'is_mandatory_outbound' => 'boolean',
        'sort_order'            => 'integer',
        'is_active'             => 'boolean',
    ];

    /**
     * Check whether a numeric value is within configured tolerance bounds.
     * Returns null when no value or no tolerance bound is configured.
     */
    public function isWithinTolerance($value): ?bool
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }
        $hasMin = $this->tolerance_min !== null && $this->tolerance_min !== '';
        $hasMax = $this->tolerance_max !== null && $this->tolerance_max !== '';
        if (!$hasMin && !$hasMax) {
            return null;
        }
        $num = (float) $value;
        if ($hasMin && $num < (float) $this->tolerance_min) {
            return false;
        }
        if ($hasMax && $num > (float) $this->tolerance_max) {
            return false;
        }
        return true;
    }

    /**
     * Scope query to active QC parameters only.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }

    /**
     * Scope query by canonical display order.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
    }

    /**
     * Dynamic EAV measurement values recorded for this parameter.
     */
    public function values()
    {
        return $this->hasMany(CnsQualityControlParameterValue::class, 'Parameter_Code', 'code');
    }
}
