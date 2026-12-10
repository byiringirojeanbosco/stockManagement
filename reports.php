<?php
session_start();
include 'database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$startDate = isset($_POST['start_date']) ? trim($_POST['start_date']) : date('Y-m-d', strtotime('-7 days'));
$endDate = isset($_POST['end_date']) ? trim($_POST['end_date']) : date('Y-m-d');

$error = '';
$generated = false;
$rows = array();
$periodTotalSpent = 0;
$periodInCount = 0;
$periodOutCount = 0;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sObj = DateTime::createFromFormat('Y-m-d', $startDate);
    $eObj = DateTime::createFromFormat('Y-m-d', $endDate);
    $sOk = $sObj && $sObj->format('Y-m-d') === $startDate;
    $eOk = $eObj && $eObj->format('Y-m-d') === $endDate;

    if (!$sOk || !$eOk) {
        $error = 'Please provide both a valid start date and end date.';
    } elseif ($startDate > $endDate) {
        $error = 'The start date must be on or before the end date.';
    } else {
        $generated = true;
        $safeStart = mysqli_real_escape_string($conn, $startDate);
        $safeEnd = mysqli_real_escape_string($conn, $endDate);

        $inMap = array();
        $sql = "SELECT Product_Id, SUM(Quantity) AS qty, SUM(Total_Price) AS spent
                  FROM stock_in
                 WHERE Date BETWEEN '$safeStart' AND '$safeEnd'
                 GROUP BY Product_Id";
        $result = mysqli_query($conn, $sql);
        while ($r = mysqli_fetch_assoc($result)) {
            $inMap[$r['Product_Id']] = array('qty' => $r['qty'], 'spent' => $r['spent']);
        }

        $outMap = array();
        $sql = "SELECT Product_Id, SUM(Quantity) AS qty
                  FROM stock_out
                 WHERE Date BETWEEN '$safeStart' AND '$safeEnd'
                 GROUP BY Product_Id";
        $result = mysqli_query($conn, $sql);
        while ($r = mysqli_fetch_assoc($result)) {
            $outMap[$r['Product_Id']] = $r['qty'];
        }

        $allIn = array();
        $result = mysqli_query($conn, "SELECT Product_Id, SUM(Quantity) AS qty FROM stock_in GROUP BY Product_Id");
        while ($r = mysqli_fetch_assoc($result)) {
            $allIn[$r['Product_Id']] = $r['qty'];
        }

        $allOut = array();
        $result = mysqli_query($conn, "SELECT Product_Id, SUM(Quantity) AS qty FROM stock_out GROUP BY Product_Id");
        while ($r = mysqli_fetch_assoc($result)) {
            $allOut[$r['Product_Id']] = $r['qty'];
        }

        $periodInCount = mysqli_fetch_row(mysqli_query($conn,
            "SELECT COUNT(*) FROM stock_in WHERE Date BETWEEN '$safeStart' AND '$safeEnd'"))[0];
        $periodOutCount = mysqli_fetch_row(mysqli_query($conn,
            "SELECT COUNT(*) FROM stock_out WHERE Date BETWEEN '$safeStart' AND '$safeEnd'"))[0];

        $result = mysqli_query($conn, "SELECT ProductId, Product_Name FROM products ORDER BY Product_Name");
        while ($p = mysqli_fetch_assoc($result)) {
            $pid = $p['ProductId'];

            if (isset($inMap[$pid])) {
                $periodIn = $inMap[$pid]['qty'];
                $periodSpent = $inMap[$pid]['spent'];
            } else {
                $periodIn = 0;
                $periodSpent = 0;
            }

            if (isset($outMap[$pid])) {
                $periodOut = $outMap[$pid];
            } else {
                $periodOut = 0;
            }

            $allInQty = isset($allIn[$pid]) ? $allIn[$pid] : 0;
            $allOutQty = isset($allOut[$pid]) ? $allOut[$pid] : 0;
            $available = $allInQty - $allOutQty;

            $periodTotalSpent += $periodSpent;

            $rows[] = array(
                'name' => $p['Product_Name'],
                'period_in' => $periodIn,
                'period_out' => $periodOut,
                'available' => $available,
                'period_spent' => $periodSpent,
            );
        }
    }
}

