<?php
/**
 * Automated business-rule tests.
 *
 * They call the same service classes the web pages use, against a SEPARATE,
 * throw-away database that is wiped and rebuilt from database/schema.sql and
 * database/seed.sql on every run. Your real data is never touched.
 *
 * Run (XAMPP, from the project folder):
 *     1. In phpMyAdmin create an empty database named  repair_system_test
 *     2. C:\xampp\php\php.exe tests\run.php
 *
 * Override the test database name with the TEST_DB_DATABASE environment variable.
 * The script refuses to run against a database whose name does not end in "_test".
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit('Run from the command line.');
}

$_ENV['DB_DATABASE'] = getenv('TEST_DB_DATABASE') ?: 'repair_system_test';
if (!str_ends_with($_ENV['DB_DATABASE'], '_test')) {
    fwrite(STDERR, "Refusing to run: test database name must end in _test.\n");
    exit(2);
}
require dirname(__DIR__) . '/app/bootstrap.php';
restore_exception_handler();

use App\Controllers\SetupController;
use App\Core\DB;
use App\Core\HttpException;
use App\Core\ValidationException;
use App\Models\RepairJob;
use App\Models\Setting;
use App\Services\AuditLog;
use App\Services\BillingService;
use App\Services\CollectionService;
use App\Services\InventoryService;
use App\Services\QuotationService;
use App\Services\RepairService;
use App\Services\UserService;

// ---------------------------------------------------------------- tiny test harness
$passed = 0;
$failed = [];
function ok(string $name, bool $condition, string $detail = ''): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  PASS  $name\n";
    } else {
        $failed[] = $name;
        echo "  FAIL  $name" . ($detail !== '' ? "  ($detail)" : '') . "\n";
    }
}
/** Expect $fn to throw $class (optionally with a message containing $contains). */
function throws(string $name, string $class, callable $fn, string $contains = ''): void
{
    try {
        $fn();
        ok($name, false, "no exception, expected $class");
    } catch (Throwable $e) {
        $good = $e instanceof $class && ($contains === '' || stripos($e->getMessage(), $contains) !== false);
        ok($name, $good, get_class($e) . ': ' . $e->getMessage());
    }
}
function section(string $title): void { echo "\n$title\n"; }
function stock(int $partId): int { return (int) DB::value('SELECT quantity_in_stock FROM spare_parts WHERE id = ?', [$partId]); }
function status(int $jobId): string { return (string) DB::value('SELECT status FROM repair_jobs WHERE id = ?', [$jobId]); }
function totals(int $invoiceId): array { return BillingService::totals($invoiceId); }

