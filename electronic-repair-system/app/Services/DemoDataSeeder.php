<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * OPTIONAL demonstration data, loaded only when "Load demo data" is ticked in
 * the setup wizard. It is for showing the system to lecturers/examiners and is
 * clearly fictitious: all people are invented, phone numbers use the
 * +254 700 000 xxx range and e-mails use example.com.
 *
 * The data is created THROUGH THE SERVICES (RepairService, InventoryService,
 * BillingService...) exactly as a user would create it, so every business rule
 * (stock, approvals, balances) is respected. Afterwards the timestamps are moved
 * back in time so the dashboard charts and reports have history to show.
 *
 * Demo staff accounts use the SAME password the administrator typed during
 * setup — no password is hard-coded in the source code.
 */
final class DemoDataSeeder
{
    private static array $admin;
    private static array $reception;
    private static array $techs = [];

    public static function run(int $adminId, string $password): void
    {
        AuditLog::$cliUser = $adminId;
        self::$admin = ['id' => $adminId, 'role' => 'admin', 'technician_id' => null, 'name' => 'Administrator'];

        DB::transaction(function () use ($password) {
            self::staff($password);
            [$parts, $suppliers] = self::stock();
            $devices = self::customers();
            self::jobs($devices, $parts);
            self::purchase($parts, $suppliers);
            // Keep only the actionable alerts unread so the bell is meaningful in a demo.
            DB::run("UPDATE notifications SET is_read = 1 WHERE type NOT IN ('part_request','quotation_pending','repair_completed','low_stock')");
            AuditLog::record('demo_data_loaded', 'Demonstration data loaded by the setup wizard (fictitious customers, jobs and payments)', 'settings', null, self::$admin['id']);
        });
    }

    // ------------------------------------------------------------------

    private static function staff(string $password): void
    {
        $id = UserService::create(['full_name' => 'Grace Wanjiru (demo)', 'username' => 'reception', 'email' => 'reception@example.com',
            'phone' => '+254700000201', 'role' => 'receptionist', 'password' => $password], self::$admin);
        self::$reception = ['id' => $id, 'role' => 'receptionist', 'technician_id' => null, 'name' => 'Grace Wanjiru'];

        $specs = array_column(DB::all('SELECT id, name FROM specializations'), 'id', 'name');
        foreach ([
            ['James Otieno (demo)', 'tech.james', '+254700000202', ['Mobile phone repair', 'Tablet repair', 'Board-level (micro-soldering)'], '-2 years'],
            ['Amina Hassan (demo)', 'tech.amina', '+254700000203', ['Laptop repair', 'Desktop repair', 'Software troubleshooting', 'Hardware diagnostics'], '-14 months'],
        ] as [$name, $username, $phone, $skills, $hired]) {
            $uid = UserService::create(['full_name' => $name, 'username' => $username, 'email' => $username . '@example.com', 'phone' => $phone,
                'role' => 'technician', 'password' => $password], self::$admin,
                ['employment_status' => 'full_time', 'hire_date' => date('Y-m-d', strtotime($hired)), 'notes' => 'Demo technician',
                 'specializations' => array_map(fn ($s) => $specs[$s], $skills)]);
            $techId = (int) DB::value('SELECT id FROM technicians WHERE user_id = ?', [$uid]);
            self::$techs[$username] = ['id' => $uid, 'role' => 'technician', 'technician_id' => $techId, 'name' => $name];
        }
    }

