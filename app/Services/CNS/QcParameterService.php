<?php

namespace App\Services\CNS;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Centralized service for dynamic CNS Quality Control & Inventory QC parameters.
 */
class QcParameterService
{
    /**
     * Canonical short grid header labels for the 10 legacy QC parameter codes.
     */
    private const GRID_SHORT_NAMES = [
        'FFA_As_Palmitic' => 'FFA Palmitic',
        'FFA_As_Oleic'    => 'FFA Oleic',
        'Moisture'        => 'Moisture',
        'Impurities'      => 'Impurities',
        'Unsaponifiables' => 'Unsaponifiables',
        'Sulphur'         => 'Sulfur',
        'IV'              => 'IV',
        'Total_Chlorides' => 'Chlorides',
        'Phosphorus'      => 'Phosphorus',
        'Total_Metals'    => 'Metals',
    ];

    /**
     * Canonical default QC parameter definitions used as fallback when the
     * cns_qc_parameters table does not exist or DB is unreachable.
     */
    public function defaultDefinitions(): array
    {
        return [
            [
                'code'                  => 'FFA_As_Palmitic',
                'name'                  => 'FFA (As Palmitic)',
                'unit'                  => '%',
                'default_method'        => null,
                'is_mandatory_basic'    => true,
                'is_mandatory_outbound' => true,
                'sort_order'            => 1,
                'is_active'             => true,
            ],
            [
                'code'                  => 'FFA_As_Oleic',
                'name'                  => 'FFA (As Oleic)',
                'unit'                  => '%',
                'default_method'        => null,
                'is_mandatory_basic'    => true,
                'is_mandatory_outbound' => true,
                'sort_order'            => 2,
                'is_active'             => true,
            ],
            [
                'code'                  => 'Moisture',
                'name'                  => 'Moisture',
                'unit'                  => '%',
                'default_method'        => null,
                'is_mandatory_basic'    => true,
                'is_mandatory_outbound' => true,
                'sort_order'            => 3,
                'is_active'             => true,
            ],
            [
                'code'                  => 'Impurities',
                'name'                  => 'Impurities',
                'unit'                  => '%',
                'default_method'        => null,
                'is_mandatory_basic'    => true,
                'is_mandatory_outbound' => true,
                'sort_order'            => 4,
                'is_active'             => true,
            ],
            [
                'code'                  => 'Unsaponifiables',
                'name'                  => 'Unsaponifiables',
                'unit'                  => '%',
                'default_method'        => null,
                'is_mandatory_basic'    => false,
                'is_mandatory_outbound' => true,
                'sort_order'            => 5,
                'is_active'             => true,
            ],
            [
                'code'                  => 'Sulphur',
                'name'                  => 'Total Sulfur',
                'unit'                  => 'ppm',
                'default_method'        => null,
                'is_mandatory_basic'    => false,
                'is_mandatory_outbound' => true,
                'sort_order'            => 6,
                'is_active'             => true,
            ],
            [
                'code'                  => 'IV',
                'name'                  => 'Iodine Value (IV)',
                'unit'                  => 'g I2/100g',
                'default_method'        => null,
                'is_mandatory_basic'    => false,
                'is_mandatory_outbound' => true,
                'sort_order'            => 7,
                'is_active'             => true,
            ],
            [
                'code'                  => 'Total_Chlorides',
                'name'                  => 'Chlorides',
                'unit'                  => 'ppm',
                'default_method'        => null,
                'is_mandatory_basic'    => false,
                'is_mandatory_outbound' => true,
                'sort_order'            => 8,
                'is_active'             => true,
            ],
            [
                'code'                  => 'Phosphorus',
                'name'                  => 'Phosphorus',
                'unit'                  => 'ppm',
                'default_method'        => null,
                'is_mandatory_basic'    => false,
                'is_mandatory_outbound' => true,
                'sort_order'            => 9,
                'is_active'             => true,
            ],
            [
                'code'                  => 'Total_Metals',
                'name'                  => 'Total Metals',
                'unit'                  => 'ppm',
                'default_method'        => null,
                'is_mandatory_basic'    => false,
                'is_mandatory_outbound' => true,
                'sort_order'            => 10,
                'is_active'             => true,
            ],
        ];
    }

    /**
     * Exact column names present on the legacy cns_quality_control_details table.
     */
    public function legacyColumnCodes(): array
    {
        return [
            'FFA_As_Palmitic',
            'FFA_As_Oleic',
            'Moisture',
            'Impurities',
            'Unsaponifiables',
            'Sulphur',
            'IV',
            'Total_Chlorides',
            'Phosphorus',
            'Total_Metals',
        ];
    }

    /**
     * Concise DHTMLX grid column label for known legacy codes, or full name for custom parameters.
     */
    public function getGridShortName(string $code, string $name): string
    {
        return self::GRID_SHORT_NAMES[$code] ?? $name;
    }

