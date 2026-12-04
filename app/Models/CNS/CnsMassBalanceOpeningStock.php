<?php

namespace App\Models\CNS;

use Illuminate\Database\Eloquent\Model;

class CnsMassBalanceOpeningStock extends Model
{
    protected $table = 'cns_mass_balance_opening_stocks';

    protected $fillable = [
        'warehouse_id',
        'warehouse_name',
        'effective_date',
        'opening_qty',
        'notes',
        'updated_by',
    ];

    protected $casts = [
        'warehouse_id'   => 'integer',
        'opening_qty'    => 'float',
        'effective_date' => 'date:Y-m-d',
    ];
}
