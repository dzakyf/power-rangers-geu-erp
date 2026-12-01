<?php

namespace App\Http\Controllers\CNS;

use App\CnsQcParameter;
use App\Http\Controllers\Controller;
use App\Support\DhtmlxGridPagination;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MasterQcParameterController extends Controller
{
    public function index()
    {
        return view('cns.master.qc-parameter');
    }

    public function xmlData(Request $request)
    {
        $search = trim((string) $request->query('search'));
        $isActive = $request->query('is_active');

        $query = CnsQcParameter::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($isActive !== null && $isActive !== '' && in_array((string) $isActive, ['0', '1'], true)) {
            $query->where('is_active', (int) $isActive);
        }

        if (!$request->filled('sort_col')) {
            $query->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
        }

        $paginated = DhtmlxGridPagination::paginateQuery($query, $request, [
            'default_page_size' => 25,
            'col_map' => [
                1  => 'code',
                2  => 'name',
                3  => 'unit',
                4  => 'default_method',
                5  => 'tolerance_min',
                6  => 'tolerance_max',
                7  => 'is_mandatory_basic',
                8  => 'is_mandatory_outbound',
                9  => 'sort_order',
                10 => 'is_active',
                11 => 'updated_at',
            ],
            'filter_map' => [
                1  => 'code',
                2  => 'name',
                3  => 'unit',
                4  => 'default_method',
                5  => 'tolerance_min',
                6  => 'tolerance_max',
                7  => function ($q, string $term) {
                    $this->applyBooleanFilter($q, 'is_mandatory_basic', $term, ['ya', '1', 'true'], ['tidak', '0', 'false']);
                },
                8  => function ($q, string $term) {
                    $this->applyBooleanFilter($q, 'is_mandatory_outbound', $term, ['ya', '1', 'true'], ['tidak', '0', 'false']);
                },
                9  => 'sort_order',
                10 => function ($q, string $term) {
                    $this->applyBooleanFilter($q, 'is_active', $term, ['active', 'aktif', '1'], ['inactive', 'nonaktif', '0']);
                },
                11 => 'updated_at',
            ],
        ]);

        $bodyXml = '';
        $no = $paginated['posStart'] + 1;

        foreach ($paginated['rows'] as $item) {
            $defaultMethod = ($item->default_method !== null && $item->default_method !== '')
                ? $item->default_method
                : '-';
            $tolMin = $item->tolerance_min !== null ? number_format((float) $item->tolerance_min, 2, '.', '') : '-';
            $tolMax = $item->tolerance_max !== null ? number_format((float) $item->tolerance_max, 2, '.', '') : '-';
            $updatedAt = $item->updated_at
                ? ($item->updated_at instanceof \DateTimeInterface
                    ? $item->updated_at->format('d/m/Y H:i')
                    : Carbon::parse($item->updated_at)->format('d/m/Y H:i'))
                : '-';

            $bodyXml .= '<row id="' . (int) $item->id . '">';
            $bodyXml .= '<cell>' . $no . '</cell>';
            $bodyXml .= '<cell>' . $this->escapeXml($item->code) . '</cell>';
            $bodyXml .= '<cell>' . $this->escapeXml($item->name) . '</cell>';
            $bodyXml .= '<cell>' . $this->escapeXml($item->unit) . '</cell>';
            $bodyXml .= '<cell>' . $this->escapeXml($defaultMethod) . '</cell>';
            $bodyXml .= '<cell>' . $this->escapeXml($tolMin) . '</cell>';
            $bodyXml .= '<cell>' . $this->escapeXml($tolMax) . '</cell>';
            $bodyXml .= '<cell>' . ($item->is_mandatory_basic ? 'Ya' : 'Tidak') . '</cell>';
            $bodyXml .= '<cell>' . ($item->is_mandatory_outbound ? 'Ya' : 'Tidak') . '</cell>';
            $bodyXml .= '<cell>' . (int) $item->sort_order . '</cell>';
            $bodyXml .= '<cell>' . ($item->is_active ? 'ACTIVE' : 'INACTIVE') . '</cell>';
            $bodyXml .= '<cell>' . $this->escapeXml($updatedAt) . '</cell>';
            $bodyXml .= '</row>';
            $no++;
        }

        return DhtmlxGridPagination::response($paginated['total'], $paginated['posStart'], $bodyXml);
    }

    public function store(Request $request)
    {
        $input = $this->normalizePayload($request, true);

        $validator = Validator::make($input, [
            'code'                  => [
                'required',
                'string',
                'max:60',
                'regex:/^[A-Za-z][A-Za-z0-9_]*$/',
                'unique:cns_qc_parameters,code',
            ],
            'name'                  => 'required|string|max:120',
            'unit'                  => 'required|string|max:30',
            'default_method'        => 'nullable|string|max:120',
            'tolerance_min'         => 'nullable|numeric',
            'tolerance_max'         => 'nullable|numeric',
            'sort_order'            => 'nullable|integer|min:0',
            'is_mandatory_basic'    => 'nullable|boolean',
            'is_mandatory_outbound' => 'nullable|boolean',
            'is_active'             => 'nullable|boolean',
        ]);

        $this->validateToleranceRange($validator, $input);

        if ($validator->fails()) {
            return $this->validationFailureResponse($request, $validator);
        }

        $validated = $validator->validated();
        $sortOrder = array_key_exists('sort_order', $validated) && $validated['sort_order'] !== null
            ? (int) $validated['sort_order']
            : ((int) CnsQcParameter::max('sort_order') + 1);

        $isActive = array_key_exists('is_active', $validated) && $validated['is_active'] !== null
            ? (bool) $validated['is_active']
            : true;

        $param = CnsQcParameter::create([
            'code'                  => $validated['code'],
            'name'                  => $validated['name'],
            'unit'                  => $validated['unit'],
            'default_method'        => $validated['default_method'] ?? null,
            'tolerance_min'         => $validated['tolerance_min'] ?? null,
            'tolerance_max'         => $validated['tolerance_max'] ?? null,
            'is_mandatory_basic'    => !empty($validated['is_mandatory_basic']),
            'is_mandatory_outbound' => !empty($validated['is_mandatory_outbound']),
            'sort_order'            => $sortOrder,
            'is_active'             => $isActive,
        ]);

        return $this->successResponse($request, 'Master parameter QC berhasil ditambahkan.', $param);
    }

    public function update(Request $request, $id)
    {
        $param = CnsQcParameter::findOrFail($id);
        $input = $this->normalizePayload($request, false);

        $validator = Validator::make($input, [
            'name'                  => 'required|string|max:120',
            'unit'                  => 'required|string|max:30',
            'default_method'        => 'nullable|string|max:120',
            'tolerance_min'         => 'nullable|numeric',
            'tolerance_max'         => 'nullable|numeric',
            'sort_order'            => 'nullable|integer|min:0',
            'is_mandatory_basic'    => 'nullable|boolean',
            'is_mandatory_outbound' => 'nullable|boolean',
            'is_active'             => 'nullable|boolean',
        ]);

        $this->validateToleranceRange($validator, $input);

        if ($validator->fails()) {
            return $this->validationFailureResponse($request, $validator);
        }

        $validated = $validator->validated();

        $param->name = $validated['name'];
        $param->unit = $validated['unit'];
        $param->default_method = $validated['default_method'] ?? null;
        if (array_key_exists('tolerance_min', $input)) {
            $param->tolerance_min = $validated['tolerance_min'] ?? null;
        }
        if (array_key_exists('tolerance_max', $input)) {
            $param->tolerance_max = $validated['tolerance_max'] ?? null;
        }

        if (array_key_exists('sort_order', $validated) && $validated['sort_order'] !== null) {
            $param->sort_order = (int) $validated['sort_order'];
        }
        if ($request->has('is_mandatory_basic')) {
            $param->is_mandatory_basic = (bool) ($validated['is_mandatory_basic'] ?? false);
        }
        if ($request->has('is_mandatory_outbound')) {
            $param->is_mandatory_outbound = (bool) ($validated['is_mandatory_outbound'] ?? false);
        }
        if ($request->has('is_active') && $validated['is_active'] !== null) {
            $param->is_active = (bool) $validated['is_active'];
        }

        // `code` is intentionally immutable on update to preserve historical EAV Parameter_Code references.
        $param->save();

        return $this->successResponse($request, 'Master parameter QC berhasil diperbarui.', $param);
    }

    public function destroy($id)
    {
        return $this->setActiveState(
            $id,
            false,
            'Parameter QC berhasil dinonaktifkan (data historis QC tetap tersimpan).'
        );
    }

    public function activate($id)
    {
        return $this->setActiveState(
            $id,
            true,
            'Parameter QC berhasil diaktifkan kembali.'
        );
    }

    protected function setActiveState($id, bool $active, string $message)
    {
        $param = CnsQcParameter::findOrFail($id);
        $param->is_active = $active;
        $param->save();

        return $this->successResponse(request(), $message, $param);
    }

    protected function normalizePayload(Request $request, bool $includeCode): array
    {
        $input = $request->all();

        if ($includeCode && array_key_exists('code', $input)) {
            $input['code'] = trim((string) $input['code']);
        }
        if (array_key_exists('name', $input)) {
            $input['name'] = trim((string) $input['name']);
        }
        if (array_key_exists('unit', $input)) {
            $input['unit'] = trim((string) $input['unit']);
        }
        if (array_key_exists('default_method', $input)) {
            $method = trim((string) $input['default_method']);
            $input['default_method'] = $method === '' ? null : $method;
        }
        if (array_key_exists('sort_order', $input) && trim((string) $input['sort_order']) === '') {
            $input['sort_order'] = null;
        }
        foreach (['tolerance_min', 'tolerance_max'] as $tolField) {
            if (array_key_exists($tolField, $input) && trim((string) $input[$tolField]) === '') {
                $input[$tolField] = null;
            }
        }

        return $input;
    }

    protected function validateToleranceRange($validator, array $input): void
    {
        $validator->after(function ($v) use ($input) {
            $min = $input['tolerance_min'] ?? null;
            $max = $input['tolerance_max'] ?? null;
            if ($min !== null && $max !== null && is_numeric($min) && is_numeric($max) && (float) $min > (float) $max) {
                $v->errors()->add('tolerance_min', 'Batas toleransi minimum tidak boleh lebih besar dari batas maksimum.');
            }
        });
    }

    protected function applyBooleanFilter($query, string $column, string $term, array $truthyTokens, array $falsyTokens): void
    {
        $lower = strtolower(trim($term));
        if ($lower === '') {
            return;
        }

        foreach ($falsyTokens as $token) {
            if ($lower === $token || (strlen($lower) >= 2 && strpos($token, $lower) === 0)) {
                $query->where($column, 0);
                return;
            }
        }

        foreach ($truthyTokens as $token) {
            if ($lower === $token || strpos($token, $lower) === 0) {
                $query->where($column, 1);
                return;
            }
        }
    }

    protected function escapeXml($value): string
    {
        return htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    protected function validationFailureResponse(Request $request, $validator)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        throw new ValidationException($validator);
    }

    protected function successResponse(Request $request, string $message, CnsQcParameter $param)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data'    => $param,
            ], 200);
        }

        return back()->with('success', $message);
    }
}