    /**
     * Active QC parameters ordered canonically for new forms & active grid headers.
     */
    public function getActiveParameters(): Collection
    {
        return $this->queryMasterParameters(true);
    }

    /**
     * All QC parameters (active and soft-deactivated) ordered canonically.
     */
    public function getAllParameters(): Collection
    {
        return $this->queryMasterParameters(false);
    }

    /**
     * Active parameters plus any inactive parameter present in $recordedCodes for edit screens.
     */
    public function getParametersForEdit(array $recordedCodes = []): Collection
    {
        return $this->filterParametersWithRecorded($recordedCodes);
    }

    /**
     * Active parameters plus any inactive parameter present in $recordedCodes for monthly stats.
     */
    public function getParametersForStats(array $recordedCodes = []): Collection
    {
        return $this->filterParametersWithRecorded($recordedCodes);
    }

    /**
     * Parse numeric input string/scalar (treating empty, null, or '-' as null, stripping commas).
     */
    public function parseNumericInput($value): ?float
    {
        if ($value === null || is_bool($value) || is_array($value) || is_object($value)) {
            return null;
        }

        $raw = trim((string) $value);
        if ($raw === '' || $raw === '-') {
            return null;
        }

        $cleaned = str_replace(',', '', $raw);

        return ($cleaned !== '' && is_numeric($cleaned)) ? round((float) $cleaned, 2) : null;
    }

    /**
     * Validate that a submitted value is empty/null/'-' or strictly numeric after comma stripping.
     */
    public function isStrictNumericOrEmpty($value): bool
    {
        if ($value === null) {
            return true;
        }

        if (is_bool($value) || is_array($value) || is_object($value)) {
            return false;
        }

        $raw = trim((string) $value);
        if ($raw === '' || $raw === '-') {
            return true;
        }

        $cleaned = str_replace(',', '', $raw);

        return $cleaned !== '' && is_numeric($cleaned);
    }

    /**
     * Format a numeric QC value for DHTMLX grid display, appending '%' when unit is '%'.
     */
    public function formatGridValue($value, string $unit = ''): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $numeric = $this->parseNumericInput($value);
        if ($numeric === null) {
            return null;
        }