    private static function stock(): array
    {
        $s1 = DB::insert('suppliers', ['name' => 'Demo Phone Parts Wholesalers', 'contact_person' => 'Peter Kamau', 'phone' => '+254700000301',
            'email' => 'sales@example.com', 'address' => 'Demo address, Mombasa', 'notes' => 'Demo supplier — phone and tablet parts']);
        $s2 = DB::insert('suppliers', ['name' => 'Demo Computer Spares Ltd', 'contact_person' => 'Mary Achieng', 'phone' => '+254700000302',
            'email' => 'orders@example.com', 'address' => 'Demo address, Nairobi', 'notes' => 'Demo supplier — laptop and desktop parts']);
        $cat = array_column(DB::all('SELECT id, name FROM spare_part_categories'), 'id', 'name');

        $defs = [
            // key, sku, name, category, brand, compatible, cost, price, opening, reorder, supplier
            ['a14_lcd',  'SCR-SAM-A14',  'Samsung Galaxy A14 LCD + touch assembly', 'Screens & Displays', 'Samsung', 'Galaxy A14, A14 5G', 2800, 4500, 4, 2, $s1],
            ['ip11_scr', 'SCR-APL-IP11', 'iPhone 11 LCD screen assembly',          'Screens & Displays', 'Apple',   'iPhone 11',          4200, 6500, 2, 2, $s1],
            ['tec_bat',  'BAT-TEC-SP10', 'Tecno Spark 10 battery (BL-50BT)',       'Batteries',          'Tecno',   'Spark 10, Spark 10C', 650, 1200, 8, 3, $s1],
            ['ip11_bat', 'BAT-APL-IP11', 'iPhone 11 battery',                      'Batteries',          'Apple',   'iPhone 11',          1500, 2800, 1, 2, $s1],
            ['usbc',     'CHG-USBC-UNI', 'USB-C charging port flex (universal)',   'Charging Ports & Connectors', null, 'Most Android USB-C phones', 250, 600, 15, 5, $s1],
            ['tab_scr',  'SCR-SAM-T290', 'Galaxy Tab A 8.0 (T290) touch digitizer', 'Screens & Displays', 'Samsung', 'SM-T290, SM-T295',  1800, 3500, 0, 1, $s1],
            ['hp_kb',    'KBD-HP-250G8', 'HP 250 G8 laptop keyboard',              'Keyboards & Touchpads', 'HP',   '250 G7, 250 G8',     1600, 3000, 3, 2, $s2],
            ['ssd',      'SSD-240-SATA', '240GB SATA SSD 2.5"',                    'Storage (HDD/SSD)',  'Kingston', 'Laptops and desktops with SATA', 2600, 4200, 6, 3, $s2],
            ['ram8',     'RAM-8G-DDR4L', '8GB DDR4 SO-DIMM 3200MHz',              'Memory (RAM)',       'Crucial', 'Laptops with DDR4',  2400, 3800, 5, 2, $s2],
            ['adapter',  'PSU-LEN-65W',  'Lenovo 65W laptop charger (round tip)',  'Power Supplies & Chargers', 'Lenovo', 'IdeaPad, ThinkPad (older)', 1100, 2200, 2, 2, $s2],
            ['fan',      'FAN-DELL-3500','Dell Inspiron 15 3500 cooling fan',     'Cooling (Fans & Heatsinks)', 'Dell', 'Inspiron 3500, 3501', 900, 1800, 2, 1, $s2],
            ['psu_atx',  'PSU-ATX-450',  '450W ATX desktop power supply',          'Power Supplies & Chargers', null, 'Standard ATX desktops', 2200, 3600, 2, 1, $s2],
        ];
        $parts = [];
        foreach ($defs as [$key, $sku, $name, $category, $brand, $compatible, $cost, $price, $opening, $reorder, $supplier]) {
            $parts[$key] = InventoryService::createPart([
                'sku' => $sku, 'name' => $name, 'category_id' => $cat[$category], 'brand' => $brand, 'compatible_models' => $compatible,
                'description' => null, 'purchase_price' => (string) $cost, 'selling_price' => (string) $price, 'reorder_level' => $reorder,
                'default_supplier_id' => $supplier, 'is_active' => 1,
            ], $opening, self::$admin);
        }
        DB::run("UPDATE inventory_transactions SET created_at = NOW() - INTERVAL 75 DAY WHERE txn_type = 'opening_stock'");
        DB::run('UPDATE spare_parts SET created_at = NOW() - INTERVAL 75 DAY');
        DB::run('UPDATE suppliers SET created_at = NOW() - INTERVAL 80 DAY');
        return [$parts, [$s1, $s2]];
    }

