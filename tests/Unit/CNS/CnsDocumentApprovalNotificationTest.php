<?php

namespace Tests\Unit\CNS;

use App\Http\Controllers\CNS\DeliveryNoteController;
use App\Http\Controllers\CNS\FinalShippingInstructionController;
use App\Http\Controllers\CNS\PackingListController;
use App\Http\Controllers\CNS\ShippingInstructionController;
use App\Services\NotificationService;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\Processors\MySqlProcessor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class CnsDocumentApprovalNotificationTest extends TestCase
{
    /** @var ConnectionResolverInterface|null */
    private $originalResolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalResolver = Model::getConnectionResolver();
    }

    protected function tearDown(): void
    {
        try {
            if ($this->hasLiveNotificationTable() && DB::transactionLevel() > 0) {
                DB::rollBack();
            }
        } catch (\Throwable $e) {
            // Ignore cleanup errors when database connection is unavailable.
        }

        if ($this->originalResolver !== null) {
            Model::setConnectionResolver($this->originalResolver);
        }

        parent::tearDown();
    }

    public function test_notify_pending_approval_inserts_notification_row_with_valid_metadata(): void
    {
        $store = $this->prepareNotificationStorage();

        $service = new NotificationService();
        $id = $service->notifyPendingApproval(
            'Shipping Instructions',
            'SI-EXP-2026-001',
            42,
            15,
            'Budi Santoso',
            'http://localhost/cns-export-shipping-instruction'
        );

        $this->assertGreaterThan(0, $id);
        $row = $this->fetchNotificationRow($id, $store);

        $this->assertNotNull($row);
        $this->assertSame('Menunggu Approval Shipping Instructions', $row['Title']);
        $this->assertSame(
            'Dokumen Shipping Instructions SI-EXP-2026-001 menunggu approval Anda (dibuat oleh Budi Santoso).',
            $row['Content']
        );
        $this->assertSame('cns_document_pending_approval', $row['Topic']);
        $this->assertSame('15', (string) $row['Sender_Id']);
        $this->assertSame('42', (string) $row['Recipient_Id']);
        $this->assertSame('SENT', $row['Status']);

        $metadata = json_decode((string) $row['Metadata'], true);
        $this->assertIsArray($metadata);
        $this->assertSame('Shipping Instructions', $metadata['doc_type']);
        $this->assertSame('SI-EXP-2026-001', $metadata['doc_no']);
        $this->assertSame('http://localhost/cns-export-shipping-instruction', $metadata['url']);
    }

    public function test_notify_pending_approval_still_records_notification_on_self_approval(): void
    {
        $store = $this->prepareNotificationStorage();

        $service = new NotificationService();
        $id = $service->notifyPendingApproval(
            'Packing List',
            'PL-EXP-2026-009',
            77,
            77,
            'Self Approver',
            'http://localhost/cns-export-packing-list'
        );

        $this->assertGreaterThan(0, $id);
        $row = $this->fetchNotificationRow($id, $store);

        $this->assertNotNull($row);
        $this->assertSame('77', (string) $row['Sender_Id']);
        $this->assertSame('77', (string) $row['Recipient_Id']);
        $this->assertSame('cns_document_pending_approval', $row['Topic']);
        $this->assertSame('SENT', $row['Status']);
    }

    public function test_notify_pending_approval_handles_empty_and_dash_doc_no_without_exception(): void
    {
        $store = $this->prepareNotificationStorage();

        $service = new NotificationService();

        $emptyDocId = $service->notifyPendingApproval(
            'Delivery Note',
            '',
            88,
            12,
            'Andi',
            'http://localhost/cns-export-delivery-note'
        );
        $dashDocId = $service->notifyPendingApproval(
            'Delivery Note',
            '-',
            88,
            null,
            'System',
            'http://localhost/cns-export-delivery-note'
        );

        $emptyRow = $this->fetchNotificationRow($emptyDocId, $store);
        $dashRow = $this->fetchNotificationRow($dashDocId, $store);

        $this->assertNotNull($emptyRow);
        $this->assertSame('Menunggu Approval Delivery Note', $emptyRow['Title']);
        $this->assertSame(
            'Dokumen Delivery Note menunggu approval Anda (dibuat oleh Andi).',
            $emptyRow['Content']
        );
        $emptyMeta = json_decode((string) $emptyRow['Metadata'], true);
        $this->assertIsArray($emptyMeta);
        $this->assertSame('', $emptyMeta['doc_no']);
        $this->assertSame('http://localhost/cns-export-delivery-note', $emptyMeta['url']);

        $this->assertNotNull($dashRow);
        $this->assertNull($dashRow['Sender_Id']);
        $this->assertSame(
            'Dokumen Delivery Note - menunggu approval Anda (dibuat oleh System).',
            $dashRow['Content']
        );
        $dashMeta = json_decode((string) $dashRow['Metadata'], true);
        $this->assertIsArray($dashMeta);
        $this->assertSame('-', $dashMeta['doc_no']);
    }

    public function test_shipping_instruction_create_notifies_selected_approver(): void
    {
        $store = $this->installInMemoryConnection([
            'cns_buyer_contracts' => [
                (object) [
                    'ID' => 10,
                    'Contract_No' => 'BC-2026-010',
                    'Location' => 'JKT',
                    'Status' => 'ACTIVE_IN_PROGRESS',
                    'Supplier_ID' => null,
                    'Incoterms' => 'FOB',
                ],
            ],
            'shipping_instructions' => [],
            'users' => [
                (object) [
                    'id' => 22,
                    'username' => 'approver_si',
                    'Name' => 'Approver SI',
                ],
            ],
        ]);

        $actor = (new \App\User())->forceFill([
            'id' => 11,
            'username' => 'admin',
            'Name' => 'Actor SI',
            'Location' => 'JKT',
        ]);
        $this->actingAs($actor);

        $controller = $this->app->make(ShippingInstructionController::class);
        $response = $controller->newShippingInstructionSubmit(Request::create('/cns-export-shipping-instruction-new-submit', 'POST', [
            'Contract_ID' => 10,
            'SI_No' => 'SI-2026-101',
            'SI_Date' => '2026-11-26',
            'approved_by' => 22,
        ]));

        $this->assertSame(200, $response->getStatusCode());
        $payload = json_decode($response->getContent(), true);
        $this->assertSame('success', $payload['status']);

        $this->assertCount(1, $store['notification']);
        $notif = $store['notification'][0];
        $this->assertSame('22', (string) $notif['Recipient_Id']);
        $this->assertSame('11', (string) $notif['Sender_Id']);
        $this->assertSame('cns_document_pending_approval', $notif['Topic']);
        $this->assertStringContainsString('menunggu approval Anda', $notif['Content']);
        $meta = json_decode((string) $notif['Metadata'], true);
        $this->assertSame('Shipping Instructions', $meta['doc_type']);
        $this->assertSame('SI-2026-101', $meta['doc_no']);
        $this->assertSame(url('cns-export-shipping-instruction'), $meta['url']);
    }

    public function test_final_shipping_instruction_create_notifies_selected_approver_including_self(): void
    {
        $store = $this->installInMemoryConnection([
            'shipping_instructions' => [
                (object) [
                    'id' => 202,
                    'SI_No' => 'SI-2026-202',
                    'Final_SI_No' => null,
                    'Status' => 'APPROVED',
                    'approved_by' => null,
                ],
            ],
            'users' => [
                (object) [
                    'id' => 11,
                    'username' => 'admin',
                    'Name' => 'Self Approver FSI',
                ],
            ],
        ]);

        $actor = (new \App\User())->forceFill([
            'id' => 11,
            'username' => 'admin',
            'Name' => 'Self Approver FSI',
        ]);
        $this->actingAs($actor);

        $controller = $this->app->make(FinalShippingInstructionController::class);
        ob_start();
        $controller->newFinalShippingInstructionSubmit(Request::create('/cns-export-final-shipping-instruction-new-submit', 'POST', [
            'SI_No' => 'SI-2026-202',
            'SI_Date' => '2026-11-26',
            'approved_by' => 11,
        ]));
        $output = ob_get_clean();

        $this->assertStringContainsString('Done Generate to Final SI', (string) $output);
        $this->assertCount(1, $store['notification']);
        $notif = $store['notification'][0];
        $this->assertSame('11', (string) $notif['Recipient_Id']);
        $this->assertSame('11', (string) $notif['Sender_Id']);
        $this->assertSame('cns_document_pending_approval', $notif['Topic']);
        $meta = json_decode((string) $notif['Metadata'], true);
        $this->assertSame('Final Shipping Instructions', $meta['doc_type']);
        $this->assertNotEmpty($meta['doc_no']);
        $this->assertSame(url('cns-export-final-shipping-instruction'), $meta['url']);
    }

    public function test_packing_list_create_notifies_selected_approver(): void
    {
        $store = $this->installInMemoryConnection([
            'packing_lists' => [],
            'shipping_instructions' => [
                (object) [
                    'id' => 301,
                    'SI_No' => 'SI-2026-301',
                    'Final_SI_No' => 'FSI-2026-301',
                    'Order_No' => 'ORD-301',
                    'SI_Date' => '2026-11-20',
                    'Final_SI_Date' => '2026-11-22',
                ],
            ],
            'vessel_schedules' => [],
        ]);

        $actor = (new \App\User())->forceFill([
            'id' => 11,
            'username' => 'admin',
            'Name' => '',
        ]);
        $this->actingAs($actor);

        $controller = new PackingListController();
        $response = $controller->newPackingListSubmit(Request::create('/cns-export-packing-list-new-submit', 'POST', [
            'Packing_List_No' => 'PL-2026-303',
            'Final_SI_No' => 'FSI-2026-301',
            'PL_Date' => '2026-11-26',
            'approved_by' => 33,
        ]));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertCount(1, $store['notification']);
        $notif = $store['notification'][0];
        $this->assertSame('33', (string) $notif['Recipient_Id']);
        $this->assertSame('11', (string) $notif['Sender_Id']);
        $this->assertStringContainsString('admin', $notif['Content']);
        $this->assertStringContainsString('menunggu approval Anda', $notif['Content']);
        $meta = json_decode((string) $notif['Metadata'], true);
        $this->assertSame('Packing List', $meta['doc_type']);
        $this->assertSame('PL-2026-303', $meta['doc_no']);
        $this->assertSame(url('cns-export-packing-list'), $meta['url']);
    }

    public function test_delivery_note_create_notifies_selected_signatory_approver(): void
    {
        $store = $this->installInMemoryConnection([
            'delivery_notes' => [],
            'vessel_schedules' => [
                (object) [
                    'id' => 401,
                    'BC_No' => 'BC-2026-404',
                    'Booking_No' => null,
                    'Order_No' => null,
                    'Contract_No' => 'CTR-404',
                ],
            ],
            'users' => [
                (object) [
                    'id' => 44,
                    'username' => 'approver_dn',
                    'Name' => 'Approver DN',
                    'Position' => 'Manager',
                ],
            ],
        ]);

        $actor = (new \App\User())->forceFill([
            'id' => 11,
            'username' => 'admin',
            'Name' => 'Actor DN',
        ]);
        $this->actingAs($actor);

        $controller = new DeliveryNoteController();
        ob_start();
        $controller->newDeliveryNoteSubmit(Request::create('/cns-export-delivery-note-new-submit', 'POST', [
            'BC_No' => 'BC-2026-404',
            'Delivery_Date' => '2026-11-26',
            'signatory_key' => 44,
        ]));
        $output = ob_get_clean();

        $this->assertSame('success', $output);
        $this->assertCount(1, $store['notification']);
        $notif = $store['notification'][0];
        $this->assertSame('44', (string) $notif['Recipient_Id']);
        $this->assertSame('11', (string) $notif['Sender_Id']);
        $this->assertSame('cns_document_pending_approval', $notif['Topic']);
        $this->assertStringContainsString('menunggu approval Anda', $notif['Content']);
        $meta = json_decode((string) $notif['Metadata'], true);
        $this->assertSame('Delivery Note', $meta['doc_type']);
        $this->assertNotEmpty($meta['doc_no']);
        $this->assertSame(url('cns-export-delivery-note'), $meta['url']);
    }

    public function test_controller_create_still_returns_success_when_notification_fails(): void
    {
        $this->installInMemoryConnection([
            'cns_buyer_contracts' => [
                (object) [
                    'ID' => 10,
                    'Contract_No' => 'BC-2026-010',
                    'Location' => 'JKT',
                    'Status' => 'ACTIVE_IN_PROGRESS',
                    'Supplier_ID' => null,
                    'Incoterms' => 'FOB',
                ],
            ],
            'shipping_instructions' => [],
            'users' => [
                (object) [
                    'id' => 22,
                    'username' => 'approver_si',
                    'Name' => 'Approver SI',
                ],
            ],
        ]);

        $failingNotification = Mockery::mock(NotificationService::class);
        $failingNotification->shouldReceive('notifyPendingApproval')
            ->once()
            ->andThrow(new \RuntimeException('Simulated DB insert error'));
        $this->app->instance(NotificationService::class, $failingNotification);

        Log::shouldReceive('warning')
            ->once()
            ->with('Failed to send Shipping Instructions pending-approval notification', Mockery::type('array'));

        $actor = (new \App\User())->forceFill([
            'id' => 11,
            'username' => 'admin',
            'Name' => 'Actor SI',
            'Location' => 'JKT',
        ]);
        $this->actingAs($actor);

        $controller = $this->app->make(ShippingInstructionController::class);
        $response = $controller->newShippingInstructionSubmit(Request::create('/cns-export-shipping-instruction-new-submit', 'POST', [
            'Contract_ID' => 10,
            'SI_No' => 'SI-2026-505',
            'SI_Date' => '2026-11-26',
            'approved_by' => 22,
        ]));

        $this->assertSame(200, $response->getStatusCode());
        $payload = json_decode($response->getContent(), true);
        $this->assertSame('success', $payload['status']);
    }

    public function test_approve_shipping_instruction_does_not_send_duplicate_notification(): void
    {
        $store = $this->installInMemoryConnection([
            'shipping_instructions' => [
                (object) [
                    'id' => 606,
                    'SI_No' => 'SI-2026-606',
                    'Final_SI_No' => null,
                    'Status' => 'DRAFT',
                    'approved_by' => 55,
                ],
            ],
            'users' => [
                (object) [
                    'id' => 55,
                    'username' => 'approver_si',
                    'Name' => 'Approver SI',
                    'signature' => __FILE__,
                ],
            ],
        ]);

        $actor = (new \App\User())->forceFill([
            'id' => 11,
            'username' => 'admin',
            'Name' => 'Actor SI',
        ]);
        $this->actingAs($actor);

        $controller = $this->app->make(ShippingInstructionController::class);
        $response = $controller->approveShippingInstruction(Request::create('/cns-export-shipping-instruction-approve', 'POST', [
            'id' => 606,
        ]));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertCount(0, $store['notification']);
    }

    private function hasLiveNotificationTable(): bool
    {
        try {
            DB::connection()->getPdo();
            return Schema::hasTable('notification');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Use a rolled-back live DB transaction when MySQL is reachable; otherwise
     * install an in-memory DB connection so unit tests execute without skipping.
     */
    private function prepareNotificationStorage(): \ArrayObject
    {
        if ($this->hasLiveNotificationTable()) {
            DB::beginTransaction();
            return new \ArrayObject(['__live' => true]);
        }

        return $this->installInMemoryConnection([]);
    }

    private function fetchNotificationRow(int $id, \ArrayObject $store): ?array
    {
        if (!empty($store['__live'])) {
            $row = DB::table('notification')->where('ID', $id)->first();
            return $row ? (array) $row : null;
        }

        foreach ($store['notification'] ?? [] as $row) {
            if ((int) ($row['ID'] ?? 0) === $id) {
                return $row;
            }
        }

        return null;
    }

    /**
     * Install a lightweight in-memory MySQL connection stub on Eloquent and DB facade.
     */
    private function installInMemoryConnection(array $seedTables): \ArrayObject
    {
        $store = new \ArrayObject(array_merge([
            'notification' => [],
            'shipping_instructions' => [],
            'packing_lists' => [],
            'delivery_notes' => [],
            'users' => [],
        ], $seedTables));
        $store['__seq'] = 0;

        $connection = new class($store) extends MySqlConnection {
            /** @var \ArrayObject */
            private $store;

            public function __construct(\ArrayObject $store)
            {
                parent::__construct(function () {
                    return null;
                }, 'geu_cns_test', '');
                $this->store = $store;
                $this->useDefaultQueryGrammar();
                $this->useDefaultPostProcessor();
            }

            protected function getDefaultPostProcessor()
            {
                return new class extends MySqlProcessor {
                    public function processInsertGetId(QueryBuilder $query, $sql, $values, $sequence = null)
                    {
                        return $query->getConnection()->recordInsertAndGetId($sql, $values);
                    }
                };
            }

            public function transaction(\Closure $callback, $attempts = 1)
            {
                return $callback($this);
            }

            public function select($query, $bindings = [], $useReadPdo = true)
            {
                if (stripos($query, 'information_schema') !== false) {
                    return [(object) ['table_name' => 'vessel_schedules', 'column_name' => 'BC_No']];
                }

                if (!preg_match('/from\s+`?([a-zA-Z0-9_]+)`?/i', $query, $matches)) {
                    return [];
                }

                $table = $matches[1];
                $rows = $this->store[$table] ?? [];
                $matched = [];

                if (!empty($rows)) {
                    if (!empty($bindings)) {
                        foreach ($rows as $row) {
                            foreach ((array) $row as $val) {
                                if (in_array((string) $val, array_map('strval', $bindings), true)) {
                                    $matched[] = $row;
                                    break;
                                }
                            }
                        }
                    } else {
                        $matched = $rows;
                    }
                }

                if (preg_match('/select\s+exists\(/i', $query)) {
                    return [(object) ['exists' => !empty($matched) ? 1 : 0]];
                }

                if (preg_match('/as\s+`?aggregate`?/i', $query)) {
                    return [(object) ['aggregate' => count($matched)]];
                }

                return $matched;
            }

            public function affectingStatement($query, $bindings = [])
            {
                return 1;
            }

            public function recordInsertAndGetId(string $sql, array $values): int
            {
                $this->store['__seq'] = (int) $this->store['__seq'] + 1;
                $id = $this->store['__seq'];

                $record = ['ID' => $id];
                if (preg_match('/insert\s+into\s+`?([a-zA-Z0-9_]+)`?\s*\(([^)]+)\)/i', $sql, $matches)) {
                    $table = $matches[1];
                    $columns = array_map(function ($col) {
                        return trim($col, " \t\n\r\0\x0B`");
                    }, explode(',', $matches[2]));
                    foreach ($columns as $idx => $column) {
                        $record[$column] = $values[$idx] ?? null;
                    }
                    $list = $this->store[$table] ?? [];
                    $list[] = $record;
                    $this->store[$table] = $list;
                }

                return $id;
            }
        };

        $resolver = new class($connection) implements ConnectionResolverInterface {
            private $connection;

            public function __construct($connection)
            {
                $this->connection = $connection;
            }

            public function connection($name = null)
            {
                return $this->connection;
            }

            public function getDefaultConnection()
            {
                return 'mysql';
            }

            public function setDefaultConnection($name)
            {
            }

            public function table($table, $as = null)
            {
                return $this->connection->table($table, $as);
            }

            public function __call($method, $parameters)
            {
                return $this->connection->{$method}(...$parameters);
            }
        };

        Model::setConnectionResolver($resolver);
        $this->app->instance('db', $resolver);
        DB::swap($resolver);

        return $store;
    }
}