        return number_format($numeric, 2, '.', ',') . (trim($unit) === '%' ? '%' : '');
    }

    /**
     * Compute dynamic DHTMLX grid column indices & serialized parameter metadata.
     */
    public function buildQualityGridConfig(Collection $params): array
    {
        $leadingCols = 6;
        $count = $params->count();
        $topStart = $leadingCols;
        $middleStart = $leadingCols + $count;
        $bottomStart = $leadingCols + (2 * $count);
        $avgStart = $leadingCols + (3 * $count);
        $tailStart = $leadingCols + (4 * $count);

        $serializedParams = [];
        foreach ($params as $param) {
            $code = (string) $param->code;
            $name = (string) $param->name;
            $serializedParams[] = [
                'code'                  => $code,
                'name'                  => $name,
                'grid_label'            => $this->getGridShortName($code, $name),
                'unit'                  => (string) ($param->unit ?? '%'),
                'default_method'        => isset($param->default_method) && $param->default_method !== '' ? (string) $param->default_method : null,
                'is_mandatory_basic'    => (bool) ($param->is_mandatory_basic ?? false),
                'is_mandatory_outbound' => (bool) ($param->is_mandatory_outbound ?? false),
                'sort_order'            => (int) ($param->sort_order ?? 0),
                'is_active'             => (bool) ($param->is_active ?? true),
            ];
        }

        return [
            'leadingCols'    => $leadingCols,
            'paramCount'     => $count,
            'topStart'       => $topStart,
            'middleStart'    => $middleStart,
            'bottomStart'    => $bottomStart,
            'avgStart'       => $avgStart,
            'tailStart'      => $tailStart,
            'attachmentCol'  => $tailStart,
            'contractCol'    => $tailStart + 1,
            'bookingCol'     => $tailStart + 2,
            'categoryCol'    => $tailStart + 3,
            'tankCol'        => $tailStart + 4,
            'methodsCol'     => $tailStart + 5,
            'internalCol'    => $tailStart + 6,
            'paramValuesCol' => $tailStart + 7,
            'totalCols'      => $tailStart + 8,
            'params'         => $serializedParams,
        ];
    }

    /**
     * Validate numeric inputs across all/submitted parameters and mandatory fields across active parameters.
     */
    public function validateSubmission(
        Request $r,
        string $qcType,
        Collection $activeParams,
        bool $requireMandatory = true,
        ?Collection $allParams = null
    ): ?string {
        $qcTypeUpper = strtoupper(trim($qcType));
        $validationParams = $allParams ?? $activeParams;
        $levelLabels = [
            'top'      => 'Top',
            'middle'   => 'Middle',
            'bottom'   => 'Bottom',
            'avg'      => 'Average',
            'internal' => 'Internal',
        ];

        $labelByCode = [];
        foreach ($validationParams as $param) {
            $labelByCode[(string) $param->code] = (string) $param->name;
        }
        foreach ($activeParams as $param) {
            $code = (string) $param->code;
            if (!isset($labelByCode[$code])) {
                $labelByCode[$code] = (string) $param->name;
            }
        }

        // 1. Strict numeric validation across known parameters (including historical inactive ones)
        foreach ($validationParams as $param) {
            $code = (string) $param->code;
            $name = (string) $param->name;
            foreach ($levelLabels as $prefix => $levelLabel) {
                $key = "{$prefix}_{$code}";
                if ($r->has($key) && !$this->isStrictNumericOrEmpty($r->input($key))) {
                    return "Nilai {$name} ({$levelLabel}) harus berupa angka yang valid.";
                }
            }
        }

        // 2. Strict numeric validation across any submitted prefixed inputs (including MC/IMP aliases & dynamic codes)
        foreach ($r->all() as $inputKey => $inputVal) {
            if (!is_string($inputKey)) {
                continue;
            }
            if (!preg_match('/^(top|middle|bottom|avg|internal)_(.+)$/', $inputKey, $matches)) {
                continue;
            }
            if ($this->isStrictNumericOrEmpty($inputVal)) {
                continue;
            }

            $prefix = $matches[1];
            $suffix = $matches[2];
            $displayName = $this->resolveDisplayNameForSuffix($suffix, $labelByCode);

            return "Nilai {$displayName} ({$levelLabels[$prefix]}) harus berupa angka yang valid.";
        }

        if (!$requireMandatory) {
            return null;
        }

        // 3. Mandatory validation strictly against active parameters
        foreach ($activeParams as $param) {
            if (isset($param->is_active) && !$param->is_active) {
                continue;
            }

            $code = (string) $param->code;
            $name = (string) $param->name;

            if ($qcTypeUpper === 'SURVEYOR') {
                if ((bool) ($param->is_mandatory_basic ?? false) && $this->readLevelNumericValue($r, 'avg', $code) === null) {
                    return "Parameter {$name} wajib diisi pada nilai COA Surveyor.";
                }
                continue;
            }

            if ($qcTypeUpper === 'OUTBOUND') {
                if (!(bool) ($param->is_mandatory_outbound ?? false)) {
                    continue;
                }
                foreach (['top' => 'Top', 'middle' => 'Middle', 'bottom' => 'Bottom'] as $prefix => $levelLabel) {
                    if ($this->readLevelNumericValue($r, $prefix, $code) === null) {
                        return "Parameter {$name} ({$levelLabel}) wajib diisi untuk QC Outbound.";
                    }
                }
                continue;
            }

            // INBOUND, DAILY_QC, and other standard inspection types
            if ((bool) ($param->is_mandatory_basic ?? false)) {
                foreach (['top' => 'Top', 'middle' => 'Middle', 'bottom' => 'Bottom'] as $prefix => $levelLabel) {
                    if ($this->readLevelNumericValue($r, $prefix, $code) === null) {
                        return "Parameter {$name} ({$levelLabel}) wajib diisi.";
                    }
                }
            }
        }

        return null;
    }

    /**
     * Extract Surveyor laboratory methods and comparison metrics (diff & % deviation vs internal).
     */
    public function extractMethodsAndComparisons(Request $r, string $qcType, Collection $params): array
    {
        if (strtoupper(trim($qcType)) !== 'SURVEYOR') {
            return [
                'methods'         => [],
                'diffs'           => [],
                'deviations'      => [],
                'methods_json'    => null,
                'diffs_json'      => null,
                'deviations_json' => null,
            ];
        }

        $methods = [];
        $diffs = [];
        $deviations = [];

        foreach ($params as $param) {
            $code = is_object($param) ? (string) $param->code : (is_array($param) ? (string) ($param['code'] ?? '') : (string) $param);
            if ($code === '') {
                continue;
            }

            $methodKey = "method_{$code}";
            if ($r->filled($methodKey)) {
                $trimmed = trim((string) $r->input($methodKey));
                if ($trimmed !== '') {
                    $methods[$code] = $trimmed;
                }
            }

            $avg = $this->readLevelNumericValue($r, 'avg', $code);
            $int = $this->readLevelNumericValue($r, 'internal', $code);
            if ($avg !== null && $int !== null) {
                $diff = round(abs($avg - $int), 2);
                $diffs[$code] = $diff;
                if ($int != 0.0) {
                    $deviations[$code] = round(($diff / abs($int)) * 100, 2);
                }
            }
        }

        return [
            'methods'         => $methods,
            'diffs'           => $diffs,
            'deviations'      => $deviations,
            'methods_json'    => !empty($methods) ? json_encode($methods) : null,
            'diffs_json'      => !empty($diffs) ? json_encode($diffs) : null,
            'deviations_json' => !empty($deviations) ? json_encode($deviations) : null,
        ];
    }

    /**
     * Persist dynamic QC parameter values to EAV storage and dual-write the 10 legacy detail columns.
     */
    public function saveHeaderParameters(
        int $headerId,
        Request $r,
        string $qcType,
        Carbon $now,
        bool $syncLegacyDetails = true
    ): void {
        $hasEavTable = $this->tableExists('cns_quality_control_parameter_values');
        $hasLegacyTable = $syncLegacyDetails && $this->tableExists('cns_quality_control_details');

        if (!$hasEavTable && !$hasLegacyTable) {
            return;
        }

        $qcTypeUpper = strtoupper(trim($qcType));
        $targetCodes = $this->resolveTargetParameterCodes($r);
        $legacyCodes = $this->legacyColumnCodes();

        if ($qcTypeUpper === 'SURVEYOR') {
            $this->saveSurveyorParameters(
                $headerId,
                $r,
                $now,
                $targetCodes,
                $legacyCodes,
                $hasEavTable,
                $hasLegacyTable
            );
            return;
        }

        $this->saveStandardLevelParameters(
            $headerId,
            $r,
            $now,
            $targetCodes,
            $legacyCodes,
            $hasEavTable,
            $hasLegacyTable
        );
    }

    /**
     * Batch-load EAV QC values, methods, diffs, and deviations for a list of header IDs,
     * falling back to cns_quality_control_details + $legacyHeadersMap when EAV rows are absent.
     */
    public function loadValuesByHeaderIds(array $headerIds, array $legacyHeadersMap = []): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $headerIds), function ($id) {
            return $id > 0;
        })));

        if (empty($cleanIds)) {
            return [];
        }

        $result = [];
        foreach ($cleanIds as $id) {
            $result[$id] = [
                'levels' => [
                    'TOP'      => [],
                    'MIDDLE'   => [],
                    'BOTTOM'   => [],
                    'AVERAGE'  => [],
                    'INTERNAL' => [],
                ],
                'methods'    => [],
                'diffs'      => [],
                'deviations' => [],
            ];
        }

        $hasEavTable = $this->tableExists('cns_quality_control_parameter_values');
        $hasLegacyTable = $this->tableExists('cns_quality_control_details');
        $headersWithEav = [];

        if ($hasEavTable) {
            $eavRows = DB::table('cns_quality_control_parameter_values')
                ->whereIn('Quality_Control_ID', $cleanIds)
                ->get();

            foreach ($eavRows as $row) {
                $hid = (int) $row->Quality_Control_ID;
                $headersWithEav[$hid] = true;

                $level = strtoupper(trim((string) $row->Sample_Level));
                $code = (string) $row->Parameter_Code;
                if ($level === '' || $code === '') {
                    continue;
                }

                if (!isset($result[$hid]['levels'][$level])) {
                    $result[$hid]['levels'][$level] = [];
                }

                if ($row->Value !== null && $row->Value !== '') {
                    $result[$hid]['levels'][$level][$code] = round((float) $row->Value, 2);
                }

                if ($level === 'AVERAGE') {
                    if ($row->Method !== null && trim((string) $row->Method) !== '') {
                        $result[$hid]['methods'][$code] = (string) $row->Method;
                    }
                    if ($row->Diff !== null && $row->Diff !== '') {
                        $result[$hid]['diffs'][$code] = round((float) $row->Diff, 2);
                    }
                    if ($row->Deviation !== null && $row->Deviation !== '') {
                        $result[$hid]['deviations'][$code] = round((float) $row->Deviation, 2);
                    }
                }
            }
        }

        $missingHeaderIds = array_values(array_diff($cleanIds, array_keys($headersWithEav)));
        if (empty($missingHeaderIds)) {
            return $result;
        }

        if ($hasLegacyTable) {
            $legacyDetails = DB::table('cns_quality_control_details')
                ->whereIn('Quality_Control_ID', $missingHeaderIds)
                ->get();

            $legacyCodes = $this->legacyColumnCodes();
            foreach ($legacyDetails as $detail) {
                $hid = (int) $detail->Quality_Control_ID;
                $level = strtoupper(trim((string) $detail->Sample_Level));
                if ($level === '') {
                    continue;
                }

                if (!isset($result[$hid]['levels'][$level])) {
                    $result[$hid]['levels'][$level] = [];
                }

                foreach ($legacyCodes as $code) {
                    if (isset($detail->{$code}) && $detail->{$code} !== null && $detail->{$code} !== '') {
                        $result[$hid]['levels'][$level][$code] = round((float) $detail->{$code}, 2);
                    }
                }
            }
        }

        foreach ($missingHeaderIds as $hid) {
            if (!isset($legacyHeadersMap[$hid])) {
                continue;
            }
            $legacyHeader = $legacyHeadersMap[$hid];
            $result[$hid]['methods'] = $this->decodeStringMap($this->readHeaderField($legacyHeader, 'QC_Methods'));
            $result[$hid]['diffs'] = $this->decodeFloatMap($this->readHeaderField($legacyHeader, 'QC_Diffs'));
            $result[$hid]['deviations'] = $this->decodeFloatMap($this->readHeaderField($legacyHeader, 'QC_Deviations'));
        }

        return $result;
    }

    /**
     * Aggregate monthly MIN/MAX statistics from cns_quality_control_parameter_values via SQL GROUP BY.
     */
    public function getMonthlyMinMaxStats(
        Carbon $startDate,
        Carbon $endDate,
        ?string $category = null,
        ?string $type = null
    ): array {
        $hasTables = $this->tableExists('cns_quality_controls')
            && $this->tableExists('cns_quality_control_parameter_values');

        if (!$hasTables) {
            return [
                'total_tests' => 0,
                'parameters'  => $this->formatStatsOutput($this->getParametersForStats([]), []),
            ];
        }

        $categoryNorm = $category !== null ? strtoupper(trim($category)) : '';
        $typeNorm = $type !== null ? strtoupper(trim($type)) : '';

        $baseQuery = DB::table('cns_quality_controls as qc')
            ->join('cns_quality_control_parameter_values as pv', 'pv.Quality_Control_ID', '=', 'qc.id')
            ->where('qc.Is_Deleted', 0)
            ->where('pv.Sample_Level', 'AVERAGE')
            ->whereBetween('qc.Inspection_Date', [$startDate->toDateString(), $endDate->toDateString()]);

        if ($categoryNorm !== '' && $categoryNorm !== 'ALL') {
            $baseQuery->where('qc.QC_Category', $categoryNorm);
        }

        if ($typeNorm !== '' && $typeNorm !== 'ALL') {
            $baseQuery->where('qc.QC_Type', $typeNorm);
        }

        $aggRows = (clone $baseQuery)
            ->whereNotNull('pv.Value')
            ->groupBy('pv.Parameter_Code')
            ->selectRaw('pv.Parameter_Code as parameter_code, MIN(pv.Value) as min_val, MAX(pv.Value) as max_val')
            ->get();

        $totalRow = (clone $baseQuery)
            ->selectRaw('COUNT(DISTINCT qc.id) as total_tests')
            ->first();

        $totalTests = $totalRow ? (int) ($totalRow->total_tests ?? 0) : 0;

        $statsByCode = [];
        $statCodes = [];
        foreach ($aggRows as $row) {
            $code = (string) ($row->parameter_code ?? $row->Parameter_Code ?? '');
            if ($code === '') {
                continue;
            }
            $min = $row->min_val !== null ? round((float) $row->min_val, 2) : null;
            $max = $row->max_val !== null ? round((float) $row->max_val, 2) : null;
            $statsByCode[$code] = ['min' => $min, 'max' => $max];
            if ($min !== null || $max !== null) {
                $statCodes[] = $code;
            }
        }

        $params = $this->getParametersForStats($statCodes);

        return [
            'total_tests' => $totalTests,
            'parameters'  => $this->formatStatsOutput($params, $statsByCode),
        ];
    }

    /**
     * Map recorded EAV (or legacy fallback) TOP/MIDDLE/BOTTOM QC values into DOCX template placeholders.
     */
    public function mapForDocx(int $headerId): array
    {
        $loaded = $headerId > 0 ? ($this->loadValuesByHeaderIds([$headerId])[$headerId] ?? null) : null;
        $levels = $loaded['levels'] ?? [];

        $top = $levels['TOP'] ?? [];
        $middle = $levels['MIDDLE'] ?? [];
        $bottom = $levels['BOTTOM'] ?? [];

        $val = function (array $levelData, string $code) {
            return (array_key_exists($code, $levelData) && $levelData[$code] !== null && $levelData[$code] !== '')
                ? $levelData[$code]
                : '-';
        };

        return [
            'ffa_top_palmitic'    => $val($top, 'FFA_As_Palmitic'),
            'ffa_top_oleic'       => $val($top, 'FFA_As_Oleic'),
            'ffa_top_moisture'    => $val($top, 'Moisture'),
            'ffa_top_impurities'  => $val($top, 'Impurities'),
            'ffa_top_impurities ' => $val($top, 'Impurities'),
            'miu_top'             => '-',

            'ffa_mid_palmitic'    => $val($middle, 'FFA_As_Palmitic'),
            'ffa_mid_oleic'       => $val($middle, 'FFA_As_Oleic'),
            'ffa_mid_moisture'    => $val($middle, 'Moisture'),
            'ffa_mid_impurities'  => $val($middle, 'Impurities'),
            'miu_mid'             => '-',

            'ffa_bot_palmitic'    => $val($bottom, 'FFA_As_Palmitic'),
            'ffa_bot_oleic'       => $val($bottom, 'FFA_As_Oleic'),
            'ffa_bot_moisture'    => $val($bottom, 'Moisture'),
            'ffa_bot _impurities' => $val($bottom, 'Impurities'),
            'miu_bot'             => '-',

            'iv_top'              => $val($top, 'IV'),
            'sulphur_top'         => $val($top, 'Sulphur'),
            'phosphorus_top'      => $val($top, 'Phosphorus'),
            'chlorides_top'       => $val($top, 'Total_Chlorides'),
            'metals_top'          => $val($top, 'Total_Metals'),

            'iv_mid'              => $val($middle, 'IV'),
            'sulphur_mid'         => $val($middle, 'Sulphur'),
            'phosphorus_mid'      => $val($middle, 'Phosphorus'),
            'chlorides_mid'       => $val($middle, 'Total_Chlorides'),
            'metals_mid'          => $val($middle, 'Total_Metals'),

            'iv_bot'              => $val($bottom, 'IV'),
            'sulphur_bot'         => $val($bottom, 'Sulphur'),
            'phosphorus_bot'      => $val($bottom, 'Phosphorus'),
            'chlorides_bot'       => $val($bottom, 'Total_Chlorides'),
            'metals_bot'          => $val($bottom, 'Total_Metals'),
        ];
    }

    private function queryMasterParameters(bool $activeOnly): Collection
    {
        try {
            if (!Schema::hasTable('cns_qc_parameters')) {
                return $this->fallbackParameterCollection();
            }

            $query = DB::table('cns_qc_parameters');
            if ($activeOnly) {
                $query->where('is_active', 1);
            }

            return $query
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'asc')
                ->get()
                ->map(function ($row) {
                    return $this->normalizeParameterObject($row);
                })
                ->values();
        } catch (\Throwable $e) {
            return $this->fallbackParameterCollection();
        }
    }

    private function filterParametersWithRecorded(array $recordedCodes): Collection
    {
        $recordedSet = [];
        foreach ($recordedCodes as $code) {
            $trimmed = trim((string) $code);
            if ($trimmed !== '') {
                $recordedSet[$trimmed] = true;
            }
        }

        $all = $this->getAllParameters();
        $seenCodes = [];

        $filtered = $all->filter(function ($param) use ($recordedSet, &$seenCodes) {
            $code = (string) $param->code;
            $seenCodes[$code] = true;

            return (bool) ($param->is_active ?? false) || isset($recordedSet[$code]);
        })->values();

        foreach (array_keys($recordedSet) as $recordedCode) {
            if (!isset($seenCodes[$recordedCode])) {
                $filtered->push($this->normalizeParameterObject((object) [
                    'code'                  => $recordedCode,
                    'name'                  => $recordedCode,
                    'unit'                  => '',
                    'default_method'        => null,
                    'is_mandatory_basic'    => false,
                    'is_mandatory_outbound' => false,
                    'sort_order'            => 9999,
                    'is_active'             => false,
                ]));
            }
        }

        return $filtered->values();
    }

    private function fallbackParameterCollection(): Collection
    {
        return collect($this->defaultDefinitions())->map(function (array $def, int $idx) {
            return $this->normalizeParameterObject((object) array_merge(['id' => $idx + 1], $def));
        })->values();
    }

    private function normalizeParameterObject($row): object
    {
        $code = (string) $row->code;
        $name = (string) $row->name;

        return (object) [
            'id'                    => isset($row->id) ? (int) $row->id : null,
            'code'                  => $code,
            'name'                  => $name,
            'grid_label'            => $this->getGridShortName($code, $name),
            'unit'                  => (string) ($row->unit ?? '%'),
            'default_method'        => (isset($row->default_method) && trim((string) $row->default_method) !== '') ? (string) $row->default_method : null,
            'tolerance_min'         => (isset($row->tolerance_min) && $row->tolerance_min !== '') ? (float) $row->tolerance_min : null,
            'tolerance_max'         => (isset($row->tolerance_max) && $row->tolerance_max !== '') ? (float) $row->tolerance_max : null,
            'is_mandatory_basic'    => (bool) ($row->is_mandatory_basic ?? false),
            'is_mandatory_outbound' => (bool) ($row->is_mandatory_outbound ?? false),
            'sort_order'            => (int) ($row->sort_order ?? 0),
            'is_active'             => isset($row->is_active) ? (bool) $row->is_active : true,
        ];
    }

    private function readLevelNumericValue(Request $r, string $prefix, string $code): ?float
    {
        $key = "{$prefix}_{$code}";
        if ($r->has($key)) {
            $parsed = $this->parseNumericInput($r->input($key));
            if ($parsed !== null) {
                return $parsed;
            }
        }

        if ($code === 'Moisture' && $r->has("{$prefix}_MC")) {
            return $this->parseNumericInput($r->input("{$prefix}_MC"));
        }

        if ($code === 'Impurities' && $r->has("{$prefix}_IMP")) {
            return $this->parseNumericInput($r->input("{$prefix}_IMP"));
        }

        return null;
    }

    private function resolveDisplayNameForSuffix(string $suffix, array $labelByCode): string
    {
        if ($suffix === 'MC') {
            return $labelByCode['Moisture'] ?? 'Moisture';
        }
        if ($suffix === 'IMP') {
            return $labelByCode['Impurities'] ?? 'Impurities';
        }

        return $labelByCode[$suffix] ?? $suffix;
    }

    private function resolveTargetParameterCodes(Request $r): array
    {
        $codes = $this->getAllParameters()->pluck('code')->map(function ($code) {
            return (string) $code;
        })->all();

        $codeSet = array_fill_keys($codes, true);

        foreach (array_keys($r->all()) as $inputKey) {
            if (!is_string($inputKey)) {
                continue;
            }
            if (!preg_match('/^(?:top|middle|bottom|avg|internal|method)_([A-Za-z0-9_]+)$/', $inputKey, $matches)) {
                continue;
            }

            $candidate = $matches[1];
            if ($candidate === 'MC') {
                $candidate = 'Moisture';
            } elseif ($candidate === 'IMP') {
                $candidate = 'Impurities';
            }

            if ($candidate !== '' && strlen($candidate) <= 60 && !isset($codeSet[$candidate])) {
                $codeSet[$candidate] = true;
                $codes[] = $candidate;
            }
        }

        return $codes;
    }

    private function saveSurveyorParameters(
        int $headerId,
        Request $r,
        Carbon $now,
        array $targetCodes,
        array $legacyCodes,
        bool $hasEavTable,
        bool $hasLegacyTable
    ): void {
        if ($hasEavTable) {
            DB::table('cns_quality_control_parameter_values')
                ->where('Quality_Control_ID', $headerId)
                ->whereIn('Sample_Level', ['TOP', 'MIDDLE', 'BOTTOM'])
                ->delete();
        }

        if ($hasLegacyTable) {
            DB::table('cns_quality_control_details')
                ->where('Quality_Control_ID', $headerId)
                ->whereIn('Sample_Level', ['TOP', 'MIDDLE', 'BOTTOM'])
                ->delete();
        }

        $comparison = $this->extractMethodsAndComparisons($r, 'SURVEYOR', collect($targetCodes));
        $avgLegacyPayload = ['updated_at' => $now];
        $intLegacyPayload = ['updated_at' => $now];

        foreach ($targetCodes as $code) {
            $avgVal = $this->readLevelNumericValue($r, 'avg', $code);
            $intVal = $this->readLevelNumericValue($r, 'internal', $code);
            $method = isset($comparison['methods'][$code]) ? $this->truncateMethod($comparison['methods'][$code]) : null;
            $diff = $comparison['diffs'][$code] ?? null;
            $dev = $comparison['deviations'][$code] ?? null;

            if (in_array($code, $legacyCodes, true)) {
                $avgLegacyPayload[$code] = $avgVal;
                $intLegacyPayload[$code] = $intVal;
            }

            if ($hasEavTable) {
                if ($avgVal !== null || $method !== null || $diff !== null || $dev !== null) {
                    $this->upsertEavRow($headerId, $code, 'AVERAGE', $avgVal, $method, $diff, $dev, $now);
                } else {
                    $this->deleteEavRow($headerId, $code, 'AVERAGE');
                }

                if ($intVal !== null) {
                    $this->upsertEavRow($headerId, $code, 'INTERNAL', $intVal, null, null, null, $now);
                } else {
                    $this->deleteEavRow($headerId, $code, 'INTERNAL');
                }
            }
        }

        if ($hasLegacyTable) {
            DB::table('cns_quality_control_details')->updateOrInsert(
                ['Quality_Control_ID' => $headerId, 'Sample_Level' => 'AVERAGE'],
                array_merge($avgLegacyPayload, ['created_at' => $now])
            );
            DB::table('cns_quality_control_details')->updateOrInsert(
                ['Quality_Control_ID' => $headerId, 'Sample_Level' => 'INTERNAL'],
                array_merge($intLegacyPayload, ['created_at' => $now])
            );
        }
    }

    private function saveStandardLevelParameters(
        int $headerId,
        Request $r,
        Carbon $now,
        array $targetCodes,
        array $legacyCodes,
        bool $hasEavTable,
        bool $hasLegacyTable
    ): void {
        if ($hasEavTable) {
            DB::table('cns_quality_control_parameter_values')
                ->where('Quality_Control_ID', $headerId)
                ->where('Sample_Level', 'INTERNAL')
                ->delete();
        }

        if ($hasLegacyTable) {
            DB::table('cns_quality_control_details')
                ->where('Quality_Control_ID', $headerId)
                ->where('Sample_Level', 'INTERNAL')
                ->delete();
        }

        $levelsMap = ['top' => 'TOP', 'middle' => 'MIDDLE', 'bottom' => 'BOTTOM'];
        $paramVals = [];

        foreach ($levelsMap as $prefix => $level) {
            $legacyPayload = ['updated_at' => $now];

            foreach ($targetCodes as $code) {
                $val = $this->readLevelNumericValue($r, $prefix, $code);
                if ($val !== null) {
                    $paramVals[$code][] = $val;
                }

                if (in_array($code, $legacyCodes, true)) {
                    $legacyPayload[$code] = $val;
                }

                if ($hasEavTable) {
                    if ($val !== null) {
                        $this->upsertEavRow($headerId, $code, $level, $val, null, null, null, $now);
                    } else {
                        $this->deleteEavRow($headerId, $code, $level);
                    }
                }
            }

            if ($hasLegacyTable) {
                DB::table('cns_quality_control_details')->updateOrInsert(
                    ['Quality_Control_ID' => $headerId, 'Sample_Level' => $level],
                    array_merge($legacyPayload, ['created_at' => $now])
                );
            }
        }

        $avgLegacyPayload = ['updated_at' => $now];
        foreach ($targetCodes as $code) {
            $vals = $paramVals[$code] ?? [];
            $avgVal = count($vals) > 0 ? round(array_sum($vals) / count($vals), 2) : null;

            if (in_array($code, $legacyCodes, true)) {
                $avgLegacyPayload[$code] = $avgVal;
            }

            if ($hasEavTable) {
                if ($avgVal !== null) {
                    $this->upsertEavRow($headerId, $code, 'AVERAGE', $avgVal, null, null, null, $now);
                } else {
                    $this->deleteEavRow($headerId, $code, 'AVERAGE');
                }
            }
        }

        if ($hasLegacyTable) {
            DB::table('cns_quality_control_details')->updateOrInsert(
                ['Quality_Control_ID' => $headerId, 'Sample_Level' => 'AVERAGE'],
                array_merge($avgLegacyPayload, ['created_at' => $now])
            );
        }
    }

    private function upsertEavRow(
        int $headerId,
        string $code,
        string $level,
        ?float $value,
        ?string $method,
        ?float $diff,
        ?float $deviation,
        Carbon $now
    ): void {
        DB::table('cns_quality_control_parameter_values')->updateOrInsert(
            [
                'Quality_Control_ID' => $headerId,
                'Parameter_Code'     => $code,
                'Sample_Level'       => $level,
            ],
            [
                'Value'      => $value,
                'Method'     => $method,
                'Diff'       => $diff,
                'Deviation'  => $deviation,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }

    private function deleteEavRow(int $headerId, string $code, string $level): void
    {
        DB::table('cns_quality_control_parameter_values')
            ->where('Quality_Control_ID', $headerId)
            ->where('Parameter_Code', $code)
            ->where('Sample_Level', $level)
            ->delete();
    }

    private function truncateMethod(string $method): string
    {
        return function_exists('mb_substr') ? mb_substr($method, 0, 120) : substr($method, 0, 120);
    }

    private function formatStatsOutput(Collection $params, array $statsByCode): array
    {
        $output = [];
        foreach ($params as $param) {
            $code = (string) $param->code;
            $stat = $statsByCode[$code] ?? ['min' => null, 'max' => null];
            $output[] = [
                'key'        => $code,
                'code'       => $code,
                'name'       => (string) $param->name,
                'grid_label' => $this->getGridShortName($code, (string) $param->name),
                'unit'       => (string) ($param->unit ?? '%'),
                'is_active'  => (bool) ($param->is_active ?? true),
                'min'        => $stat['min'],
                'max'        => $stat['max'],
            ];
        }

        return $output;
    }

    private function tableExists(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function readHeaderField($header, string $field)
    {
        if (is_object($header)) {
            return $header->{$field} ?? null;
        }
        if (is_array($header)) {
            return $header[$field] ?? null;
        }

        return null;
    }

    private function decodeStringMap($raw): array
    {
        $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        $out = [];
        foreach ($decoded as $k => $v) {
            $trimmed = trim((string) $v);
            if ($trimmed !== '') {
                $out[(string) $k] = $trimmed;
            }
        }

        return $out;
    }

    private function decodeFloatMap($raw): array
    {
        $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        $out = [];
        foreach ($decoded as $k => $v) {
            if ($v !== null && $v !== '' && is_numeric($v)) {
                $out[(string) $k] = round((float) $v, 2);
            }
        }

        return $out;
    }
}
