-- =====================================================================
--  Reference (lookup) data required for the system to work.
--  Run AFTER schema.sql.
--
--  No user accounts are created here, so no passwords are hard-coded.
--  The first administrator is created through the web setup page
--  (http://localhost/electronic-repair-system/public/setup), which hashes the
--  password with password_hash() and then locks itself.
-- =====================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO roles (id, slug, name, description) VALUES
 (1, 'admin',        'Administrator', 'Full access: users, settings, reports, audit logs'),
 (2, 'receptionist', 'Receptionist',  'Front office: customers, devices, jobs, quotations, payments, collections'),
 (3, 'technician',   'Technician',    'Workshop: assigned jobs, diagnoses, repair progress, parts used');

INSERT INTO repair_statuses (code, label, sort_order, colour, is_open) VALUES
 ('received',             'Received',                   1, 'slate',  1),
 ('under_diagnosis',      'Under Diagnosis',            2, 'blue',   1),
 ('awaiting_approval',    'Awaiting Customer Approval', 3, 'amber',  1),
 ('awaiting_parts',       'Awaiting Spare Parts',       4, 'orange', 1),
 ('in_repair',            'In Repair',                  5, 'indigo', 1),
 ('completed',            'Completed',                  6, 'teal',   1),
 ('ready_for_collection', 'Ready for Collection',       7, 'green',  1),
 ('collected',            'Collected',                  8, 'dark',   0),
 ('cancelled',            'Cancelled',                  9, 'red',    0);

INSERT INTO device_categories (id, name, uses_imei) VALUES
 (1, 'Mobile Phone', 1),
 (2, 'Tablet',       1),
 (3, 'Laptop',       0),
 (4, 'Desktop',      0);

INSERT INTO specializations (name) VALUES
 ('Mobile phone repair'),
 ('Tablet repair'),
 ('Laptop repair'),
 ('Desktop repair'),
 ('Hardware diagnostics'),
 ('Software troubleshooting'),
 ('Board-level (micro-soldering)');

INSERT INTO spare_part_categories (name) VALUES
 ('Screens & Displays'),
 ('Batteries'),
 ('Charging Ports & Connectors'),
 ('Keyboards & Touchpads'),
 ('Storage (HDD/SSD)'),
 ('Memory (RAM)'),
 ('Power Supplies & Chargers'),
 ('Cameras & Sensors'),
 ('Speakers & Microphones'),
 ('Housings & Back Covers'),
 ('Cooling (Fans & Heatsinks)'),
 ('Motherboard Components'),
 ('Other');

INSERT INTO system_settings (setting_key, setting_value, label) VALUES
 ('business_name',          'Your Repair Shop Name',         'Business name'),
 ('business_address',       'Building, Street, Town, Kenya', 'Physical address'),
 ('business_phone',         '+254 700 000 000',              'Business phone'),
 ('business_email',         'info@example.com',              'Business email'),
 ('kra_pin',                '',                              'KRA PIN (shown on invoices)'),
 ('mpesa_till',             '',                              'M-Pesa Till / Paybill number'),
 ('currency',               'KES',                           'Currency code'),
 ('quotation_validity_days','7',                             'Quotation validity (days)'),
 ('default_warranty_days',  '30',                            'Repair warranty (days)'),
 ('require_part_approval',  '1',                             'Technician part requests need approval (1 = yes, 0 = issue immediately)'),
 ('require_full_payment',   '1',                             'Full payment required before collection (1 = yes)'),
 ('receipt_footer',         'Thank you for your business. Devices not collected within 90 days will be disposed of as per shop policy.', 'Receipt / invoice footer');