$pageTitle = 'Reports';
$currentPage = 'reports';
include 'header.php';
include 'sidebar.php';
?>
<main class="content">
    <h1 class="page-title">Stock &amp; Expenditure Report</h1>
    <p class="page-subtitle">Generate a report for a selected period.</p>

    <?php if ($error != '') { ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php } ?>

    <div class="panel no-print">
        <h2 class="panel-title">Select Period</h2>
        <form method="post" action="reports.php">
            <div class="form-row">
                <div class="form-group">
                    <label for="start_date">Start Date *</label>
                    <input class="form-control" type="date" id="start_date" name="start_date"
                           value="<?php echo htmlspecialchars($startDate); ?>" required>
                </div>
                <div class="form-group">
                    <label for="end_date">End Date *</label>
                    <input class="form-control" type="date" id="end_date" name="end_date"
                           value="<?php echo htmlspecialchars($endDate); ?>" required>
                </div>
                <div class="form-group" style="flex:0 0 auto; display:flex; align-items:flex-end;">
                    <button class="btn" type="submit">Generate Report</button>
                </div>
            </div>
        </form>
    </div>

    <?php if ($generated) { ?>
        <?php if ($periodInCount == 0 && $periodOutCount == 0) { ?>
            <div class="panel">
                <div class="alert alert-info" style="margin:0;">
                    No stock-in or stock-out records were found between
                    <?php echo htmlspecialchars($startDate); ?> and <?php echo htmlspecialchars($endDate); ?>.
                </div>
            </div>
        <?php } else { ?>
            <div class="print-title">
                <h1 style="color:#14532b;">Ecole Primaire Saint Marc</h1>
                <p>Stock &amp; Expenditure Report</p>
                <p>Period: <?php echo htmlspecialchars($startDate); ?> to <?php echo htmlspecialchars($endDate); ?></p>
                <p>Generated: <?php echo date('Y-m-d H:i'); ?></p>
            </div>

            <div class="panel">
                <div class="no-print" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                    <h2 class="panel-title" style="margin:0; border:none; padding:0;">Report Results</h2>
                    <button class="btn btn-secondary" type="button" onclick="window.print();">Print Report</button>
                </div>

                <div class="report-meta">
                    <span><strong>Period:</strong> <?php echo htmlspecialchars($startDate); ?> to <?php echo htmlspecialchars($endDate); ?></span>
                    <span><strong>Products:</strong> <?php echo count($rows); ?></span>
                    <span><strong>Stock-In records:</strong> <?php echo $periodInCount; ?></span>
                    <span><strong>Stock-Out records:</strong> <?php echo $periodOutCount; ?></span>
                </div>

                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th class="text-right">Stock in</th>
                                <th class="text-right">Stock out</th>
                                <th class="text-right">Available Stock</th>
                                <th class="text-right">Money Spent </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $row) { ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                                    <td class="text-right"><?php echo number_format($row['period_in'], 2); ?></td>
                                    <td class="text-right"><?php echo number_format($row['period_out'], 2); ?></td>
                                    <td class="text-right"><?php echo number_format($row['available'], 2); ?></td>
                                    <td class="text-right"><?php echo number_format($row['period_spent'], 2); ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="report-total">
                    Total  (<?php echo htmlspecialchars($startDate); ?> to <?php echo htmlspecialchars($endDate); ?>):
                    <?php echo number_format($periodTotalSpent, 2); ?> RWF
                </div>
            </div>
        <?php } ?>
    <?php } ?>
</main>
</div>
</body>
</html>