    /** Returns device ids keyed by a short name. */
    private static function customers(): array
    {
        $people = [
            ['wanjiku', 'Faith Wanjiku (demo)', '+254700000101', 'Nyali, Mombasa', 70],
            ['omondi',  'Brian Omondi (demo)',  '+254700000102', 'Bamburi, Mombasa', 62],
            ['mwangi',  'Kevin Mwangi (demo)',  '+254700000103', 'Tudor, Mombasa', 55],
            ['akinyi',  'Sharon Akinyi (demo)', '+254700000104', 'Likoni, Mombasa', 45],
            ['salim',   'Ahmed Salim (demo)',   '+254700000105', 'Old Town, Mombasa', 38],
            ['chebet',  'Mercy Chebet (demo)',  '+254700000106', 'Kisauni, Mombasa', 30],
            ['mutua',   'Dennis Mutua (demo)',  '+254700000107', 'Mtwapa, Kilifi', 21],
            ['njeri',   'Lucy Njeri (demo)',    '+254700000108', 'Changamwe, Mombasa', 12],
            ['kiprop',  'Collins Kiprop (demo)', '+254700000109', 'Shanzu, Mombasa', 5],
        ];
        $customers = [];
        foreach ($people as [$key, $name, $phone, $address, $daysAgo]) {
            $customers[$key] = DB::insert('customers', [
                'customer_code' => NumberGenerator::next('CUS'), 'full_name' => $name, 'phone' => $phone,
                'email' => $key . '@example.com', 'address' => $address, 'notes' => 'Demo customer (fictitious)',
                'created_by' => self::$reception['id'], 'created_at' => date('Y-m-d H:i:s', strtotime("-$daysAgo days 09:30")),
            ]);
        }
        $devices = [
            // key, customer, category, brand, model, imei, serial, os, colour
            ['a14',     'wanjiku', 1, 'Samsung', 'Galaxy A14',        '356789101234561', null, 'Android 14', 'Black'],
            ['hp250',   'omondi',  3, 'HP',      '250 G8',            null, '5CD1234ABC', 'Windows 11', 'Silver'],
            ['ip11',    'mwangi',  1, 'Apple',   'iPhone 11',         '356789101234579', null, 'iOS 17', 'White'],
            ['spark10', 'akinyi',  1, 'Tecno',   'Spark 10',          '356789101234587', null, 'Android 13', 'Blue'],
            ['dell',    'salim',   3, 'Dell',    'Inspiron 15 3501',  null, 'DLL3501XYZ', 'Windows 10', 'Black'],
            ['tab',     'chebet',  2, 'Samsung', 'Galaxy Tab A 8.0',  '356789101234595', null, 'Android 11', 'Grey'],
            ['ideapad', 'mutua',   3, 'Lenovo',  'IdeaPad 3',         null, 'LNV-PF2ABC12', 'Windows 11', 'Grey'],
            ['desktop', 'njeri',   4, 'HP',      'ProDesk 400 G6',    null, 'CZC9876543', 'Windows 10', 'Black'],
            ['a14b',    'kiprop',  1, 'Samsung', 'Galaxy A14',        '356789101234603', null, 'Android 14', 'Silver'],
            ['ip11b',   'wanjiku', 1, 'Apple',   'iPhone 11',         '356789101234611', null, 'iOS 16', 'Red'],
            ['spark10b','njeri',   1, 'Tecno',   'Spark 10',          '356789101234629', null, 'Android 13', 'Black'],
            ['hp250b',  'kiprop',  3, 'HP',      '250 G8',            null, '5CD5678DEF', 'Windows 11', 'Silver'],
        ];
        $ids = [];
        foreach ($devices as [$key, $cust, $cat, $brand, $model, $imei, $serial, $os, $colour]) {
            $ids[$key] = DB::insert('devices', ['customer_id' => $customers[$cust], 'category_id' => $cat, 'brand' => $brand, 'model' => $model,
                'imei' => $imei, 'serial_number' => $serial, 'operating_system' => $os, 'colour' => $colour, 'created_by' => self::$reception['id'],
                'created_at' => DB::value('SELECT created_at FROM customers WHERE id = ?', [$customers[$cust]])]);
        }
        return $ids;
    }

