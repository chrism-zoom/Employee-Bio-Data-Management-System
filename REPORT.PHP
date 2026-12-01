<?php
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/auth.php";
requireLogin();

$reportType = $_GET["type"] ?? "";
if ($reportType !== "stock" && $reportType !== "reorder") {
    http_response_code(400);
    exit("Unknown report type.");
}

$isReorderReport = $reportType === "reorder";
$title = $isReorderReport ? "Low-Stock Reorder Report" : "Stock List Report";
$sql = "SELECT item_code, item_name, category, unit_price, quantity, reorder_level
        FROM StockItems";
if ($isReorderReport) {
    $sql .= " WHERE quantity <= reorder_level";
}
$sql .= " ORDER BY item_name ASC, id ASC";
$result = $conn->query($sql);

function reportEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= reportEscape($title) ?> | Tumaini Stationers</title>
    <link rel="stylesheet" href="STYLE.css">
</head>
<body class="report-page">
<main class="report-sheet">
    <header class="report-header">
        <div>
            <p class="eyebrow">TUMAINI STATIONERS · ELDORET</p>
            <h1><?= reportEscape($title) ?></h1>
            <p>Report date: <strong><?= date("F j, Y") ?></strong></p>
        </div>
        <div class="report-actions">
            <a class="button button-secondary" href="INDEX.PHP">Back to stock</a>
            <button class="button button-primary" type="button" onclick="window.print()">Print report</button>
        </div>
    </header>

    <?php if ($isReorderReport): ?>
        <p class="report-description">Only items with quantity in stock equal to or below the reorder level are listed.</p>
    <?php else: ?>
        <p class="report-description">Current inventory across all stationery categories.</p>
    <?php endif; ?>

    <div class="report-count">
        Items listed: <strong><?= number_format($result->num_rows) ?></strong>
    </div>
    <div class="table-wrap">
        <table class="report-table">
            <thead>
            <tr>
                <th scope="col">ITEM CODE</th>
                <th scope="col">ITEM NAME</th>
                <th scope="col">CATEGORY</th>
                <?php if (!$isReorderReport): ?><th scope="col">UNIT PRICE</th><?php endif; ?>
                <th scope="col">QTY IN STOCK</th>
                <th scope="col">REORDER LEVEL</th>
                <?php if (!$isReorderReport): ?><th scope="col">STATUS</th><?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php if ($result->num_rows === 0): ?>
                <tr>
                    <td class="empty-state" colspan="<?= $isReorderReport ? 5 : 7 ?>">
                        <?= $isReorderReport ? "No items currently need re-ordering." : "No stock items have been recorded." ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php while ($item = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= reportEscape($item["item_code"]) ?></td>
                        <td><strong><?= reportEscape($item["item_name"]) ?></strong></td>
                        <td><?= reportEscape($item["category"]) ?></td>
                        <?php if (!$isReorderReport): ?>
                            <td><?= $item["unit_price"] === null ? "Not set" : "KES " . number_format((float) $item["unit_price"], 2) ?></td>
                        <?php endif; ?>
                        <td><?= number_format((int) $item["quantity"]) ?></td>
                        <td><?= number_format((int) $item["reorder_level"]) ?></td>
                        <?php if (!$isReorderReport): ?>
                            <td><span class="stock-status <?= (int) $item["quantity"] <= (int) $item["reorder_level"] ? "stock-status-low" : "stock-status-ok" ?>">
                                <?= (int) $item["quantity"] <= (int) $item["reorder_level"] ? "Re-order" : "In stock" ?>
                            </span></td>
                        <?php endif; ?>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($isReorderReport): ?>
        <p class="report-footnote">Confirm the required order quantity with your supplier; the reorder level is a minimum-stock alert, not an order quantity.</p>
    <?php endif; ?>
    <footer class="report-footer">Tumaini Stationers · Stock Manager</footer>
</main>
</body>
</html>
<?php
$result->free();
$conn->close();
?>
