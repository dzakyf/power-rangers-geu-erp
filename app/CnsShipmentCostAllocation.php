<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CnsShipmentCostAllocation extends Model
{
    public const STATUS_DRAFT = 'DRAFT';
    public const STATUS_FINAL = 'FINAL';

    public const CATEGORIES = [
        'freight'   => 'Freight',
        'trucking'  => 'Trucking',
        'surveyor'  => 'Surveyor',
        'port'      => 'Port',
        'emkl'      => 'EMKL',
        'flexibag'  => 'Flexibag',
        'bl_fee'    => 'B/L Fee',
        'bk'        => 'BK',
        'pe_bpdpks' => 'PE/BPDPKS',
    ];

    protected $table = 'cns_shipment_cost_allocations';

    protected $guarded = ['id'];

    protected $casts = [
        'default_exchange_rate'  => 'float',
        'total_freight_usd'      => 'float',
        'total_trucking_usd'     => 'float',
        'total_surveyor_usd'     => 'float',
        'total_port_usd'         => 'float',
        'total_emkl_usd'         => 'float',
        'total_flexibag_usd'     => 'float',
        'total_bl_fee_usd'       => 'float',
        'total_bk_usd'           => 'float',
        'total_pe_bpdpks_usd'    => 'float',
        'total_cost_usd'         => 'float',
        'total_cost_idr'         => 'float',
        'volume_mt'              => 'float',
        'bc_qty'                 => 'float',
        'container_count'        => 'integer',
        'cost_per_mt_usd'        => 'float',
        'cost_per_container_usd' => 'float',
        'cost_per_bc_qty_usd'    => 'float',
        'finalized_at'           => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(CnsShipmentCostAllocationItem::class, 'allocation_id', 'id');
    }

    public function shippingInstruction()
    {
        return $this->belongsTo(ShippingInstruction::class, 'si_id', 'id');
    }

    public function isFinal(): bool
    {
        return strtoupper((string) $this->status) === self::STATUS_FINAL;
    }

    /**
     * Recalculate category totals, grand totals (USD & IDR), and unit costs from persisted items.
     */
    public function recalculateTotals(): void
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        $byCategory = array_fill_keys(array_keys(self::CATEGORIES), 0.0);
        $totalUsd = 0.0;
        $totalIdr = 0.0;

        foreach ($items as $item) {
            $cat = strtolower((string) $item->category);
            if (array_key_exists($cat, $byCategory)) {
                $byCategory[$cat] += (float) $item->amount_usd;
            }
            $totalUsd += (float) $item->amount_usd;
            $totalIdr += (float) $item->amount_idr;
        }

        $volumeMt = (float) $this->volume_mt;
        $bcQty = (float) $this->bc_qty;
        $containerCount = (int) $this->container_count;

        foreach ($byCategory as $cat => $val) {
            $this->{"total_{$cat}_usd"} = round($val, 4);
        }
        $this->total_cost_usd = round($totalUsd, 4);
        $this->total_cost_idr = round($totalIdr, 2);
        $this->cost_per_mt_usd = $volumeMt > 0 ? round($totalUsd / $volumeMt, 4) : 0.0;
        $this->cost_per_container_usd = $containerCount > 0 ? round($totalUsd / $containerCount, 4) : 0.0;
        $this->cost_per_bc_qty_usd = $bcQty > 0 ? round($totalUsd / $bcQty, 4) : 0.0;
    }

    /**
     * Format category totals and unit costs dynamically based on each item's input currency.
     */
    public function formatIndexDisplay(): array
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        $byCat = [];
        $hasUsd = false;
        $hasIdr = false;

        foreach ($items as $item) {
            $cat = strtolower((string) $item->category);
            $curr = strtoupper(trim((string) $item->currency)) === 'IDR' ? 'IDR' : 'USD';
            $byCat[$cat][$curr] = ($byCat[$cat][$curr] ?? 0.0) + (float) $item->amount;
            if ($curr === 'IDR') {
                $hasIdr = true;
            } else {
                $hasUsd = true;
            }
        }

        $categories = [];
        foreach (array_keys(self::CATEGORIES) as $cat) {
            $usd = $byCat[$cat]['USD'] ?? null;
            $idr = $byCat[$cat]['IDR'] ?? null;
            if ($usd !== null && $idr !== null) {
                $categories[$cat] = '$' . number_format($usd, 2) . ' / Rp ' . number_format($idr, 0, ',', '.');
            } elseif ($idr !== null) {
                $categories[$cat] = 'Rp ' . number_format($idr, 0, ',', '.');
            } elseif ($usd !== null) {
                $categories[$cat] = '$' . number_format($usd, 2);
            } else {
                $categories[$cat] = '-';
            }
        }

        $formatUnit = function (float $divisor) use ($hasUsd, $hasIdr): string {
            $usdVal = $divisor > 0 ? ((float) $this->total_cost_usd / $divisor) : 0.0;
            $idrVal = $divisor > 0 ? ((float) $this->total_cost_idr / $divisor) : 0.0;

            if ($hasIdr && !$hasUsd) {
                return 'Rp ' . number_format($idrVal, 0, ',', '.');
            }
            if ($hasUsd && $hasIdr) {
                return '$' . number_format($usdVal, 2) . ' / Rp ' . number_format($idrVal, 0, ',', '.');
            }
            return '$' . number_format($usdVal, 2);
        };

        return [
            'categories'      => $categories,
            'cost_per_mt'     => $formatUnit((float) $this->volume_mt),
            'cost_per_bc_qty' => $formatUnit((float) $this->bc_qty),
        ];
    }

    /**
     * Generate the next unique allocation_no in format CA/EXP/001/XI/2026.
     */
    public static function generateNextAllocationNo(): string
    {
        $romans = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $roman = $romans[(int) date('n')];
        $year = date('Y');
        $prefix = 'CA/EXP/';
        $suffix = "/{$roman}/{$year}";

        $existing = self::query()
            ->where('allocation_no', 'like', $prefix . '%' . $suffix)
            ->pluck('allocation_no')
            ->all();

        $maxSeq = 0;
        $pattern = '/^' . preg_quote($prefix, '/') . '(\d+)' . preg_quote($suffix, '/') . '$/';
        foreach ($existing as $no) {
            if (preg_match($pattern, trim((string) $no), $m)) {
                $seq = (int) $m[1];
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }

        return $prefix . str_pad((string) ($maxSeq + 1), 3, '0', STR_PAD_LEFT) . $suffix;
    }
}