    private static function jobs(array $d, array $p): void
    {
        $james = self::$techs['tech.james'];
        $amina = self::$techs['tech.amina'];
        // Fictitious 10-character M-Pesa style codes (format-valid, not real transactions).
        $code = fn () => strtoupper(substr('SD' . bin2hex(random_bytes(5)), 0, 10));

        // 1. Collected, paid in full by M-Pesa.
        $j = self::intake($d['a14'], 'Cracked screen after a fall; touch not responding on the lower half.', 'normal', $james, 'Screen cracked, frame bent slightly at bottom-left corner', 'Phone only');
        self::diagnose($j, $james, 'Broken LCD and digitizer', 'LCD bleeding and digitizer dead on lower half. Frame OK after straightening.', 'Replace LCD assembly', 'LCD assembly x1', 1000, 4500);
        self::quoteApprove($j, [['labour', null, 'Labour: screen replacement', 1, 1000], ['part', $p['a14_lcd'], 'Samsung Galaxy A14 LCD + touch assembly', 1, 4500]]);
        self::part($j, $james, $p['a14_lcd'], 1);
        self::finish($j, $james);
        self::bill($j, [[5500, 'mpesa', $code()]]);
        self::collect($j);
        self::backdate($j, 58, 3);

        // 2. Collected, deposit then balance in cash.
        $j = self::intake($d['hp250'], 'Several keyboard keys not working (A, S, D, spacebar). Liquid spilled two weeks ago.', 'normal', $amina, 'Sticky residue under keys, chassis fine', 'Laptop and charger');
        self::diagnose($j, $amina, 'Liquid-damaged keyboard', 'Keyboard matrix shorted by liquid residue. Motherboard tested OK, no corrosion found.', 'Replace keyboard and clean chassis', 'HP 250 G8 keyboard x1', 1500, 3000);
        self::quoteApprove($j, [['labour', null, 'Labour: keyboard replacement and cleaning', 1, 1500], ['part', $p['hp_kb'], 'HP 250 G8 laptop keyboard', 1, 3000]]);
        self::part($j, $amina, $p['hp_kb'], 1);
        self::bill($j, [[2000, 'cash', null]]);
        self::finish($j, $amina);
        self::bill($j, [[2500, 'cash', null]]);
        self::collect($j);
        self::backdate($j, 50, 4);

        // 3. Collected: battery replacement, bank transfer.
        $j = self::intake($d['ip11'], 'Battery drains very fast and phone shuts down at 30%.', 'normal', $james, 'Good condition, small scratch on back', 'Phone and case');
        self::diagnose($j, $james, 'Worn-out battery', 'Battery health 71%, 900+ cycles. Shuts down under load.', 'Replace battery', 'iPhone 11 battery x1', 800, 2800);
        self::quoteApprove($j, [['labour', null, 'Labour: battery replacement', 1, 800], ['part', $p['ip11_bat'], 'iPhone 11 battery', 1, 2800]]);
        self::part($j, $james, $p['ip11_bat'], 1);
        self::finish($j, $james);
        self::bill($j, [[3600, 'bank_transfer', 'FT' . date('ymd') . '0042']]);
        self::collect($j);
        self::backdate($j, 36, 2);

        // 4. Cancelled: customer rejected the quotation, device returned unrepaired.
        $j = self::intake($d['dell'], 'Laptop overheats and switches off after 20 minutes. Loud fan noise.', 'low', $amina, 'Worn palm rest, all screws present', 'Laptop only');
        self::diagnose($j, $amina, 'Failing cooling fan, dried thermal paste', 'Fan bearing worn; CPU reaches 98°C under load.', 'Replace fan and re-apply thermal paste', 'Cooling fan x1', 1200, 1800);
        $q = QuotationService::create($j, 'Replace cooling fan and service the cooling system.', date('Y-m-d', strtotime('+7 days')),
            [['item_type' => 'labour', 'spare_part_id' => null, 'description' => 'Labour: cooling service', 'quantity' => 1, 'unit_price' => '1200'],
             ['item_type' => 'part', 'spare_part_id' => $p['fan'], 'description' => 'Dell Inspiron 15 3500 cooling fan', 'quantity' => 1, 'unit_price' => '1800']], self::$reception);
        QuotationService::respond($q, false, 'phone_call', 'Customer says the price is too high; will buy a new laptop.', self::$reception);
        RepairService::changeStatus($j, 'cancelled', self::$reception, 'Customer declined quotation; device to be returned unrepaired');
        CollectionService::collect($j, ['collector_name' => 'Ahmed Salim (demo)', 'is_owner' => 1, 'collector_id_number' => null, 'collector_phone' => null, 'notes' => 'Returned unrepaired'], self::$reception);
        self::backdate($j, 28, 2);

        // 5. Ready for collection, balance outstanding (deposit only).
        $j = self::intake($d['spark10'], 'Phone not charging; charger must be held at an angle.', 'normal', $james, 'Screen protector cracked', 'Phone only');
        self::diagnose($j, $james, 'Damaged charging port', 'USB-C port pins bent and loose; battery also swollen slightly.', 'Replace charging port and battery', 'USB-C port x1, battery x1', 800, 1800);
        self::quoteApprove($j, [['labour', null, 'Labour: charging port and battery replacement', 1, 800], ['part', $p['usbc'], 'USB-C charging port flex', 1, 600], ['part', $p['tec_bat'], 'Tecno Spark 10 battery', 1, 1200]]);
        self::part($j, $james, $p['usbc'], 1);
        self::part($j, $james, $p['tec_bat'], 1);
        self::bill($j, [[1000, 'mpesa', $code()]]);
        self::finish($j, $james);
        self::backdate($j, 9, 2);

        // 6. Ready for collection, fully paid.
        $j = self::intake($d['ideapad'], 'Laptop very slow, takes 10 minutes to boot. Wants faster storage and more RAM.', 'normal', $amina, 'Good condition', 'Laptop and charger');
        self::diagnose($j, $amina, 'Slow HDD and only 4GB RAM', 'HDD has reallocated sectors (SMART warning); RAM 4GB fully used at idle.', 'Install 240GB SSD, add 8GB RAM, clone data', 'SSD x1, 8GB RAM x1', 1500, 8000);
        self::quoteApprove($j, [['labour', null, 'Labour: SSD install, data cloning and RAM upgrade', 1, 1500], ['part', $p['ssd'], '240GB SATA SSD', 1, 4200], ['part', $p['ram8'], '8GB DDR4 SO-DIMM', 1, 3800]]);
        self::part($j, $amina, $p['ssd'], 1);
        self::part($j, $amina, $p['ram8'], 1);
        self::finish($j, $amina);
        self::bill($j, [[9500, 'mpesa', $code()]]);
        self::backdate($j, 6, 3);

        // 7. Completed by technician, front office has not yet invoiced.
        $j = self::intake($d['desktop'], 'Computer does not power on at all. There was a power blackout.', 'high', $amina, 'Dusty inside', 'System unit only');
        self::diagnose($j, $amina, 'Blown power supply unit', 'PSU dead (no 12V output); motherboard tested OK with a test PSU.', 'Replace PSU', '450W ATX PSU x1', 800, 3600);
        self::quoteApprove($j, [['labour', null, 'Labour: PSU replacement and cleaning', 1, 800], ['part', $p['psu_atx'], '450W ATX desktop power supply', 1, 3600]]);
        self::part($j, $amina, $p['psu_atx'], 1);
        RepairService::changeStatus($j, 'completed', $amina, 'PSU replaced, system tested for 2 hours');
        self::backdate($j, 4, 2);

        // 8. In repair and past the promised date (overdue).
        $j = self::intake($d['hp250b'], 'Laptop not charging; charger light goes off when plugged in.', 'urgent', $amina, 'Minor scratches', 'Laptop and charger', 2);
        self::diagnose($j, $amina, 'Faulty charger and DC jack', 'Original charger shorted; DC jack loose.', 'Replace charger; re-solder DC jack', 'Charger x1', 1200, 2200);
        self::quoteApprove($j, [['labour', null, 'Labour: DC jack repair', 1, 1200], ['part', $p['adapter'], 'Laptop charger 65W', 1, 2200]]);
        self::part($j, $amina, $p['adapter'], 1);
        self::backdate($j, 5, 1);

        // 9. Awaiting spare parts (tablet screen out of stock), deposit paid.
        $j = self::intake($d['tab'], 'Tablet glass shattered; display still works.', 'normal', $james, 'Glass shattered, LCD fine', 'Tablet and cover');
        self::diagnose($j, $james, 'Broken touch digitizer', 'Digitizer shattered; LCD undamaged.', 'Replace touch digitizer', 'Digitizer x1 (out of stock — order)', 1000, 3500);
        self::quoteApprove($j, [['labour', null, 'Labour: digitizer replacement', 1, 1000], ['part', $p['tab_scr'], 'Galaxy Tab A 8.0 touch digitizer', 1, 3500]]);
        InventoryService::requestPart($j, $p['tab_scr'], 1, 'Needed for repair', $james);
        // A deposit can be at most the amount invoiced so far (labour; the part is billed when issued).
        self::bill($j, [[500, 'cash', null]]);
        self::backdate($j, 3, 1);

        // 10. Awaiting customer approval (quotation pending).
        $j = self::intake($d['ip11b'], 'Screen has green lines and flickers.', 'normal', $james, 'Screen lines visible, otherwise good', 'Phone only');
        self::diagnose($j, $james, 'Faulty OLED/LCD panel', 'Display flex damaged internally; lines persist after reseating.', 'Replace screen assembly', 'iPhone 11 screen x1', 1000, 6500);
        QuotationService::create($j, 'Replace the iPhone 11 screen assembly.', date('Y-m-d', strtotime('+6 days')),
            [['item_type' => 'labour', 'spare_part_id' => null, 'description' => 'Labour: screen replacement', 'quantity' => 1, 'unit_price' => '1000'],
             ['item_type' => 'part', 'spare_part_id' => $p['ip11_scr'], 'description' => 'iPhone 11 LCD screen assembly', 'quantity' => 1, 'unit_price' => '6500']], self::$reception);
        self::backdate($j, 2, 1);

        // 11. Under diagnosis.
        $j = self::intake($d['spark10b'], 'Phone stuck on boot logo after a software update.', 'high', $james, 'Good condition', 'Phone only');
        RepairService::changeStatus($j, 'under_diagnosis', $james, 'Checking firmware');
        self::backdate($j, 1, 1);

        // 12. Just received, not yet assigned.
        self::intake($d['a14b'], 'Speaker not working during calls; music plays fine through earphones.', 'normal', null, 'Like new', 'Phone and box');
    }

