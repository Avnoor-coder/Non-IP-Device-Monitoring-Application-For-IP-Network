<?php
// Include your DB connection file (adjust path as needed)
include 'db_connect.php';

// Handle filter
$where = '';
if (isset($_GET['filter'])) {
    $filter = $_GET['filter'];
    if ($filter === '1day') {
        $where = "WHERE scanned_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)";
    } elseif ($filter === '2days') {
        $where = "WHERE scanned_at >= DATE_SUB(NOW(), INTERVAL 2 DAY)";
    } elseif ($filter === '3days') {
        $where = "WHERE scanned_at >= DATE_SUB(NOW(), INTERVAL 3 DAY)";
    } elseif ($filter === 'week') {
        $where = "WHERE scanned_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    } elseif ($filter === '30days') {
        $where = "WHERE scanned_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
    } elseif ($filter === 'month') {
        $where = "WHERE scanned_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
    } elseif ($filter === 'custom' && isset($_GET['from'], $_GET['to'])) {
        $from = $_GET['from'];
        $to = $_GET['to'];
        // If the user leaves out the time, add default times
        if (strlen($from) === 10) $from .= 'T00:00';
        if (strlen($to) === 10) $to .= 'T23:59';
        // Convert to MySQL datetime format
        $from_mysql = str_replace('T', ' ', $conn->real_escape_string($from)) . ':00';
        $to_mysql = str_replace('T', ' ', $conn->real_escape_string($to)) . ':59';
        $where = "WHERE scanned_at BETWEEN '" . $from_mysql . "' AND '" . $to_mysql . "'";
    }
}

$sql = "SELECT * FROM command_logs $where ORDER BY scanned_at DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cisco Command Logs GUI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8fafc; }
        .container { margin-top: 40px; }
        .table thead { background: #0d6efd; color: #fff; }
        .filter-card { box-shadow: 0 2px 8px rgba(0,0,0,0.07); }
    </style>
</head>
<body>
<div class="container">
    <div class="card mb-4 filter-card">
        <div class="card-body">
            <form class="row g-3 align-items-end" id="filterForm" method="get">
                <div class="col-auto">
                    <label class="form-label">Show:</label>
                    <select class="form-select" name="filter" id="filterSelect" required>
                        <option value="week">Last 7 Days</option>
                        <option value="1day">Last 1 Day</option>
                        <option value="2days">Last 2 Days</option>
                        <option value="3days">Last 3 Days</option>
                        <option value="30days">Last 30 Days</option>
                        <option value="month">Last Month</option>
                        <option value="custom">Custom Range</option>
                    </select>
                </div>
                <div class="col-auto d-none" id="customRangeFields">
                    <label class="form-label">From:</label>
                    <input type="datetime-local" class="form-control" name="from" id="fromDate">
                </div>
                <div class="col-auto d-none" id="customRangeFields2">
                    <label class="form-label">To:</label>
                    <input type="datetime-local" class="form-control" name="to" id="toDate">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">Apply</button>
                </div>
                <div class="col-auto">
                    <a href="status.php" target="_Blank" class="btn btn-success">Status</a>
                </div>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">Cisco Command Logs</h4>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>IOS Software</th>
                            <th>Uptime</th>
                            <th>Interface</th>
                            <th>IP Address</th>
                            <th>Protocol</th>
                            <th>Scanned At</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['id']) ?></td>
                            <td><?= htmlspecialchars($row['ios_software']) ?></td>
                            <td><?= htmlspecialchars($row['uptime']) ?></td>
                            <td><?= htmlspecialchars($row['interface_name']) ?></td>
                            <td><?= htmlspecialchars($row['ip_address']) ?></td>
                            <td><?= htmlspecialchars($row['protocol']) ?></td>
                            <td><?= htmlspecialchars($row['scanned_at']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center">No data found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const filterSelect = document.getElementById('filterSelect');
    const customRangeFields = document.getElementById('customRangeFields');
    const customRangeFields2 = document.getElementById('customRangeFields2');
    filterSelect.addEventListener('change', function() {
        if (this.value === 'custom') {
            customRangeFields.classList.remove('d-none');
            customRangeFields2.classList.remove('d-none');
            document.getElementById('fromDate').required = true;
            document.getElementById('toDate').required = true;
        } else {
            customRangeFields.classList.add('d-none');
            customRangeFields2.classList.add('d-none');
            document.getElementById('fromDate').required = false;
            document.getElementById('toDate').required = false;
        }
    });
    // Set default filter from URL
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('filter')) {
        filterSelect.value = urlParams.get('filter');
        if (filterSelect.value === 'custom') {
            customRangeFields.classList.remove('d-none');
            customRangeFields2.classList.remove('d-none');
            document.getElementById('fromDate').value = urlParams.get('from') || '';
            document.getElementById('toDate').value = urlParams.get('to') || '';
        }
    }
</script>
</body>
</html>
<?php $conn->close(); ?>