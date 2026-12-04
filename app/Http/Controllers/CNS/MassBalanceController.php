<?php

namespace App\Http\Controllers\CNS;

use App\Http\Controllers\Controller;
use App\Models\CNS\CnsMassBalanceOpeningStock;
use App\Services\CNS\MassBalanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MassBalanceController extends Controller
{
    /** @var MassBalanceService */
    protected $massBalance;

    public function __construct(MassBalanceService $massBalance)
    {
        $this->massBalance = $massBalance;
    }

    public function index(Request $request)
    {
        $queryFilters = [
            'warehouse_id' => $request->query('warehouse_id', 'all'),
            'date_from'    => $request->query('date_from'),
            'date_to'      => $request->query('date_to'),
            'month'        => $request->query('month'),
        ];

        if ($request->ajax() || $request->boolean('ajax')) {
            return response()->json($this->massBalance->calculate($queryFilters));
        }

        return view('cns.inventory.mass-balance', [
            'warehouses'     => [],
            'rows'           => [],
            'summary'        => [
                'stok_awal'  => 0.0,
                'inbound'    => 0.0,
                'outbound'   => 0.0,
                'stok_akhir' => 0.0,
                'site_count' => 0,
            ],
            'filters'        => $this->massBalance->resolveFilters($queryFilters),
            'defaultFilters' => $this->massBalance->resolveFilters([]),
            'errors'         => [],
        ]);
    }

    public function export(Request $request)
    {
        $result = $this->massBalance->calculate([
            'warehouse_id'    => $request->query('warehouse_id', 'all'),
            'date_from'       => $request->query('date_from'),
            'date_to'         => $request->query('date_to'),
            'month'           => $request->query('month'),
            'include_details' => false,
        ]);

        $filters = $result['filters'];
        $filename = sprintf('mass-balance-%s-to-%s.csv', $filters['date_from'], $filters['date_to']);

        return response()->streamDownload(function () use ($result) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM so Excel opens Indonesian characters & columns cleanly
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Site / Warehouse', 'Tipe', 'Stok Awal (Kg)', 'Inbound (Kg)', 'Outbound (Kg)', 'Stok Akhir (Kg)']);

            foreach ($result['rows'] as $row) {
                fputcsv($out, [
                    $row['warehouse_name'],
                    $row['warehouse_type'] ?: '-',
                    number_format($row['stok_awal'], 2, '.', ''),
                    number_format($row['inbound'], 2, '.', ''),
                    number_format($row['outbound'], 2, '.', ''),
                    number_format($row['stok_akhir'], 2, '.', ''),
                ]);
            }

            $summary = $result['summary'];
            fputcsv($out, [
                'TOTAL (' . $summary['site_count'] . ' Site)',
                '',
                number_format($summary['stok_awal'], 2, '.', ''),
                number_format($summary['inbound'], 2, '.', ''),
                number_format($summary['outbound'], 2, '.', ''),
                number_format($summary['stok_akhir'], 2, '.', ''),
            ]);

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function saveOpeningStock(Request $request)
    {
        $validated = $request->validate([
            'effective_date'          => 'required|date',
            'items'                   => 'required|array',
            'items.*.opening_qty'     => 'nullable|numeric',
            'items.*.warehouse_name'  => 'nullable|string|max:150',
            'items.*.notes'           => 'nullable|string|max:255',
        ]);

        $effectiveDate = date('Y-m-d', strtotime($validated['effective_date']));
        $userId = Auth::id();
        $savedCount = 0;

        foreach ($validated['items'] as $warehouseId => $item) {
            if ($item['opening_qty'] === null || $item['opening_qty'] === '') {
                continue;
            }

            CnsMassBalanceOpeningStock::updateOrCreate(
                [
                    'warehouse_id'   => (int) $warehouseId,
                    'effective_date' => $effectiveDate,
                ],
                [
                    'warehouse_name' => $item['warehouse_name'] ?? null,
                    'opening_qty'    => (float) $item['opening_qty'],
                    'notes'          => $item['notes'] ?? null,
                    'updated_by'     => $userId,
                ]
            );
            $savedCount++;
        }

        return redirect()
            ->route('cns-mass-balance.index', array_filter([
                'warehouse_id' => $request->input('filter_warehouse_id', 'all'),
                'month'        => $request->input('filter_month'),
            ], function ($v) {
                return $v !== null && $v !== '';
            }))
            ->with('success', "Stok awal per {$effectiveDate} berhasil disimpan ({$savedCount} site).");
    }
}