// ---------------------------------------------------------------- fresh database
echo "Test database: {$_ENV['DB_DATABASE']}\n";
$pdo = DB::pdo();
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach ($pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM) as [$name, $type]) {
    $pdo->exec(($type === 'VIEW' ? 'DROP VIEW' : 'DROP TABLE') . " `$name`");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
foreach (['schema.sql', 'seed.sql'] as $file) {
    foreach (SetupController::splitSql((string) file_get_contents(BASE_PATH . "/database/$file")) as $stmt) {
        $pdo->exec($stmt);
    }
}

// ---------------------------------------------------------------- fixtures
$pw = 'Test' . bin2hex(random_bytes(4)) . '9';
$adminId = UserService::create(['full_name' => 'Test Admin', 'username' => 'admin', 'email' => null, 'phone' => null, 'role' => 'admin', 'password' => $pw], null);
AuditLog::$cliUser = $adminId;
$admin = ['id' => $adminId, 'role' => 'admin', 'technician_id' => null, 'name' => 'Test Admin'];
$recId = UserService::create(['full_name' => 'Test Reception', 'username' => 'rec', 'email' => null, 'phone' => null, 'role' => 'receptionist', 'password' => $pw], $admin);
$rec = ['id' => $recId, 'role' => 'receptionist', 'technician_id' => null, 'name' => 'Test Reception'];
$techs = [];
foreach (['techa', 'techb'] as $u) {
    $uid = UserService::create(['full_name' => "Test $u", 'username' => $u, 'email' => null, 'phone' => null, 'role' => 'technician', 'password' => $pw], $admin, ['employment_status' => 'full_time']);
    $techs[$u] = ['id' => $uid, 'role' => 'technician', 'technician_id' => (int) DB::value('SELECT id FROM technicians WHERE user_id = ?', [$uid]), 'name' => $u];
}
[$techA, $techB] = [$techs['techa'], $techs['techb']];

$cust = DB::insert('customers', ['customer_code' => 'CUS-00001', 'full_name' => 'Test Customer', 'phone' => '+254711111111', 'created_by' => $recId]);
$d1 = DB::insert('devices', ['customer_id' => $cust, 'category_id' => 1, 'brand' => 'Samsung', 'model' => 'A14', 'imei' => '111111111111111']);
$d2 = DB::insert('devices', ['customer_id' => $cust, 'category_id' => 3, 'brand' => 'HP', 'model' => '250 G8', 'serial_number' => 'SN-1']);
$cat = (int) DB::value('SELECT id FROM spare_part_categories LIMIT 1');
$partDef = fn ($sku, $price) => ['sku' => $sku, 'name' => "Part $sku", 'category_id' => $cat, 'brand' => null, 'compatible_models' => null, 'description' => null,
    'purchase_price' => '500', 'selling_price' => (string) $price, 'reorder_level' => 1, 'default_supplier_id' => null, 'is_active' => 1];
$P = InventoryService::createPart($partDef('P-1', 1000), 2, $admin);
$Q = InventoryService::createPart($partDef('Q-1', 2000), 0, $admin);

// ================================================================== TESTS
section('Repair jobs: numbering, duplicates and role rules');
$job1 = RepairService::create(['device_id' => $d1, 'reported_fault' => 'Broken screen', 'technician_id' => $techA['technician_id']], $rec);
ok('job reference format REP-YYYY-0001', (bool) preg_match('/^REP-' . date('Y') . '-0001$/', (string) DB::value('SELECT reference FROM repair_jobs WHERE id = ?', [$job1])));
throws('second open job for the same device is rejected', ValidationException::class,
    fn () => RepairService::create(['device_id' => $d1, 'reported_fault' => 'Again'], $rec), 'already has an open repair job');
throws('technician cannot update a job assigned to someone else', HttpException::class,
    fn () => RepairService::changeStatus($job1, 'under_diagnosis', $techB));
ok('other technician is not "assigned" to the job', !RepairJob::isAssignedTo(RepairService::load($job1), $techB));
throws('cannot move to "collected" through a status change', ValidationException::class,
    fn () => RepairService::changeStatus($job1, 'collected', $admin), 'Collection');
throws('invalid transition received -> completed is rejected', ValidationException::class,
    fn () => RepairService::changeStatus($job1, 'completed', $admin), 'cannot move');

RepairService::diagnose($job1, ['identified_fault' => 'Broken LCD', 'findings' => 'LCD cracked', 'labour_cost' => '800', 'estimated_parts_cost' => '1000'], $techA);
ok('recording a diagnosis moves Received -> Under Diagnosis', status($job1) === 'under_diagnosis');
throws('technician cannot cancel a job (front-office status)', ValidationException::class,
    fn () => RepairService::changeStatus($job1, 'cancelled', $techA), 'Technicians cannot');

section('Customer approval before repair');
throws('cannot start repair without an approved quotation', ValidationException::class,
    fn () => RepairService::changeStatus($job1, 'in_repair', $techA), 'not approved');
throws('receptionist cannot override the approval rule', ValidationException::class,
    fn () => RepairService::changeStatus($job1, 'in_repair', $rec, 'urgent', true), 'not approved');

$items = [['item_type' => 'labour', 'spare_part_id' => null, 'description' => 'Labour', 'quantity' => 1, 'unit_price' => '800'],
          ['item_type' => 'part', 'spare_part_id' => $P, 'description' => 'Part P', 'quantity' => 1, 'unit_price' => '1000']];
$q1 = QuotationService::create($job1, 'Replace screen', date('Y-m-d'), $items, $rec);
ok('quotation moves job to Awaiting Customer Approval', status($job1) === 'awaiting_approval');
ok('quotation total calculated by view (800 + 1000)', (float) DB::value('SELECT total FROM v_quotation_totals WHERE quotation_id = ?', [$q1]) === 1800.0);
throws('only one pending quotation per job', ValidationException::class,
    fn () => QuotationService::create($job1, 'Again', date('Y-m-d'), $items, $rec), 'pending quotation');
DB::run('UPDATE quotations SET valid_until = DATE_SUB(CURDATE(), INTERVAL 1 DAY) WHERE id = ?', [$q1]);
throws('an expired quotation cannot be approved', ValidationException::class,
    fn () => QuotationService::respond($q1, true, 'phone_call', null, $rec), 'expired');
QuotationService::respond($q1, false, 'phone_call', 'expired', $rec);
$q2 = QuotationService::create($job1, 'Replace screen', date('Y-m-d', strtotime('+7 days')), $items, $rec);
QuotationService::respond($q2, true, 'in_person', null, $rec);
ok('approval with parts in stock moves job to In Repair', status($job1) === 'in_repair');
throws('an answered quotation cannot be answered again', ValidationException::class,
    fn () => QuotationService::respond($q2, false, 'sms', null, $rec), 'already');

$job2 = RepairService::create(['device_id' => $d2, 'reported_fault' => 'No power', 'technician_id' => $techB['technician_id']], $rec);
RepairService::diagnose($job2, ['identified_fault' => 'PSU', 'findings' => 'Dead', 'labour_cost' => '500', 'estimated_parts_cost' => '0'], $techB);
throws('administrator override needs a reason', ValidationException::class,
    fn () => RepairService::changeStatus($job2, 'in_repair', $admin, null, true), 'reason');
RepairService::changeStatus($job2, 'in_repair', $admin, 'Warranty job, customer pre-approved', true);
ok('administrator override with reason starts the repair', status($job2) === 'in_repair');
ok('override is written to the status history', (bool) DB::value("SELECT 1 FROM repair_status_history WHERE repair_job_id = ? AND remarks LIKE '[OVERRIDE%'", [$job2]));

section('Inventory: part requests, issuing, no negative stock, no double deduction');
$r = InventoryService::requestPart($job1, $P, 1, null, $techA);
ok('technician request waits for approval (setting on)', $r['issued'] === false && stock($P) === 2);
throws('technician cannot issue parts from stock', HttpException::class, fn () => InventoryService::issuePart($r['id'], $techA));
throws('technician cannot complete while a part request is pending', ValidationException::class,
    fn () => RepairService::changeStatus($job1, 'completed', $techA), 'waiting for approval');
InventoryService::issuePart($r['id'], $rec);
ok('issuing deducts stock exactly once (2 -> 1)', stock($P) === 1);
ok('one ledger row with correct balance_after', DB::one("SELECT COUNT(*) n, MIN(balance_after) b FROM inventory_transactions WHERE repair_part_id = ? AND txn_type = 'repair_out'", [$r['id']]) == ['n' => 1, 'b' => 1]);
throws('issuing the same request twice is rejected', ValidationException::class, fn () => InventoryService::issuePart($r['id'], $rec));
ok('stock unchanged after the rejected second issue', stock($P) === 1);

$big = InventoryService::requestPart($job1, $P, 5, null, $techA);
throws('cannot issue more than is in stock', ValidationException::class, fn () => InventoryService::issuePart($big['id'], $rec), 'stock');
ok('stock unchanged after failed issue; request still pending', stock($P) === 1 && DB::value('SELECT status FROM repair_parts WHERE id = ?', [$big['id']]) === 'requested');
InventoryService::rejectPart($big['id'], 'Too many', $rec);
throws('database CHECK constraint blocks negative stock', PDOException::class,
    fn () => DB::run('UPDATE spare_parts SET quantity_in_stock = -1 WHERE id = ?', [$P]));
throws('database UNIQUE key blocks a second ledger deduction for one request', PDOException::class,
    fn () => DB::insert('inventory_transactions', ['spare_part_id' => $P, 'txn_type' => 'repair_out', 'quantity' => -1, 'balance_after' => 0, 'repair_part_id' => $r['id'], 'user_id' => $adminId]));
throws('stock adjustment cannot go below zero', ValidationException::class, fn () => InventoryService::adjust($P, 'out', 5, 'count', $admin));

section('Invoices');
$inv = BillingService::createInvoice($job1, $rec);
$t = totals($inv);
ok('invoice = approved labour (800) + issued part (1000)', (float) $t['labour_total'] === 800.0 && (float) $t['parts_total'] === 1000.0 && (float) $t['total'] === 1800.0);
ok('invoice number format INV-YYYY-0001', (bool) preg_match('/^INV-' . date('Y') . '-0001$/', (string) DB::value('SELECT invoice_number FROM invoices WHERE id = ?', [$inv])));
ok('creating the invoice twice returns the same invoice', BillingService::createInvoice($job1, $rec) === $inv);
$r2 = InventoryService::requestPart($job1, $P, 1, null, $rec);   // front office may issue directly
ok('part issued after invoicing is added to the invoice automatically', $r2['issued'] && (float) totals($inv)['parts_total'] === 2000.0 && stock($P) === 0);
ok('low-stock notification sent to administrators', (bool) DB::value("SELECT 1 FROM notifications WHERE type = 'low_stock' AND user_id = ?", [$adminId]));
throws('only an administrator may return a part', HttpException::class, fn () => InventoryService::returnPart($r2['id'], 'not needed', $rec));
InventoryService::returnPart($r2['id'], 'Not needed', $admin);
ok('returned part goes back to stock and off the invoice', stock($P) === 1 && (float) totals($inv)['parts_total'] === 1000.0);
throws('a part cannot be returned twice', ValidationException::class, fn () => InventoryService::returnPart($r2['id'], 'again', $admin));
throws('receptionist cannot give discounts', HttpException::class, fn () => BillingService::setDiscount($inv, '100', 'loyal', $rec));
throws('parts cannot be typed onto an invoice by hand', ValidationException::class,
    fn () => BillingService::addItem($inv, ['item_type' => 'part', 'description' => 'x', 'quantity' => 1, 'unit_price' => '10'], $rec));

RepairService::changeStatus($job1, 'completed', $techA, 'done');
RepairService::changeStatus($job1, 'ready_for_collection', $rec);
ok('job reaches Ready for Collection with completion time', status($job1) === 'ready_for_collection' && DB::value('SELECT completed_at FROM repair_jobs WHERE id = ?', [$job1]) !== null);

section('Payments');
$pay = fn (string $amount, string $method, ?string $ref, array $by) => BillingService::recordPayment($inv, ['amount' => $amount, 'method' => $method, 'transaction_ref' => $ref, 'notes' => null], $by);
throws('M-Pesa code must be 10 letters/digits', ValidationException::class, fn () => $pay('500', 'mpesa', 'ABC123', $rec), 'M-Pesa');
throws('bank transfer needs a reference', ValidationException::class, fn () => $pay('500', 'bank_transfer', null, $rec), 'reference');
throws('payment larger than the balance is rejected', ValidationException::class, fn () => $pay('1800.01', 'cash', null, $rec), 'exceeds');
throws('zero payment is rejected', ValidationException::class, fn () => $pay('0', 'cash', null, $rec));
$p1 = $pay('500', 'mpesa', 'sab3xy12cd', $rec);
$t = totals($inv);
ok('payment recorded; balance = 1800 - 500 = 1300', (float) $t['amount_paid'] === 500.0 && (float) $t['balance'] === 1300.0 && $t['payment_status'] === 'partially_paid');
ok('M-Pesa code stored in upper case', DB::value('SELECT transaction_ref FROM payments WHERE id = ?', [$p1]) === 'SAB3XY12CD');
ok('receipt number format RCT-YYYY-0001', (bool) preg_match('/^RCT-' . date('Y') . '-0001$/', (string) DB::value('SELECT receipt_number FROM payments WHERE id = ?', [$p1])));
throws('the same M-Pesa code cannot be recorded twice', ValidationException::class, fn () => $pay('100', 'mpesa', 'SAB3XY12CD', $rec), 'already');

section('Collection');
ok('collection blocked while a balance is outstanding', CollectionService::blockers(RepairService::load($job1)) !== []);
$who = ['collector_name' => 'Test Customer', 'is_owner' => 1, 'collector_id_number' => null, 'collector_phone' => null, 'notes' => null, 'override_reason' => null];
throws('front office cannot release a device with a balance', ValidationException::class, fn () => CollectionService::collect($job1, $who, $rec), 'Outstanding');
throws('only an administrator can authorise an override', HttpException::class, fn () => CollectionService::collect($job1, $who, $rec, true));
throws('administrator override needs a reason', ValidationException::class, fn () => CollectionService::collect($job1, $who, $admin, true), 'reason');
throws('a job still in repair can never be collected, even with override', ValidationException::class,
    fn () => CollectionService::collect($job2, $who + ['override_reason' => 'x'], $admin, true));

section('Payment reversal (no editing or deleting of payments)');
throws('receptionist cannot reverse a payment', HttpException::class, fn () => BillingService::reversePayment($p1, 'wrong', $rec));
BillingService::reversePayment($p1, 'Typed on the wrong invoice', $admin);
ok('reversed payment kept but no longer counted', (float) totals($inv)['amount_paid'] === 0.0 && (int) DB::value('SELECT COUNT(*) FROM payments WHERE id = ?', [$p1]) === 1);
throws('a payment cannot be reversed twice', ValidationException::class, fn () => BillingService::reversePayment($p1, 'again', $admin));
$p2 = $pay('1800', 'mpesa', 'SAB3XY12CD', $rec);
ok('code of a reversed payment may be re-entered; full payment typed "full"', DB::value('SELECT payment_type FROM payments WHERE id = ?', [$p2]) === 'full' && totals($inv)['payment_status'] === 'paid');
throws('no payment on a fully paid invoice', ValidationException::class, fn () => $pay('1', 'cash', null, $rec), 'fully paid');

CollectionService::collect($job1, $who, $rec);
ok('fully paid device is released and the job closed', status($job1) === 'collected' && (bool) DB::value('SELECT 1 FROM device_collections WHERE repair_job_id = ?', [$job1]));
throws('a device cannot be collected twice', ValidationException::class, fn () => CollectionService::collect($job1, $who, $rec), 'already');
throws('status of a collected job cannot change', ValidationException::class, fn () => RepairService::changeStatus($job1, 'in_repair', $admin, 'x', true));
throws('invoice is closed after collection', ValidationException::class,
    fn () => BillingService::addItem($inv, ['item_type' => 'labour', 'description' => 'extra', 'quantity' => 1, 'unit_price' => '10'], $admin), 'collected');
ok('a new job can now be opened for the same device', RepairService::create(['device_id' => $d1, 'reported_fault' => 'Battery'], $rec) > 0);

section('Purchases');
$pur = DB::insert('purchases', ['purchase_number' => 'PUR-TEST-1', 'supplier_id' => DB::insert('suppliers', ['name' => 'Test Supplier']), 'purchase_date' => date('Y-m-d'), 'created_by' => $adminId]);
DB::insert('purchase_items', ['purchase_id' => $pur, 'spare_part_id' => $Q, 'quantity' => 3, 'unit_cost' => '1500']);
InventoryService::receivePurchase($pur, $admin);
ok('receiving a purchase adds stock (0 -> 3)', stock($Q) === 3);
throws('a purchase cannot be received twice', ValidationException::class, fn () => InventoryService::receivePurchase($pur, $admin));
ok('stock still 3 after second attempt', stock($Q) === 3);

section('Users');
throws('the only active administrator cannot be deactivated', ValidationException::class,
    fn () => UserService::setActive($adminId, false, ['id' => 0, 'role' => 'admin']));
throws('users cannot deactivate themselves', ValidationException::class, fn () => UserService::setActive($recId, false, $rec));
throws('technician with jobs in progress cannot be deactivated', ValidationException::class, fn () => UserService::setActive($techB['id'], false, $admin));
throws('weak passwords are rejected', ValidationException::class, fn () => UserService::checkPassword('password', 'password'));

section('Audit trail');
ok('key actions were written to the audit log', (int) DB::value("SELECT COUNT(DISTINCT action) FROM audit_logs WHERE action IN
    ('repair_created','quotation_approved','part_issued','payment_recorded','payment_reversed','device_collected','status_override')") >= 6);

// ---------------------------------------------------------------- summary
echo "\n" . str_repeat('-', 60) . "\n";
echo "Passed: $passed   Failed: " . count($failed) . "\n";
if ($failed) {
    echo "Failed tests:\n  - " . implode("\n  - ", $failed) . "\n";
    exit(1);
}
echo "All tests passed.\n";
