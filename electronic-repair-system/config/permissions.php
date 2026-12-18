<?php
/**
 * ROLE-BASED ACCESS CONTROL MATRIX
 *
 * Every protected action in the system has a permission name. This file is the
 * single place that decides which roles hold which permission. It is used:
 *   - by the router  (a route declares the permission it needs -> 403 if missing),
 *   - by controllers (finer checks, e.g. a technician may only open HIS OWN jobs),
 *   - by views       (to hide buttons the user cannot use).
 * Hiding a button is only a convenience; the server-side check is what protects data.
 */
$A = 'admin';
$R = 'receptionist';
$T = 'technician';

return [
    'dashboard.view'        => [$A, $R, $T],
    'profile.manage'        => [$A, $R, $T],
    'notifications.view'    => [$A, $R, $T],

    // Customers & devices (technicians only see device details through their jobs)
    'customers.view'        => [$A, $R],
    'customers.manage'      => [$A, $R],
    'customers.archive'     => [$A],
    'devices.view'          => [$A, $R],
    'devices.manage'        => [$A, $R],

    // Repair jobs
    'repairs.view'          => [$A, $R, $T],   // technicians: assigned jobs only (checked in controller)
    'repairs.view_all'      => [$A, $R],
    'repairs.create'        => [$A, $R],
    'repairs.edit'          => [$A, $R],
    'repairs.assign'        => [$A, $R],
    'repairs.status'        => [$A, $R, $T],   // which transitions are allowed is decided in RepairService
    'repairs.diagnose'      => [$A, $T],
    'repairs.notes'         => [$A, $R, $T],
    'repairs.override'      => [$A],           // e.g. start repair without an approved quotation

    // Quotations
    'quotations.view'       => [$A, $R],
    'quotations.manage'     => [$A, $R],

    // Parts used on repairs
    'parts.request'         => [$A, $T],
    'parts.issue'           => [$A, $R],       // approve a request and deduct stock
    'parts.return'          => [$A],

    // Technicians
    'technicians.view'      => [$A, $R],
    'technicians.manage'    => [$A],

    // Inventory, suppliers and purchases
    'inventory.view'        => [$A, $R, $T],
    'inventory.manage'      => [$A],
    'inventory.adjust'      => [$A],
    'inventory.cost'        => [$A],           // see purchase prices and stock valuation
    'inventory.movements'   => [$A, $R],       // stock ledger
    'suppliers.view'        => [$A],
    'suppliers.manage'      => [$A],
    'purchases.view'        => [$A],
    'purchases.manage'      => [$A],

    // Money
    'invoices.view'         => [$A, $R],
    'invoices.manage'       => [$A, $R],
    'invoices.discount'     => [$A],
    'invoices.void'         => [$A],
    'payments.view'         => [$A, $R],
    'payments.record'       => [$A, $R],
    'payments.reverse'      => [$A],

    // Collection of devices
    'collections.view'      => [$A, $R],
    'collections.manage'    => [$A, $R],
    'collections.override'  => [$A],

    // Reports
    'reports.view'          => [$A, $R],       // operational reports (repairs, customers, inventory levels)
    'reports.financial'     => [$A],           // revenue, outstanding, purchases, stock valuation

    // Administration
    'users.manage'          => [$A],
    'audit.view'            => [$A],
    'settings.manage'       => [$A],
    'backup.run'            => [$A],
];
