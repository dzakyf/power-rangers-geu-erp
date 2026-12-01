<?php

use App\Permission;
use App\Role;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateCnsQcParametersAndEavTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('cns_qc_parameters')) {
            Schema::create('cns_qc_parameters', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('code', 60)->unique();
                $table->string('name', 120);
                $table->string('unit', 30)->default('%');
                $table->string('default_method', 120)->nullable();
                $table->tinyInteger('is_mandatory_basic')->default(0);
                $table->tinyInteger('is_mandatory_outbound')->default(0);
                $table->integer('sort_order')->default(0);
                $table->tinyInteger('is_active')->default(1);
                $table->timestamps();

                $table->index(['is_active', 'sort_order'], 'idx_qc_params_active_sort');
            });
        }

        if (!Schema::hasTable('cns_quality_control_parameter_values')) {
            $hasHeaderTable = Schema::hasTable('cns_quality_controls');

            Schema::create('cns_quality_control_parameter_values', function (Blueprint $table) use ($hasHeaderTable) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('Quality_Control_ID');
                $table->string('Parameter_Code', 60);
                $table->string('Sample_Level', 20);
                $table->decimal('Value', 10, 2)->nullable();
                $table->string('Method', 120)->nullable();
                $table->decimal('Diff', 10, 2)->nullable();
                $table->decimal('Deviation', 10, 2)->nullable();
                $table->timestamps();

                $table->unique(['Quality_Control_ID', 'Parameter_Code', 'Sample_Level'], 'uniq_qc_param_val');
                $table->index(['Parameter_Code', 'Sample_Level'], 'idx_qc_pv_param_level');

                if ($hasHeaderTable) {
                    $table->foreign('Quality_Control_ID', 'fk_qc_pv_header')
                        ->references('id')
                        ->on('cns_quality_controls')
                        ->onDelete('cascade');
                }
            });
        }

        $now = Carbon::now();
        $this->seedParameters($now);
        $this->backfillEavValues($now);
        $this->registerMenuAndPermissions();
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('permissions')) {
            $perms = Permission::whereIn('name', [
                'cns.qc_parameter.view',
                'cns.qc_parameter.create',
                'cns.qc_parameter.edit',
                'cns.qc_parameter.delete',
            ])->get();

            foreach ($perms as $perm) {
                $perm->roles()->detach();
                $perm->delete();
            }
        }

        if (Schema::hasTable('users')) {
            $users = DB::table('users')
                ->where('Sub_Menu', 'like', '%SI00360%')
                ->get();

            foreach ($users as $user) {
                $subMenus = array_values(array_filter(explode(',', (string) $user->Sub_Menu), function ($id) {
                    return trim($id) !== '' && trim($id) !== 'SI00360';
                }));
                DB::table('users')->where('id', $user->id)->update([
                    'Sub_Menu' => implode(',', $subMenus),
                ]);
            }
        }

        if (Schema::hasTable('menu_lists')) {
            DB::table('menu_lists')->where('Menu_ID', 'SI00360')->delete();
        }

        Schema::dropIfExists('cns_quality_control_parameter_values');
        Schema::dropIfExists('cns_qc_parameters');
    }

    private function defaultParameters(): array
    {
        return [
            [
                'code'                  => 'FFA_As_Palmitic',
                'name'                  => 'FFA (As Palmitic)',
                'unit'                  => '%',
                'default_method'        => null,
                'is_mandatory_basic'    => 1,
                'is_mandatory_outbound' => 1,
                'sort_order'            => 1,
                'is_active'             => 1,
            ],
            [
                'code'                  => 'FFA_As_Oleic',
                'name'                  => 'FFA (As Oleic)',
                'unit'                  => '%',
                'default_method'        => null,
                'is_mandatory_basic'    => 1,
                'is_mandatory_outbound' => 1,
                'sort_order'            => 2,
                'is_active'             => 1,
            ],
            [
                'code'                  => 'Moisture',
                'name'                  => 'Moisture',
                'unit'                  => '%',
                'default_method'        => null,
                'is_mandatory_basic'    => 1,
                'is_mandatory_outbound' => 1,
                'sort_order'            => 3,
                'is_active'             => 1,
            ],
            [
                'code'                  => 'Impurities',
                'name'                  => 'Impurities',
                'unit'                  => '%',
                'default_method'        => null,
                'is_mandatory_basic'    => 1,
                'is_mandatory_outbound' => 1,
                'sort_order'            => 4,
                'is_active'             => 1,
            ],
            [
                'code'                  => 'Unsaponifiables',
                'name'                  => 'Unsaponifiables',
                'unit'                  => '%',
                'default_method'        => null,
                'is_mandatory_basic'    => 0,
                'is_mandatory_outbound' => 1,
                'sort_order'            => 5,
                'is_active'             => 1,
            ],
            [
                'code'                  => 'Sulphur',
                'name'                  => 'Total Sulfur',
                'unit'                  => 'ppm',
                'default_method'        => null,
                'is_mandatory_basic'    => 0,
                'is_mandatory_outbound' => 1,
                'sort_order'            => 6,
                'is_active'             => 1,
            ],
            [
                'code'                  => 'IV',
                'name'                  => 'Iodine Value (IV)',
                'unit'                  => 'g I2/100g',
                'default_method'        => null,
                'is_mandatory_basic'    => 0,
                'is_mandatory_outbound' => 1,
                'sort_order'            => 7,
                'is_active'             => 1,
            ],
            [
                'code'                  => 'Total_Chlorides',
                'name'                  => 'Chlorides',
                'unit'                  => 'ppm',
                'default_method'        => null,
                'is_mandatory_basic'    => 0,
                'is_mandatory_outbound' => 1,
                'sort_order'            => 8,
                'is_active'             => 1,
            ],
            [
                'code'                  => 'Phosphorus',
                'name'                  => 'Phosphorus',
                'unit'                  => 'ppm',
                'default_method'        => null,
                'is_mandatory_basic'    => 0,
                'is_mandatory_outbound' => 1,
                'sort_order'            => 9,
                'is_active'             => 1,
            ],
            [
                'code'                  => 'Total_Metals',
                'name'                  => 'Total Metals',
                'unit'                  => 'ppm',
                'default_method'        => null,
                'is_mandatory_basic'    => 0,
                'is_mandatory_outbound' => 1,
                'sort_order'            => 10,
                'is_active'             => 1,
            ],
        ];
    }

    private function seedParameters(Carbon $now): void
    {
        if (!Schema::hasTable('cns_qc_parameters')) {
            return;
        }

        foreach ($this->defaultParameters() as $param) {
            DB::table('cns_qc_parameters')->updateOrInsert(
                ['code' => $param['code']],
                [
                    'name'                  => $param['name'],
                    'unit'                  => $param['unit'],
                    'default_method'        => $param['default_method'],
                    'is_mandatory_basic'    => $param['is_mandatory_basic'],
                    'is_mandatory_outbound' => $param['is_mandatory_outbound'],
                    'sort_order'            => $param['sort_order'],
                    'is_active'             => $param['is_active'],
                    'created_at'            => $now,
                    'updated_at'            => $now,
                ]
            );
        }
    }

    private function backfillEavValues(Carbon $now): void
    {
        if (
            !Schema::hasTable('cns_quality_controls')
            || !Schema::hasTable('cns_quality_control_details')
            || !Schema::hasTable('cns_quality_control_parameter_values')
        ) {
            return;
        }

        $hasQcMethods = Schema::hasColumn('cns_quality_controls', 'QC_Methods');
        $hasQcDiffs = Schema::hasColumn('cns_quality_controls', 'QC_Diffs');
        $hasQcDeviations = Schema::hasColumn('cns_quality_controls', 'QC_Deviations');

        $paramCodes = array_column($this->defaultParameters(), 'code');
        $availableParamCols = [];
        foreach ($paramCodes as $code) {
            if (Schema::hasColumn('cns_quality_control_details', $code)) {
                $availableParamCols[$code] = true;
            }
        }

        DB::table('cns_quality_controls')->chunkById(200, function ($headers) use (
            $hasQcMethods,
            $hasQcDiffs,
            $hasQcDeviations,
            $paramCodes,
            $availableParamCols,
            $now
        ) {
            $headerIds = $headers->pluck('id')->all();
            if (empty($headerIds)) {
                return;
            }

            $detailsByHeader = DB::table('cns_quality_control_details')
                ->whereIn('Quality_Control_ID', $headerIds)
                ->get()
                ->groupBy('Quality_Control_ID');

            foreach ($headers as $header) {
                $methodsMap = $hasQcMethods ? $this->decodeJsonMap($header->QC_Methods ?? null) : [];
                $diffsMap = $hasQcDiffs ? $this->decodeJsonMap($header->QC_Diffs ?? null) : [];
                $deviationsMap = $hasQcDeviations ? $this->decodeJsonMap($header->QC_Deviations ?? null) : [];
                $isSurveyor = strtoupper(trim((string) ($header->QC_Type ?? ''))) === 'SURVEYOR';

                $details = $detailsByHeader->get($header->id, collect());
                $processedAverageCodes = [];

                foreach ($details as $detail) {
                    $level = strtoupper(trim((string) ($detail->Sample_Level ?? '')));
                    if ($level === '') {
                        continue;
                    }

                    $isAvg = ($level === 'AVERAGE');

                    foreach ($paramCodes as $code) {
                        $rawValue = isset($availableParamCols[$code]) ? ($detail->{$code} ?? null) : null;
                        $value = $this->normalizeDecimal($rawValue);

                        $method = $isAvg ? $this->extractMethodValue($methodsMap, $code) : null;
                        $diff = $isAvg ? $this->extractMetricValue($diffsMap, $code) : null;
                        $deviation = $isAvg ? $this->extractMetricValue($deviationsMap, $code) : null;

                        if ($isAvg) {
                            $processedAverageCodes[$code] = true;
                        }

                        if ($value === null && !($isAvg && ($method !== null || $diff !== null || $deviation !== null))) {
                            continue;
                        }

                        $this->upsertParameterValue(
                            (int) $header->id,
                            $code,
                            $level,
                            $value,
                            $method,
                            $diff,
                            $deviation,
                            $detail->created_at ?? $now,
                            $detail->updated_at ?? $now
                        );
                    }
                }

                if ($isSurveyor) {
                    foreach ($paramCodes as $code) {
                        if (isset($processedAverageCodes[$code])) {
                            continue;
                        }

                        $method = $this->extractMethodValue($methodsMap, $code);
                        $diff = $this->extractMetricValue($diffsMap, $code);
                        $deviation = $this->extractMetricValue($deviationsMap, $code);

                        if ($method === null && $diff === null && $deviation === null) {
                            continue;
                        }

                        $this->upsertParameterValue(
                            (int) $header->id,
                            $code,
                            'AVERAGE',
                            null,
                            $method,
                            $diff,
                            $deviation,
                            $header->created_at ?? $now,
                            $header->updated_at ?? $now
                        );
                    }
                }
            }
        }, 'id');
    }

    private function upsertParameterValue(
        int $headerId,
        string $code,
        string $level,
        ?float $value,
        ?string $method,
        ?float $diff,
        ?float $deviation,
        $createdAt,
        $updatedAt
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
                'created_at' => $createdAt,
                'updated_at' => $updatedAt,
            ]
        );
    }

    private function decodeJsonMap($raw): array
    {
        if (empty($raw)) {
            return [];
        }

        $decoded = json_decode((string) $raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function normalizeDecimal($raw): ?float
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        return is_numeric($raw) ? round((float) $raw, 2) : null;
    }

    private function extractMethodValue(array $map, string $code): ?string
    {
        if (!isset($map[$code])) {
            return null;
        }

        $val = trim((string) $map[$code]);
        if ($val === '') {
            return null;
        }

        return function_exists('mb_substr') ? mb_substr($val, 0, 120) : substr($val, 0, 120);
    }

    private function extractMetricValue(array $map, string $code): ?float
    {
        if (!array_key_exists($code, $map) || $map[$code] === null || $map[$code] === '') {
            return null;
        }

        return is_numeric($map[$code]) ? round((float) $map[$code], 2) : null;
    }

    private function registerMenuAndPermissions(): void
    {
        if (Schema::hasTable('menu_lists')) {
            $menuData = [
                'Name'        => 'Master Parameter QC',
                'Path_Loc'    => 'cns-master-qc-parameter',
                'Modules'     => 'CNS',
                'Position'    => 4,
                'Parent_Menu' => 'SS00088',
                'Urutan'      => 6,
            ];

            $exists = DB::table('menu_lists')->where('Menu_ID', 'SI00360')->exists();
            if (!$exists) {
                DB::table('menu_lists')->insert(array_merge(['Menu_ID' => 'SI00360'], $menuData));
            } else {
                DB::table('menu_lists')->where('Menu_ID', 'SI00360')->update($menuData);
            }

            if (Schema::hasTable('users')) {
                $users = DB::table('users')
                    ->where(function ($q) {
                        $q->where('Main_Menu', 'CNS')
                            ->orWhere('username', 'admin')
                            ->orWhere('Priv_ID', 'ADM')
                            ->orWhere('Sub_Menu', 'like', '%SM00064%')
                            ->orWhere('Sub_Menu', 'like', '%SS00088%')
                            ->orWhere('Sub_Menu', 'like', '%SI00342%');
                    })
                    ->get();

                foreach ($users as $user) {
                    $subMenus = array_values(array_filter(array_map('trim', explode(',', (string) $user->Sub_Menu))));
                    $changed = false;
                    foreach (['SM00064', 'SS00088', 'SI00360'] as $menuId) {
                        if (!in_array($menuId, $subMenus, true)) {
                            $subMenus[] = $menuId;
                            $changed = true;
                        }
                    }
                    if ($changed) {
                        DB::table('users')->where('id', $user->id)->update([
                            'Sub_Menu' => implode(',', $subMenus),
                        ]);
                    }
                }
            }
        }

        if (Schema::hasTable('permissions')) {
            $permConfigs = [
                'cns.qc_parameter.view' => [
                    'action' => 'view',
                    'source' => 'cns.master_kemasan.view',
                ],
                'cns.qc_parameter.create' => [
                    'action' => 'create',
                    'source' => 'cns.master_kemasan.create',
                ],
                'cns.qc_parameter.edit' => [
                    'action' => 'edit',
                    'source' => 'cns.master_kemasan.edit',
                ],
                'cns.qc_parameter.delete' => [
                    'action' => 'delete',
                    'source' => 'cns.master_kemasan.delete',
                ],
            ];

            $adminRoles = Schema::hasTable('roles')
                ? Role::whereIn('name', ['ADM', 'super-admin'])->get()
                : collect();

            foreach ($permConfigs as $name => $cfg) {
                $permission = Permission::updateOrCreate(
                    ['name' => $name, 'guard_name' => 'web'],
                    ['menu_id' => 'SI00360', 'action' => $cfg['action']]
                );

                foreach ($adminRoles as $role) {
                    $role->givePermissionTo($permission);
                }

                if (Schema::hasTable('roles') && Schema::hasTable('role_has_permissions')) {
                    $sourcePermId = Permission::where('name', $cfg['source'])->value('id');
                    if ($sourcePermId) {
                        $roleIds = DB::table('role_has_permissions')
                            ->where('permission_id', $sourcePermId)
                            ->pluck('role_id')
                            ->unique();

                        foreach (Role::whereIn('id', $roleIds)->get() as $role) {
                            $role->givePermissionTo($permission);
                        }
                    }
                }
            }
        }
    }
}