    private static function purchase(array $p, array $s): void
    {
        $id = DB::insert('purchases', ['purchase_number' => NumberGenerator::next('PUR'), 'supplier_id' => $s[0], 'supplier_invoice' => 'DEMO-INV-118',
            'purchase_date' => date('Y-m-d', strtotime('-20 days')), 'notes' => 'Demo restock', 'created_by' => self::$admin['id']]);
        DB::insert('purchase_items', ['purchase_id' => $id, 'spare_part_id' => $p['a14_lcd'], 'quantity' => 3, 'unit_cost' => '2750']);
        DB::insert('purchase_items', ['purchase_id' => $id, 'spare_part_id' => $p['usbc'], 'quantity' => 10, 'unit_cost' => '240']);
        InventoryService::receivePurchase($id, self::$admin);
        DB::run('UPDATE purchases SET received_at = NOW() - INTERVAL 19 DAY WHERE id = ?', [$id]);
        DB::run('UPDATE inventory_transactions it JOIN purchase_items pi ON pi.id = it.purchase_item_id SET it.created_at = NOW() - INTERVAL 19 DAY WHERE pi.purchase_id = ?', [$id]);

        // An open order for the out-of-stock tablet digitizer.
        $id = DB::insert('purchases', ['purchase_number' => NumberGenerator::next('PUR'), 'supplier_id' => $s[0], 'supplier_invoice' => null,
            'purchase_date' => date('Y-m-d', strtotime('-1 day')), 'notes' => 'Ordered for a waiting repair (demo)', 'created_by' => self::$admin['id']]);
        DB::insert('purchase_items', ['purchase_id' => $id, 'spare_part_id' => $p['tab_scr'], 'quantity' => 2, 'unit_cost' => '1800']);
    }

