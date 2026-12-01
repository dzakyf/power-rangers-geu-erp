<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Dynamic EAV measurement value for a QC inspection and sample level.
 */
class CnsQualityControlParameterValue extends Model
{
    protected $table = 'cns_quality_control_parameter_values';

    protected $fillable = [
        'Quality_Control_ID',
        'Parameter_Code',
        'Sample_Level',
        'Value',
        'Method',
        'Diff',
        'Deviation',
    ];

    protected $casts = [
        'Quality_Control_ID' => 'integer',
        'Value'              => 'float',
        'Diff'               => 'float',
        'Deviation'          => 'float',
    ];

    /**
     * Master QC parameter definition for this measurement.
     */
    public function parameter()
    {
        return $this->belongsTo(CnsQcParameter::class, 'Parameter_Code', 'code');
    }
}
