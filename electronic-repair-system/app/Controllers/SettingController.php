<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\ValidationException;
use App\Models\Setting;
use App\Services\AuditLog;
use PDO;

/** Business settings, lookup lists and database backup (administrator only). */
final class SettingController extends Controller
{
    /** Validation for each setting key. Keys not listed here cannot be changed. */
    private const RULES = [
        'business_name'           => 'required|min:2|max:100',
        'business_address'        => 'required|max:200',
        'business_phone'          => 'required|max:40',
        'business_email'          => 'nullable|email|max:120',
        'kra_pin'                 => 'nullable|max:20',
        'mpesa_till'              => 'nullable|max:20',
        'currency'                => 'required|max:5',
        'quotation_validity_days' => 'required|integer|min_value:1|max_value:90',
        'default_warranty_days'   => 'required|integer|min_value:0|max_value:365',
        'require_part_approval'   => 'required|in:0,1',
        'require_full_payment'    => 'required|in:0,1',
        'receipt_footer'          => 'nullable|max:500',
    ];

    public function index(): void
    {
        $this->view('settings/index', [
            'title' => 'Settings',
            'settings' => array_column(Setting::rows(), null, 'setting_key'),
            'partCategories' => DB::all('SELECT c.*, (SELECT COUNT(*) FROM spare_parts WHERE category_id = c.id) AS parts FROM spare_part_categories c ORDER BY name'),
            'stats' => DB::one('SELECT (SELECT COUNT(*) FROM repair_jobs) AS jobs, (SELECT COUNT(*) FROM customers) AS customers, (SELECT COUNT(*) FROM payments) AS payments, (SELECT COUNT(*) FROM audit_logs) AS logs'),
            'breadcrumbs' => ['Settings' => null],
        ]);
    }

    public function update(): void
    {
        $data = $this->validate(self::RULES);
        $data['currency'] = strtoupper($data['currency']);
        $current = Setting::all();
        $changed = [];
        foreach ($data as $key => $value) {
            if ((string) ($current[$key] ?? '') !== (string) $value) {
                Setting::set($key, $value);
                $changed[] = $key;
            }
        }
        if ($changed) {
            AuditLog::record('settings_updated', 'Changed settings: ' . implode(', ', $changed), 'settings');
        }
        flash_success($changed ? 'Settings saved.' : 'No changes.');
        redirect('settings');
    }

    public function addPartCategory(): void
    {
        $data = $this->validate(['name' => 'required|min:2|max:60']);
        if (DB::value('SELECT 1 FROM spare_part_categories WHERE name = ?', [$data['name']])) {
            $this->failBack(new ValidationException('That category already exists.'), 'settings#categories');
        }
        DB::insert('spare_part_categories', ['name' => $data['name']]);
        AuditLog::record('part_category_added', "Added spare part category {$data['name']}", 'settings');
        flash_success('Category added.');
        redirect('settings#categories');
    }

    /**
     * Download a full SQL backup generated in PHP (works on XAMPP without
     * needing mysqldump on the PATH). Restore it with phpMyAdmin > Import.
     */
    public function backup(): void
    {
        AuditLog::record('backup_downloaded', 'Downloaded a full database backup', 'settings');
        $pdo = DB::pdo();
        $name = 'repair-system-backup-' . date('Y-m-d_His') . '.sql';
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Cache-Control: no-store');

        echo "-- Electronic Device Repair & Service Management System\n";
        echo '-- Backup generated ' . date('Y-m-d H:i:s') . "\n";
        echo "-- Restore: create an empty database, then import this file (phpMyAdmin > Import).\n\n";
        echo "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

        $objects = $pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM);
        $tables = array_filter($objects, fn ($o) => $o[1] === 'BASE TABLE');
        $views = array_filter($objects, fn ($o) => $o[1] === 'VIEW');

        foreach ($tables as [$table]) {
            $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM)[1];
            echo "DROP TABLE IF EXISTS `$table`;\n$create;\n\n";
            $stmt = $pdo->query("SELECT * FROM `$table`");
            $batch = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $batch[] = '(' . implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)) . ')';
                if (count($batch) === 200) {
                    echo "INSERT INTO `$table` VALUES\n" . implode(",\n", $batch) . ";\n";
                    $batch = [];
                }
            }
            if ($batch) {
                echo "INSERT INTO `$table` VALUES\n" . implode(",\n", $batch) . ";\n";
            }
            echo "\n";
        }
        foreach ($views as [$view]) {
            $create = $pdo->query("SHOW CREATE VIEW `$view`")->fetch(PDO::FETCH_NUM)[1];
            // Drop the DEFINER so the backup can be restored under a different MySQL user.
            $create = preg_replace('/DEFINER=`[^`]+`@`[^`]+`\s*/', '', $create);
            echo "DROP VIEW IF EXISTS `$view`;\n$create;\n\n";
        }
        echo "SET FOREIGN_KEY_CHECKS = 1;\n";
        exit;
    }
}