    // --- small workflow helpers -----------------------------------------------------

    private static function intake(int $deviceId, string $fault, string $priority, ?array $tech, string $condition, string $accessories, int $promisedDays = 3): int
    {
        return RepairService::create([
            'device_id' => $deviceId, 'priority' => $priority, 'reported_fault' => $fault, 'device_condition' => $condition,
            'accessories' => $accessories, 'estimated_completion' => date('Y-m-d', strtotime("+$promisedDays days")),
            'technician_id' => $tech['technician_id'] ?? null,
        ], self::$reception);
    }

    private static function diagnose(int $jobId, array $tech, string $fault, string $findings, string $recommend, string $parts, int $labour, int $partsCost): void
    {
        RepairService::diagnose($jobId, ['identified_fault' => $fault, 'findings' => $findings, 'recommended_repairs' => $recommend,
            'required_parts' => $parts, 'labour_cost' => (string) $labour, 'estimated_parts_cost' => (string) $partsCost], $tech);
    }

    private static function quoteApprove(int $jobId, array $lines): void
    {
        $items = array_map(fn ($l) => ['item_type' => $l[0], 'spare_part_id' => $l[1], 'description' => $l[2], 'quantity' => $l[3], 'unit_price' => (string) $l[4]], $lines);
        $q = QuotationService::create($jobId, 'Repair as diagnosed by the technician.', date('Y-m-d', strtotime('+7 days')), $items, self::$reception);
        QuotationService::respond($q, true, 'phone_call', 'Approved by phone', self::$reception);
    }

