<?php
include 'db.php';

// Query to group by date and customer, then sum debit and credit
$query = "
    SELECT 
        DATE(CONVERT_TZ(t.date, '+00:00', '+06:00')) AS day,
        c.name,
        SUM(CASE WHEN t.type = 'credit' THEN t.amount ELSE 0 END) AS credit_amount,
        SUM(CASE WHEN t.type = 'debit' THEN t.amount ELSE 0 END) AS debit_amount
    FROM transactions t
    LEFT JOIN customers c ON t.customer_id = c.id
    WHERE t.date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY day, c.name
    ORDER BY day DESC, c.name ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Query Error: " . mysqli_error($conn));
}

$data_by_day = [];
while ($row = mysqli_fetch_assoc($result)) {
    $day = $row['day'];
    if (!isset($data_by_day[$day])) {
        $data_by_day[$day] = [];
    }
    $data_by_day[$day][] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>📅 Daily Transaction Summary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .credit { color: green; }
        .debit { color: red; }
        .group-header {
            background-color: #0d6efd;
            color: white;
            font-weight: bold;
        }
        .table-sm td, .table-sm th { padding: 0.5rem; }
    </style>
</head>
<body class="bg-light">
<div class="container my-5">
    <h3 class="text-center mb-4">📅 Daily Summary (Grouped by Customer)</h3>

    <div class="table-responsive shadow-sm rounded">
        <table class="table table-sm table-bordered table-hover bg-white">
            <thead class="table-dark">
                <tr>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>বিক্রি করলাম (Credit)</th>
                    <th>টাকা পেলাম (Debit)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $total_credit = $total_debit = 0;
                foreach ($data_by_day as $date => $entries):
                    $daily_credit = $daily_debit = 0;
                ?>
                <tr class="group-header">
                    <td colspan="4"><?= date('d M, Y', strtotime($date)) ?></td>
                </tr>

                <?php foreach ($entries as $row): 
                    $credit = $row['credit_amount'] > 0 ? number_format($row['credit_amount'], 2) : '';
                    $debit = $row['debit_amount'] > 0 ? number_format($row['debit_amount'], 2) : '';

                    $daily_credit += $row['credit_amount'];
                    $daily_debit += $row['debit_amount'];
                    $total_credit += $row['credit_amount'];
                    $total_debit += $row['debit_amount'];
                ?>
                    <tr>
                        <td><?= date('d M', strtotime($row['day'])) ?></td>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td class="credit"><?= $credit ? ' ' . $credit : '' ?></td>
                        <td class="debit"><?= $debit ? ' ' . $debit : '' ?></td>
                    </tr>
                <?php endforeach; ?>

                <tr class="table-light fw-bold">
                    <td colspan="2" class="text-end">Subtotal (<?= date('d M', strtotime($date)) ?>):</td>
                    <td class="credit"><?= number_format($daily_credit, 2) ?></td>
                    <td class="debit"><?= number_format($daily_debit, 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="table-success fw-bold">
                <tr>
                    <td colspan="2" class="text-end">Grand Total (30 Days)</td>
                    <td class="credit"><?= number_format($total_credit, 2) ?></td>
                    <td class="debit"><?= number_format($total_debit, 2) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
</body>
</html>
