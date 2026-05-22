<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function dashboard_data(): array
{
    $data = dashboard_default_data();

    try {
        $pdo = db();

        $data['stats'] = [
            'active_members' => (int) dashboard_scalar($pdo, "SELECT COUNT(*) FROM members WHERE status = 'active'"),
            'total_savings' => (float) dashboard_scalar(
                $pdo,
                "SELECT COALESCE(SUM(CASE WHEN transaction_type = 'deposit' THEN amount ELSE -amount END), 0) FROM savings"
            ),
            'total_loans' => (float) dashboard_scalar(
                $pdo,
                "SELECT COALESCE(SUM(remaining_amount), 0) FROM loans WHERE status IN ('approved', 'ongoing')"
            ),
            'today_sales' => (float) dashboard_scalar(
                $pdo,
                'SELECT COALESCE(SUM(total_amount), 0) FROM kasir_transactions WHERE DATE(transaction_date) = CURDATE()'
            ),
        ];

        $data['low_stock_products'] = (int) dashboard_scalar(
            $pdo,
            "SELECT COUNT(*) FROM products WHERE status = 'active' AND stock <= minimum_stock"
        );

        $data['pending_loans'] = (int) dashboard_scalar($pdo, "SELECT COUNT(*) FROM loans WHERE status = 'pending'");
        $data['featured_products'] = (int) dashboard_scalar(
            $pdo,
            "SELECT COUNT(*) FROM products WHERE status = 'active' AND is_featured = 1"
        );
        $data['inventory_alerts'] = (int) dashboard_scalar(
            $pdo,
            'SELECT COUNT(*) FROM inventory_items WHERE stock <= minimum_stock'
        );

        $data['activities'] = dashboard_activities($pdo);
        $data['chart'] = dashboard_chart($pdo);
    } catch (Throwable $exception) {
        $data['database_error'] = 'Dashboard belum bisa membaca database. Pastikan MySQL aktif dan file SQL tahap 2 sudah di-import.';
    }

    return $data;
}

function dashboard_default_data(): array
{
    return [
        'stats' => [
            'active_members' => 0,
            'total_savings' => 0,
            'total_loans' => 0,
            'today_sales' => 0,
        ],
        'pending_loans' => 0,
        'low_stock_products' => 0,
        'featured_products' => 0,
        'inventory_alerts' => 0,
        'activities' => [],
        'chart' => dashboard_empty_chart(),
        'database_error' => null,
    ];
}

function dashboard_empty_chart(): array
{
    $labels = [];
    $savings = [];
    $sales = [];

    for ($i = 6; $i >= 0; $i--) {
        $date = new DateTime("-{$i} days");
        $labels[] = $date->format('d M');
        $savings[] = 0;
        $sales[] = 0;
    }

    return [
        'labels' => $labels,
        'savings' => $savings,
        'sales' => $sales,
    ];
}

function dashboard_scalar(PDO $pdo, string $query): mixed
{
    return $pdo->query($query)->fetchColumn();
}

function dashboard_activities(PDO $pdo): array
{
    $activities = [];

    $queries = [
        [
            'module' => 'Anggota',
            'status' => 'Aktif',
            'sql' => "SELECT created_at AS activity_time, CONCAT('Anggota baru: ', name) AS description
                      FROM members
                      ORDER BY created_at DESC
                      LIMIT 5",
        ],
        [
            'module' => 'Simpanan',
            'status' => 'Tercatat',
            'sql' => "SELECT created_at AS activity_time, CONCAT('Simpanan ', saving_type, ' sebesar ', amount) AS description
                      FROM savings
                      ORDER BY created_at DESC
                      LIMIT 5",
        ],
        [
            'module' => 'Pinjaman',
            'status' => 'Diproses',
            'sql' => "SELECT created_at AS activity_time, CONCAT('Pinjaman ', loan_code, ' status ', status) AS description
                      FROM loans
                      ORDER BY created_at DESC
                      LIMIT 5",
        ],
        [
            'module' => 'Kasir',
            'status' => 'Selesai',
            'sql' => "SELECT created_at AS activity_time, CONCAT('Transaksi kasir ', transaction_code) AS description
                      FROM kasir_transactions
                      ORDER BY created_at DESC
                      LIMIT 5",
        ],
    ];

    foreach ($queries as $query) {
        $statement = $pdo->query($query['sql']);

        foreach ($statement->fetchAll() as $row) {
            $activities[] = [
                'time' => $row['activity_time'],
                'module' => $query['module'],
                'description' => $row['description'],
                'status' => $query['status'],
            ];
        }
    }

    usort($activities, static fn (array $a, array $b): int => strcmp($b['time'], $a['time']));

    return array_slice($activities, 0, 8);
}

function dashboard_chart(PDO $pdo): array
{
    $labels = [];
    $savings = [];
    $sales = [];

    for ($i = 6; $i >= 0; $i--) {
        $date = new DateTime("-{$i} days");
        $key = $date->format('Y-m-d');
        $labels[$key] = $date->format('d M');
        $savings[$key] = 0.0;
        $sales[$key] = 0.0;
    }

    $savingStatement = $pdo->query(
        "SELECT transaction_date, COALESCE(SUM(amount), 0) AS total
         FROM savings
         WHERE transaction_type = 'deposit'
             AND transaction_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
         GROUP BY transaction_date"
    );

    foreach ($savingStatement->fetchAll() as $row) {
        if (array_key_exists($row['transaction_date'], $savings)) {
            $savings[$row['transaction_date']] = (float) $row['total'];
        }
    }

    $salesStatement = $pdo->query(
        "SELECT DATE(transaction_date) AS transaction_day, COALESCE(SUM(total_amount), 0) AS total
         FROM kasir_transactions
         WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
         GROUP BY DATE(transaction_date)"
    );

    foreach ($salesStatement->fetchAll() as $row) {
        if (array_key_exists($row['transaction_day'], $sales)) {
            $sales[$row['transaction_day']] = (float) $row['total'];
        }
    }

    return [
        'labels' => array_values($labels),
        'savings' => array_values($savings),
        'sales' => array_values($sales),
    ];
}