    /** Technician requests a part; the front office approves and issues it. */
    private static function part(int $jobId, array $tech, int $partId, int $qty): void
    {
        $r = InventoryService::requestPart($jobId, $partId, $qty, null, $tech);
        if (!$r['issued']) {
            InventoryService::issuePart($r['id'], self::$reception);
        }
        $job = RepairService::load($jobId);
        if ($job['status'] === 'awaiting_parts') {
            RepairService::changeStatus($jobId, 'in_repair', $tech, 'Parts received');
        }
    }

    private static function finish(int $jobId, array $tech): void
    {
        RepairService::changeStatus($jobId, 'completed', $tech, 'Repair done and tested');
        RepairService::changeStatus($jobId, 'ready_for_collection', self::$reception, 'Customer informed by SMS');
    }

    private static function bill(int $jobId, array $payments): void
    {
        $invoiceId = BillingService::createInvoice($jobId, self::$reception);
        foreach ($payments as [$amount, $method, $ref]) {
            BillingService::recordPayment($invoiceId, ['amount' => (string) $amount, 'method' => $method, 'transaction_ref' => $ref, 'notes' => null], self::$reception);
        }
    }

    private static function collect(int $jobId): void
    {
        $name = DB::value('SELECT c.full_name FROM repair_jobs j JOIN devices d ON d.id = j.device_id JOIN customers c ON c.id = d.customer_id WHERE j.id = ?', [$jobId]);
        CollectionService::collect($jobId, ['collector_name' => $name, 'is_owner' => 1, 'collector_id_number' => null, 'collector_phone' => null, 'notes' => null], self::$reception);
    }

