<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CnsMonthlyVolumeAllocation extends Model
{
    protected $table = 'cns_monthly_volume_allocations';

    protected $guarded = ['id'];

    protected $casts = [
        'total_volume_mt' => 'float',
    ];
}
