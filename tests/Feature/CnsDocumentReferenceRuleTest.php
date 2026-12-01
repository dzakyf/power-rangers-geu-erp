<?php

namespace Tests\Feature;

use App\CnsMasterKemasan;
use App\SalesOrderCNS;
use App\SalesOrderCNSDtl;
use App\User;
use Illuminate\Database\MySqlConnection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class CnsDocumentReferenceRuleTest extends TestCase
{
    /** @var array<string, array<int, array<string, mixed>>> */
    private $tables = [];

    /** @var array<string, array<int, string>> */
    private $columns = [];

    /** @var string|null */
    private $originalDefaultConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedInMemorySchema();
        $this->registerInMemoryConnection();

        Gate::before(function () {
            return true;
        });

        $user = new User();
        $user->id = 1;
        $user->username = 'tester';
        $user->Name = 'Tester User';
        $user->email = 'tester@example.test';
        $user->Position = 'Staff';
        $user->Location = 'CNS';
        $user->Emp_ID = 'EMP001';
        $this->be($user);
    }

    protected function tearDown(): void
    {
        DB::purge('cns_in_memory');
        if ($this->originalDefaultConnection !== null) {
            Config::set('database.default', $this->originalDefaultConnection);
        }

        parent::tearDown();
    }

    private function seedInMemorySchema(): void
    {
        $this->columns = [
            'packing_lists' => ['id', 'Packing_List_No', 'BC_No', 'Final_SI_No', 'PL_Date', 'Status'],
            'commercial_invoices' => ['ID', 'Inv_No', 'SI_No', 'Status'],
            'certificate_of_origin' => ['ID', 'COO_No', 'WBT_No', 'Packing_List_No', 'Final_SI_No', 'SI_No', 'Status'],
            'certificate_of_origin_dtl' => ['ID', 'COO_No', 'Container_No', 'Seal_No'],
            'shipping_instructions' => ['id', 'SI_No', 'Final_SI_No', 'Order_No', 'Contract_ID', 'Status', 'approved_by'],
            'vessel_schedules' => ['id', 'Task_ID', 'Order_No', 'Contract_ID', 'Qty1', 'Qty2', 'Vessel', 'ETD', 'ETA', 'Stuffing', 'POL', 'POD'],
            'vessel_schedule_dtls' => ['ID', 'Task_ID', 'Order_No', 'Container', 'Seal', 'Status', 'SI_No'],
            'vessel_schedule_logs' => ['id', 'Last_ID', 'Task_ID', 'Order_No', 'Container', 'Action_By', 'Action_Date', 'Action_Status'],
            'purchase_request_cns' => ['id', 'PR_No', 'Category', 'Sub_Category', 'Supplies_Type', 'Priority_Status', 'Supplier'],
            'purchase_order_cns' => ['id', 'PR_No', 'PO_No', 'PO_Date', 'Status'],
            'purchase_summary_cns' => ['id', 'Task_ID', 'PR_No', 'Status'],
            'purchase_summary_cns_detail' => ['id', 'Task_ID'],
            'purchase_order_cns_dtl' => ['id', 'PR_No', 'PO_No'],
            'purchase_log' => ['id', 'Location', 'Task_ID', 'Transaction', 'Status'],
            'sales_order_cns' => [
                'id', 'so_no', 'so_date', 'buyer_pic', 'buyer_city', 'buyer_province', 'buyer_phone',
                'site', 'site_id', 'site_address', 'payment_term', 'subtotal', 'tax', 'shipping',
                'other', 'total', 'remarks', 'status', 'so_type', 'draining_id', 'draining_code',
                'sludge_movement_id', 'created_by', 'rejected_by', 'rejected_date', 'rejection_reason',
                'gudang_approved_by', 'gudang_approved_date', 'buyer_signed_by', 'buyer_signed_date',
                'buyer_signature_path',
            ],
            'sales_order_cns_dtl' => [
                'id', 'so_no', 'sort_order', 'description', 'qty', 'unit', 'unit_price', 'total',
                'product_code', 'created_by',
            ],
            'user_logs' => ['id', 'username', 'name', 'email', 'ip_address', 'method', 'url', 'user_agent'],
        ];

        $this->tables = [
            'packing_lists' => [
                [
                    'id' => 1,
                    'Packing_List_No' => 'PL-001',
                    'BC_No' => 'BC-001',
                    'Final_SI_No' => 'FSI-001',
                    'Status' => 'CREATED',
                ],
                [
                    'id' => 2,
                    'Packing_List_No' => 'PL-002',
                    'BC_No' => 'BC-002',
                    'Final_SI_No' => 'FSI-002',
                    'PL_Date' => '2026-11-25',
                    'Status' => 'REJECTED',
                ],
                [
                    'id' => 3,
                    'Packing_List_No' => 'PL-003',
                    'BC_No' => 'BC-003',
                    'Final_SI_No' => 'FSI-003',
                    'PL_Date' => '2026-11-25',
                    'Status' => 'FINAL',
                ],
                [
                    'id' => 4,
                    'Packing_List_No' => 'PL-004-CANCEL',
                    'BC_No' => 'BC-004',
                    'Final_SI_No' => 'FSI-004',
                    'PL_Date' => '2026-11-25',
                    'Status' => 'CANCEL',
                ],
            ],
            'commercial_invoices' => [
                [
                    'ID' => 1,
                    'Inv_No' => 'INV-001',
                    'SI_No' => 'FSI-001',
                    'Status' => 'CREATED',
                ],
                [
                    'ID' => 2,
                    'Inv_No' => 'INV-002',
                    'SI_No' => 'FSI-002',
                    'Status' => 'REJECTED',
                ],
            ],
            'certificate_of_origin' => [
                [
                    'ID' => 1,
                    'COO_No' => 'COO-001',
                    'WBT_No' => 'WBT-001',
                    'Packing_List_No' => 'PL-001',
                    'Final_SI_No' => 'FSI-001',
                    'SI_No' => 'SI-001',
                    'Status' => 'CREATED',
                ],
                [
                    'ID' => 2,
                    'COO_No' => 'COO-002',
                    'WBT_No' => 'WBT-002',
                    'Packing_List_No' => 'PL-002',
                    'Final_SI_No' => 'FSI-002',
                    'SI_No' => 'SI-002',
                    'Status' => 'CREATED',
                ],
            ],
            'certificate_of_origin_dtl' => [],
            'shipping_instructions' => [
                [
                    'id' => 1,
                    'SI_No' => 'SI-FINAL',
                    'Final_SI_No' => null,
                    'Order_No' => 'ORD-FINAL',
                    'Contract_ID' => 10,
                    'Status' => 'FINAL',
                    'approved_by' => null,
                ],
                [
                    'id' => 2,
                    'SI_No' => 'SI-REJ',
                    'Final_SI_No' => null,
                    'Order_No' => 'ORD-REJ',
                    'Contract_ID' => 10,
                    'Status' => 'REJECTED',
                    'approved_by' => null,
                ],
                [
                    'id' => 3,
                    'SI_No' => 'SI-EDIT',
                    'Final_SI_No' => null,
                    'Order_No' => 'ORD-EDIT',
                    'Contract_ID' => 10,
                    'Status' => 'REJECTED',
                    'approved_by' => null,
                ],
                [
                    'id' => 4,
                    'SI_No' => 'SI-002',
                    'Final_SI_No' => 'FSI-002',
                    'Order_No' => 'ORD-002',
                    'Contract_ID' => 10,
                    'Status' => 'APPROVED',
                    'approved_by' => 1,
                ],
                [
                    'id' => 5,
                    'SI_No' => 'SI-003',
                    'Final_SI_No' => 'FSI-003',
                    'Order_No' => 'ORD-003',
                    'Contract_ID' => 10,
                    'Status' => 'APPROVED',
                    'approved_by' => 1,
                ],
                [
                    'id' => 6,
                    'SI_No' => 'SI-004',
                    'Final_SI_No' => 'FSI-004',
                    'Order_No' => 'ORD-004',
                    'Contract_ID' => 10,
                    'Status' => 'APPROVED',
                    'approved_by' => 1,
                ],
            ],
            'vessel_schedules' => [
                [
                    'id' => 101,
                    'Task_ID' => 'VS-FINAL',
                    'Order_No' => 'ORD-FINAL',
                    'Contract_ID' => 10,
                    'Qty1' => '1',
                    'Qty2' => '20 FT',
                    'Vessel' => 'MV Test',
                    'ETD' => '2026-11-26',
                    'ETA' => '2026-11-30',
                    'Stuffing' => '2026-11-25',
                    'POL' => 'Surabaya',
                    'POD' => 'Singapore',
                ],
                [
                    'id' => 102,
                    'Task_ID' => 'VS-REJ',
                    'Order_No' => 'ORD-REJ',
                    'Contract_ID' => 10,
                    'Qty1' => '1',
                    'Qty2' => '20 FT',
                    'Vessel' => 'MV Test',
                    'ETD' => '2026-11-26',
                    'ETA' => '2026-11-30',
                    'Stuffing' => '2026-11-25',
                    'POL' => 'Surabaya',
                    'POD' => 'Singapore',
                ],
                [
                    'id' => 103,
                    'Task_ID' => 'VS-004',
                    'Order_No' => 'ORD-004',
                    'Contract_ID' => 10,
                    'Qty1' => '1',
                    'Qty2' => '20 FT',
                    'Vessel' => 'MV Test',
                    'ETD' => '2026-11-26',
                    'ETA' => '2026-11-30',
                    'Stuffing' => '2026-11-25',
                    'POL' => 'Surabaya',
                    'POD' => 'Singapore',
                ],
            ],
            'vessel_schedule_dtls' => [
                [
                    'ID' => 1,
                    'Task_ID' => 'VS-004',
                    'Order_No' => 'ORD-004',
                    'Container' => 'CONT-004',
                    'Seal' => 'SEAL-004',
                    'Status' => 'ACTIVE',
                    'SI_No' => 'SI-004',
                ],
            ],
            'vessel_schedule_logs' => [],
            'purchase_request_cns' => [
                [
                    'id' => 1,
                    'PR_No' => 'PR-001',
                    'Category' => 'Packaging',
                    'Sub_Category' => 'Drum',
                    'Supplies_Type' => 'NON-UCO',
                    'Priority_Status' => 'NORMAL',
                    'Supplier' => 'SUP-01',
                ],
                [
                    'id' => 2,
                    'PR_No' => 'PR-002',
                    'Category' => 'Packaging',
                    'Sub_Category' => 'Drum',
                    'Supplies_Type' => 'NON-UCO',
                    'Priority_Status' => 'NORMAL',
                    'Supplier' => 'SUP-01',
                ],
            ],
            'purchase_order_cns' => [
                [
                    'id' => 1,
                    'PR_No' => 'PR-001',
                    'PO_No' => 'PO-EXP/001/2026',
                    'PO_Date' => '2026-11-25',
                    'Status' => 'CLOSED',
                ],
            ],
            'purchase_summary_cns' => [],
            'purchase_summary_cns_detail' => [],
            'purchase_order_cns_dtl' => [],
            'purchase_log' => [],
            'sales_order_cns' => [
                [
                    'id' => 10,
                    'so_no' => '010/SO/XI/2026',
                    'so_date' => '2026-11-25',
                    'buyer_pic' => 'Budi',
                    'buyer_city' => 'Malang',
                    'buyer_province' => 'Jawa Timur',
                    'buyer_phone' => '08123456789',
                    'site' => 'Malang',
                    'site_id' => 1,
                    'site_address' => 'Jl. Raya 1',
                    'payment_term' => 'Transfer',
                    'subtotal' => 100000,
                    'tax' => 0,
                    'shipping' => 0,
                    'other' => 0,
                    'total' => 100000,
                    'remarks' => 'Old remarks',
                    'status' => 'REJECTED',
                    'so_type' => 'KEMASAN_AMPAS',
                    'draining_id' => null,
                    'draining_code' => null,
                    'sludge_movement_id' => null,
                    'created_by' => 'tester',
                    'rejected_by' => 'manager',
                    'rejected_date' => '2026-11-25 10:00:00',
                    'rejection_reason' => 'Qty perlu diperbaiki',
                    'gudang_approved_by' => 'gudang1',
                    'gudang_approved_date' => '2026-11-25 08:00:00',
                    'buyer_signed_by' => 'Pak Joko',
                    'buyer_signed_date' => '2026-11-25 09:00:00',
                    'buyer_signature_path' => 'uploads/so-signatures/so_10.png',
                ],
                [
                    'id' => 11,
                    'so_no' => '011/SO/XI/2026',
                    'so_date' => '2026-11-25',
                    'buyer_pic' => 'Andi',
                    'buyer_city' => 'Surabaya',
                    'buyer_province' => 'Jawa Timur',
                    'buyer_phone' => '081999999',
                    'site' => 'Surabaya',
                    'site_id' => 2,
                    'site_address' => 'Jl. Perak',
                    'payment_term' => 'Cash',
                    'subtotal' => 50000,
                    'tax' => 0,
                    'shipping' => 0,
                    'other' => 0,
                    'total' => 50000,
                    'remarks' => 'Approved order',
                    'status' => 'APPROVED',
                    'so_type' => 'KEMASAN_AMPAS',
                    'draining_id' => null,
                    'draining_code' => null,
                    'sludge_movement_id' => null,
                    'created_by' => 'tester',
                    'rejected_by' => null,
                    'rejected_date' => null,
                    'rejection_reason' => null,
                    'gudang_approved_by' => 'gudang1',
                    'gudang_approved_date' => '2026-11-25 08:00:00',
                    'buyer_signed_by' => 'Andi',
                    'buyer_signed_date' => '2026-11-25 09:00:00',
                    'buyer_signature_path' => 'uploads/so-signatures/so_11.png',
                ],
            ],
            'sales_order_cns_dtl' => [
                [
                    'id' => 1,
                    'so_no' => '010/SO/XI/2026',
                    'sort_order' => 1,
                    'description' => 'Drum 200L',
                    'qty' => 2,
                    'unit' => 'Pcs',
                    'unit_price' => 50000,
                    'total' => 100000,
                    'product_code' => '2',
                    'created_by' => 'tester',
                ],
            ],
            'user_logs' => [],
        ];
    }

    private function registerInMemoryConnection(): void
    {
        $this->originalDefaultConnection = Config::get('database.default');

        $tables = &$this->tables;
        $columns = &$this->columns;

        DB::extend('cns_in_memory', function ($config) use (&$tables, &$columns) {
            $pdoStub = new class {
                public $lastId = 0;

                public function lastInsertId($name = null)
                {
                    return (string) $this->lastId;
                }

                public function beginTransaction(): bool
                {
                    return true;
                }

                public function commit(): bool
                {
                    return true;
                }

                public function rollBack(): bool
                {
                    return true;
                }

                public function exec($statement): int
                {
                    return 0;
                }
            };

            return new class($pdoStub, $config['database'] ?? 'geu_erp_test', $config['prefix'] ?? '', $config, $tables, $columns) extends MySqlConnection {
                private $pdoStub;
                private $tables;
                private $columns;

                public function __construct($pdoStub, $database, $prefix, $config, &$tables, &$columns)
                {
                    parent::__construct(function () use ($pdoStub) {
                        return $pdoStub;
                    }, $database, $prefix, $config);
                    $this->pdoStub = $pdoStub;
                    $this->tables = &$tables;
                    $this->columns = &$columns;
                }

                public function getPdo()
                {
                    return $this->pdoStub;
                }

                public function getReadPdo()
                {
                    return $this->pdoStub;
                }

                public function select($query, $bindings = [], $useReadPdo = true)
                {
                    $sql = trim($query);

                    if (stripos($sql, 'from information_schema.columns') !== false) {
                        $tableName = $bindings[1] ?? '';
                        return array_map(function ($col) {
                            return (object) ['column_name' => $col];
                        }, $this->columns[$tableName] ?? []);
                    }

                    if (stripos($sql, 'from information_schema.tables') !== false) {
                        $tableName = $bindings[1] ?? '';
                        return isset($this->tables[$tableName]) ? [(object) ['table_name' => $tableName]] : [];
                    }

                    if (preg_match('/^select exists\((.+)\) as [`"]exists[`"]$/i', $sql, $m)) {
                        $rows = $this->runSimpleSelect($m[1], $bindings);
                        return [(object) ['exists' => count($rows) > 0 ? 1 : 0]];
                    }

                    if (preg_match('/^select count\(\*\) as aggregate from [`"]?([a-zA-Z0-9_]+)[`"]?(?:\s+where\s+(.+))?$/i', $sql, $m)) {
                        $table = $m[1];
                        $where = $m[2] ?? '';
                        $rows = $this->filterTableRows($table, $where, $bindings);
                        return [(object) ['aggregate' => count($rows)]];
                    }

                    return $this->runSimpleSelect($sql, $bindings);
                }

                public function insert($query, $bindings = [])
                {
                    if (!preg_match('/^insert into [`"]?([a-zA-Z0-9_]+)[`"]?\s*\(([^)]+)\)\s*values\s*\(([^)]+)\)$/i', trim($query), $m)) {
                        return false;
                    }

                    $table = $m[1];
                    $cols = array_map(function ($c) {
                        return trim($c, " \t\n\r\0\x0B`\"");
                    }, explode(',', $m[2]));

                    $row = [];
                    foreach ($cols as $idx => $col) {
                        $row[$col] = $bindings[$idx] ?? null;
                    }

                    $existing = $this->tables[$table] ?? [];
                    $pk = in_array('ID', $this->columns[$table] ?? [], true) ? 'ID' : 'id';
                    if (!isset($row[$pk])) {
                        $maxId = 0;
                        foreach ($existing as $r) {
                            $val = (int) ($r[$pk] ?? 0);
                            if ($val > $maxId) {
                                $maxId = $val;
                            }
                        }
                        $row[$pk] = $maxId + 1;
                    }

                    $this->pdoStub->lastId = $row[$pk];
                    $this->tables[$table][] = $row;

                    return true;
                }

                public function update($query, $bindings = [])
                {
                    if (!preg_match('/^update [`"]?([a-zA-Z0-9_]+)[`"]?\s+set\s+(.+?)(?:\s+where\s+(.+))?$/i', trim($query), $m)) {
                        return 0;
                    }

                    $table = $m[1];
                    $setPart = $m[2];
                    $wherePart = $m[3] ?? '';

                    $assignments = array_map('trim', explode(',', $setPart));
                    $updates = [];
                    $bindingIndex = 0;
                    foreach ($assignments as $assignment) {
                        if (preg_match('/^[`"]?([a-zA-Z0-9_]+)[`"]?\s*=\s*\?$/i', $assignment, $am)) {
                            $updates[$am[1]] = $bindings[$bindingIndex++] ?? null;
                        }
                    }

                    $whereBindings = array_slice($bindings, $bindingIndex);
                    $matchedIndexes = $this->findMatchingRowIndexes($table, $wherePart, $whereBindings);
                    foreach ($matchedIndexes as $idx) {
                        foreach ($updates as $col => $val) {
                            $this->tables[$table][$idx][$col] = $val;
                        }
                    }

                    return count($matchedIndexes);
                }

                public function delete($query, $bindings = [])
                {
                    if (!preg_match('/^delete from [`"]?([a-zA-Z0-9_]+)[`"]?(?:\s+where\s+(.+))?$/i', trim($query), $m)) {
                        return 0;
                    }

                    $table = $m[1];
                    $wherePart = $m[2] ?? '';
                    $matchedIndexes = $this->findMatchingRowIndexes($table, $wherePart, $bindings);
                    if (empty($matchedIndexes)) {
                        return 0;
                    }

                    $lookup = array_flip($matchedIndexes);
                    $remaining = [];
                    foreach ($this->tables[$table] ?? [] as $idx => $row) {
                        if (!isset($lookup[$idx])) {
                            $remaining[] = $row;
                        }
                    }
                    $this->tables[$table] = array_values($remaining);

                    return count($matchedIndexes);
                }

                private function runSimpleSelect(string $sql, array $bindings): array
                {
                    if (!preg_match('/^select\s+(.+?)\s+from\s+[`"]?([a-zA-Z0-9_]+)[`"]?(?:\s+where\s+(.+?))?(?:\s+order\s+by\s+.+?)?(?:\s+limit\s+(\d+))?$/i', trim($sql), $m)) {
                        return [];
                    }

                    $selectCols = trim($m[1]);
                    $table = $m[2];
                    $where = $m[3] ?? '';
                    $limit = isset($m[4]) ? (int) $m[4] : null;

                    $rows = $this->filterTableRows($table, $where, $bindings);
                    if ($limit !== null) {
                        $rows = array_slice($rows, 0, $limit);
                    }

                    if ($selectCols !== '*') {
                        $colName = trim($selectCols, " \t\n\r\0\x0B`\"");
                        if (strpos($colName, '.') !== false) {
                            $parts = explode('.', $colName);
                            $colName = trim(end($parts), " \t\n\r\0\x0B`\"");
                        }
                        return array_map(function ($row) use ($colName) {
                            return (object) [$colName => $row[$colName] ?? null];
                        }, $rows);
                    }

                    return array_map(function ($row) {
                        return (object) $row;
                    }, $rows);
                }

                private function filterTableRows(string $table, string $where, array $bindings): array
                {
                    $indexes = $this->findMatchingRowIndexes($table, $where, $bindings);
                    $result = [];
                    foreach ($indexes as $idx) {
                        $result[] = $this->tables[$table][$idx];
                    }
                    return $result;
                }

                private function findMatchingRowIndexes(string $table, string $where, array $bindings): array
                {
                    $rows = $this->tables[$table] ?? [];
                    if (trim($where) === '') {
                        return array_keys($rows);
                    }

                    $clauses = preg_split('/\s+and\s+/i', trim($where));
                    $bindingPos = 0;
                    $predicates = [];

                    foreach ($clauses as $clause) {
                        $clause = trim($clause, "() \t\n\r\0\x0B");
                        if (preg_match('/^(?:[`"]?[a-zA-Z0-9_]+[`"]?\.)?[`"]?([a-zA-Z0-9_]+)[`"]?\s+is\s+not\s+null$/i', $clause, $cm)) {
                            $predicates[] = ['op' => 'not_null', 'col' => $cm[1]];
                        } elseif (preg_match('/^(?:[`"]?[a-zA-Z0-9_]+[`"]?\.)?[`"]?([a-zA-Z0-9_]+)[`"]?\s+is\s+null$/i', $clause, $cm)) {
                            $predicates[] = ['op' => 'null', 'col' => $cm[1]];
                        } elseif (preg_match('/^(?:[`"]?[a-zA-Z0-9_]+[`"]?\.)?[`"]?([a-zA-Z0-9_]+)[`"]?\s+in\s*\(([^)]+)\)$/i', $clause, $cm)) {
                            $count = substr_count($cm[2], '?');
                            $vals = array_slice($bindings, $bindingPos, $count);
                            $bindingPos += $count;
                            $predicates[] = ['op' => 'in', 'col' => $cm[1], 'vals' => $vals];
                        } elseif (preg_match('/^(?:[`"]?[a-zA-Z0-9_]+[`"]?\.)?[`"]?([a-zA-Z0-9_]+)[`"]?\s*(=|!=|<>|like)\s*\?$/i', $clause, $cm)) {
                            $val = $bindings[$bindingPos++] ?? null;
                            $predicates[] = ['op' => strtolower($cm[2]), 'col' => $cm[1], 'val' => $val];
                        }
                    }

                    $matched = [];
                    foreach ($rows as $idx => $row) {
                        $ok = true;
                        foreach ($predicates as $pred) {
                            $colVal = $row[$pred['col']] ?? null;
                            if ($pred['op'] === 'not_null') {
                                $ok = $colVal !== null;
                            } elseif ($pred['op'] === 'null') {
                                $ok = $colVal === null;
                            } elseif ($pred['op'] === '=') {
                                $ok = (string) $colVal === (string) $pred['val'] && ($colVal !== null || $pred['val'] === null);
                            } elseif ($pred['op'] === '!=' || $pred['op'] === '<>') {
                                $ok = (string) $colVal !== (string) $pred['val'];
                            } elseif ($pred['op'] === 'in') {
                                $ok = in_array($colVal, $pred['vals'], false);
                            } elseif ($pred['op'] === 'like') {
                                $pattern = '/^' . str_replace('%', '.*', preg_quote((string) $pred['val'], '/')) . '$/i';
                                $ok = preg_match($pattern, (string) $colVal) === 1;
                            }
                            if (!$ok) {
                                break;
                            }
                        }
                        if ($ok) {
                            $matched[] = $idx;
                        }
                    }

                    return $matched;
                }
            };
        });

        Config::set('database.connections.cns_in_memory', [
            'driver' => 'cns_in_memory',
            'database' => 'geu_erp_test',
            'prefix' => '',
        ]);
        Config::set('database.default', 'cns_in_memory');
        DB::purge('cns_in_memory');
    }

    /** @test */
    public function packing_list_rejects_duplicate_bc_and_final_si_and_allows_rejected_revision(): void
    {
        $dupBcResponse = $this->postJson('/cns-export-packing-list-new-submit', [
            'Is_Final' => 1,
            'BC_No' => 'BC-001',
            'Packing_List_No' => 'PL-NEW-1',
        ]);
        $dupBcResponse->assertStatus(422);

        $dupFsiResponse = $this->postJson('/cns-export-packing-list-new-submit', [
            'Final_SI_No' => 'FSI-001',
            'Packing_List_No' => 'PL-NEW-2',
        ]);
        $dupFsiResponse->assertStatus(422);

        $dupUpdateResponse = $this->postJson('/cns-export-packing-list-detail-submit', [
            'id' => 2,
            'Final_SI_No' => 'FSI-001',
        ]);
        $dupUpdateResponse->assertStatus(422);

        $reviseRejectedResponse = $this->post('/cns-export-packing-list-detail-submit', [
            'id' => 2,
            'Final_SI_No' => 'FSI-002',
            'BC_No' => 'BC-002',
            'Remarks' => 'Revisi packing list',
        ]);
        $reviseRejectedResponse->assertStatus(200);
        $this->assertSame('CREATED', $this->tables['packing_lists'][1]['Status']);
    }

    /** @test */
    public function commercial_invoice_rejects_duplicate_final_si_and_allows_rejected_revision(): void
    {
        $dupCreateResponse = $this->postJson('/cns-export-commercial-invoice-new-submit', [
            'Final_SI_No' => 'FSI-001',
            'Inv_No' => 'INV-NEW-1',
        ]);
        $dupCreateResponse->assertStatus(422);

        $dupUpdateResponse = $this->postJson('/cns-export-commercial-invoice-detail-submit', [
            'id' => 2,
            'Final_SI_No' => 'FSI-001',
        ]);
        $dupUpdateResponse->assertStatus(422);

        $reviseRejectedResponse = $this->post('/cns-export-commercial-invoice-detail-submit', [
            'id' => 2,
            'Final_SI_No' => 'FSI-002',
        ]);
        $reviseRejectedResponse->assertStatus(200);
        $this->assertSame('CREATED', $this->tables['commercial_invoices'][1]['Status']);
    }

    /** @test */
    public function certificate_of_origin_rejects_duplicate_wbt_on_create_and_update(): void
    {
        $dupCreateResponse = $this->postJson('/cns-export-certificate-origin-new-submit', [
            'WBT_No' => 'WBT-001',
        ]);
        $dupCreateResponse->assertStatus(422);

        $dupUpdateResponse = $this->postJson('/cns-export-certificate-origin-detail-submit', [
            'COO_No' => 'COO-002',
            'WBT_No' => 'WBT-001',
        ]);
        $dupUpdateResponse->assertStatus(422);

        $selfUpdateResponse = $this->post('/cns-export-certificate-origin-detail-submit', [
            'COO_No' => 'COO-002',
            'WBT_No' => 'WBT-002',
        ]);
        $selfUpdateResponse->assertStatus(200);
        $this->assertSame('success', $selfUpdateResponse->getContent());
    }

    /** @test */
    public function shipping_instruction_blocks_reuse_of_orders_used_by_final_or_rejected_si_and_allows_rejected_revision(): void
    {
        $dupFinalOrder = $this->postJson('/cns-export-shipping-instruction-detail-submit', [
            'id' => 3,
            'SI_Date' => '2026-11-26',
            'Order_No' => 'ORD-FINAL',
        ]);
        $dupFinalOrder->assertStatus(422);

        $dupRejectedOrder = $this->postJson('/cns-export-shipping-instruction-detail-submit', [
            'id' => 3,
            'SI_Date' => '2026-11-26',
            'Order_No' => 'ORD-REJ',
        ]);
        $dupRejectedOrder->assertStatus(422);

        $reviseHeaderOnly = $this->postJson('/cns-export-shipping-instruction-detail-submit', [
            'id' => 3,
            'SI_Date' => '2026-11-26',
            'Remarks' => 'Revisi SI rejected',
        ]);
        $reviseHeaderOnly->assertStatus(200);
        $this->assertSame('DRAFT', $this->tables['shipping_instructions'][2]['Status']);
    }

    /** @test */
    public function purchase_request_blocks_duplicate_purchase_order_creation_for_same_pr(): void
    {
        $duplicateExisting = $this->postJson('/cns-procurement-purchase-request-outstanding-detail-submit', [
            'PR_No' => 'PR-001',
            'PS_No' => 'PS-001',
            'PO_Date' => '2026-11-26',
            'Subtotal' => '100000',
            'Tax' => '0',
            'Shipping' => '0',
            'Other' => '0',
            'Total' => '100000',
        ]);
        $duplicateExisting->assertStatus(422);
        $this->assertCount(1, $this->tables['purchase_order_cns']);

        $firstCreate = $this->post('/cns-procurement-purchase-request-outstanding-detail-submit', [
            'PR_No' => 'PR-002',
            'PS_No' => 'PS-002',
            'PO_Date' => '2026-11-26',
            'Payment_Term' => 'Transfer',
            'Supplier' => 'SUP-01',
            'Supplies_Type' => 'NON-UCO',
            'Note' => 'First PO',
            'Subtotal' => '100000',
            'Tax' => '0',
            'Shipping' => '0',
            'Other' => '0',
            'Total' => '100000',
        ]);
        $firstCreate->assertStatus(200);
        $this->assertSame('success', $firstCreate->getContent());
        $this->assertCount(2, $this->tables['purchase_order_cns']);

        $secondCreate = $this->postJson('/cns-procurement-purchase-request-outstanding-detail-submit', [
            'PR_No' => 'PR-002',
            'PS_No' => 'PS-002',
            'PO_Date' => '2026-11-26',
            'Subtotal' => '100000',
            'Tax' => '0',
            'Shipping' => '0',
            'Other' => '0',
            'Total' => '100000',
        ]);
        $secondCreate->assertStatus(422);
        $this->assertCount(2, $this->tables['purchase_order_cns']);
    }

    /** @test */
    public function sales_order_allows_in_place_revision_when_rejected_and_resets_to_pending(): void
    {
        $approvedBlocked = $this->post('/cns-sales-order-detail-submit', [
            'soId' => 11,
            'soCode' => '011/SO/XI/2026',
            'soDate' => '2026-11-26',
            'description1' => 'Drum 200L',
            'qty1' => 1,
            'unit1' => 50000,
        ]);
        $approvedBlocked->assertStatus(422);

        $initialCount = count($this->tables['sales_order_cns']);

        $reviseResponse = $this->post('/cns-sales-order-detail-submit', [
            'soId' => 10,
            'soCode' => '010/SO/XI/2026',
            'soDate' => '2026-11-26',
            'buyerPic' => 'Budi Revisi',
            'buyerKota' => 'Malang',
            'buyerProvinsi' => 'Jawa Timur',
            'buyerPhone' => '08123456789',
            'site' => 'Malang',
            'site_id' => 1,
            'siteAddress' => 'Jl. Raya 1',
            'paymentTerm' => 'Transfer',
            'soType' => 'KEMASAN_AMPAS',
            'description1' => 'Drum 200L',
            'qty1' => 5,
            'item_unit1' => 'Pcs',
            'unit1' => 80000,
            'product_code1' => '2',
            'taxAmount' => 0,
            'shippingAmount' => 0,
            'otherAmount' => 0,
            'remarks' => 'Sudah direvisi',
            'status' => 'APPROVED',
        ]);

        $reviseResponse->assertStatus(200);
        $this->assertSame('success', $reviseResponse->getContent());
        $this->assertCount($initialCount, $this->tables['sales_order_cns']);

        $revised = $this->tables['sales_order_cns'][0];
        $this->assertSame(10, $revised['id']);
        $this->assertSame('PENDING', $revised['status']);
        $this->assertSame('Budi Revisi', $revised['buyer_pic']);
        $this->assertSame(400000.0, (float) $revised['subtotal']);
        $this->assertSame(400000.0, (float) $revised['total']);
        $this->assertNull($revised['rejected_by']);
        $this->assertNull($revised['rejected_date']);
        $this->assertNull($revised['rejection_reason']);
        $this->assertNull($revised['gudang_approved_by']);
        $this->assertNull($revised['gudang_approved_date']);
        $this->assertNull($revised['buyer_signed_by']);
        $this->assertNull($revised['buyer_signed_date']);
        $this->assertNull($revised['buyer_signature_path']);
        $this->assertCount(1, $this->tables['sales_order_cns_dtl']);
        $this->assertSame(5.0, (float) $this->tables['sales_order_cns_dtl'][0]['qty']);

        $kemasans = collect([
            new CnsMasterKemasan(['Kemasan_ID' => 2, 'Name' => 'Drum', 'Volume' => 200, 'Is_Ampas' => false, 'Unit' => 'Pcs', 'Price' => 80000]),
        ]);

        $rejectedSo = (new SalesOrderCNS())->forceFill($this->tables['sales_order_cns'][0]);
        $rejectedSo->status = 'REJECTED';
        $rejectedSo->rejected_by = 'manager';
        $rejectedSo->rejection_reason = 'Qty perlu diperbaiki';

        $details = collect([
            (new SalesOrderCNSDtl())->forceFill($this->tables['sales_order_cns_dtl'][0]),
        ]);

        $rejectedHtml = view('cns.sales.input-order-detail', [
            'salesOrder' => $rejectedSo,
            'details' => $details,
            'kemasans' => $kemasans,
        ])->render();

        $this->assertStringContainsString('Revisi Sales Order', $rejectedHtml);
        $this->assertStringNotContainsString('id="ApproveGudang"', $rejectedHtml);
        $this->assertStringNotContainsString('id="RejectSalesOrder"', $rejectedHtml);

        $pendingSo = (new SalesOrderCNS())->forceFill($revised);
        $pendingHtml = view('cns.sales.input-order-detail', [
            'salesOrder' => $pendingSo,
            'details' => $details,
            'kemasans' => $kemasans,
        ])->render();

        $this->assertStringContainsString('Simpan Sales Order', $pendingHtml);
        $this->assertStringContainsString('id="ApproveGudang"', $pendingHtml);
    }

    /** @test */
    public function final_shipping_instruction_generate_packing_list_blocks_rejected_and_final_but_allows_cancel(): void
    {
        $initialCount = count($this->tables['packing_lists']);

        $rejectedBlocked = $this->getJson('/cns-export-final-shipping-instruction-create-pl?Task=FSI-002&PL_Date=2026-11-26');
        $rejectedBlocked->assertStatus(422)
            ->assertJson([
                'status' => 'error',
            ]);
        $this->assertStringContainsString('PL-002', (string) $rejectedBlocked->json('message'));
        $this->assertCount($initialCount, $this->tables['packing_lists']);

        $finalBlocked = $this->getJson('/cns-export-final-shipping-instruction-create-pl?Task=FSI-003&PL_Date=2026-11-26');
        $finalBlocked->assertStatus(422)
            ->assertJson([
                'status' => 'error',
            ]);
        $this->assertStringContainsString('PL-003', (string) $finalBlocked->json('message'));
        $this->assertCount($initialCount, $this->tables['packing_lists']);

        $cancelAllowed = $this->getJson('/cns-export-final-shipping-instruction-create-pl?Task=FSI-004&PL_Date=2026-11-26');
        $cancelAllowed->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ]);
        $this->assertCount($initialCount + 1, $this->tables['packing_lists']);
        $createdPl = end($this->tables['packing_lists']);
        $this->assertSame('FSI-004', $createdPl['Final_SI_No']);
        $this->assertSame('CREATED', $createdPl['Status']);
        $this->assertCount(1, $this->tables['vessel_schedule_logs']);

        $duplicateAfterCreate = $this->getJson('/cns-export-final-shipping-instruction-create-pl?Task=FSI-004&PL_Date=2026-11-26');
        $duplicateAfterCreate->assertStatus(422)
            ->assertJson([
                'status' => 'error',
            ]);
        $this->assertCount($initialCount + 1, $this->tables['packing_lists']);
    }
}