    /**
     * Spread one job's history over the past: received $daysAgo days ago, each later
     * step $stepHours... apart (scaled to fit before now). Every related record
     * (diagnosis, quotation, invoice, payments, stock movements, collection)
     * gets the time of the matching step.
     */
    private static function backdate(int $jobId, int $daysAgo, int $turnaroundDays): void
    {
        $start = strtotime("-$daysAgo days 09:15");
        $history = DB::all('SELECT id, to_status FROM repair_status_history WHERE repair_job_id = ? ORDER BY id', [$jobId]);
        $span = max(1, min($turnaroundDays, $daysAgo)) * 86400;
        $step = (int) ($span / max(1, count($history)));
        $times = [];
        foreach ($history as $i => $h) {
            $t = date('Y-m-d H:i:s', $start + $i * $step);
            DB::run('UPDATE repair_status_history SET changed_at = ? WHERE id = ?', [$t, $h['id']]);
            $times[$h['to_status']] ??= $t;
            $times['last'] = $t;
        }
        $at = fn (string ...$statuses) => array_values(array_filter(array_map(fn ($s) => $times[$s] ?? null, $statuses)))[0] ?? $times['last'];
        $received = date('Y-m-d H:i:s', $start);
        $promised = DB::value('SELECT DATEDIFF(estimated_completion, CURDATE()) FROM repair_jobs WHERE id = ?', [$jobId]);

        DB::run('UPDATE repair_jobs SET received_at = ?, created_at = ?, estimated_completion = DATE_ADD(DATE(?), INTERVAL ? DAY),
                        completed_at = IF(completed_at IS NULL, NULL, ?) WHERE id = ?',
            [$received, $received, $received, (int) $promised, $at('completed'), $jobId]);
        DB::run('UPDATE technician_assignments SET assigned_at = ? WHERE repair_job_id = ?', [$received, $jobId]);
        DB::run('UPDATE repair_diagnostics SET diagnosed_at = ? WHERE repair_job_id = ?', [$at('under_diagnosis'), $jobId]);
        $quoted = $at('awaiting_approval', 'under_diagnosis');
        DB::run('UPDATE quotations SET issued_at = ?, valid_until = GREATEST(valid_until, DATE_ADD(DATE(?), INTERVAL 7 DAY)),
                        responded_at = IF(responded_at IS NULL, NULL, ?) WHERE repair_job_id = ?',
            [$quoted, $quoted, $at('in_repair', 'awaiting_parts', 'cancelled'), $jobId]);
        $repairing = $at('in_repair', 'awaiting_parts');
        DB::run('UPDATE repair_parts SET requested_at = ?, actioned_at = IF(actioned_at IS NULL, NULL, ?) WHERE repair_job_id = ?', [$repairing, $repairing, $jobId]);
        DB::run('UPDATE inventory_transactions it JOIN repair_parts rp ON rp.id = it.repair_part_id SET it.created_at = ? WHERE rp.repair_job_id = ?', [$repairing, $jobId]);
        DB::run('UPDATE invoices SET issued_at = ? WHERE repair_job_id = ?', [$repairing, $jobId]);
        // First payment = deposit when work started; later ones on completion/collection.
        $payments = DB::all('SELECT p.id FROM payments p JOIN invoices i ON i.id = p.invoice_id WHERE i.repair_job_id = ? ORDER BY p.id', [$jobId]);
        foreach ($payments as $i => $pay) {
            $t = count($payments) > 1 && $i === 0 ? $repairing : $at('collected', 'ready_for_collection', 'completed', 'in_repair', 'awaiting_parts');
            DB::run('UPDATE payments SET paid_at = ? WHERE id = ?', [$t, $pay['id']]);
        }
        DB::run('UPDATE device_collections SET collected_at = ? WHERE repair_job_id = ?', [$times['last'], $jobId]);
        DB::run('UPDATE repair_jobs SET updated_at = ? WHERE id = ?', [$times['last'], $jobId]);
    }
}
