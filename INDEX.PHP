<?php
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/auth.php";

function escapeHtml($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

$userCountResult = $conn->query("SELECT COUNT(*) AS total FROM StockUsers");
$needsSetup = (int) $userCountResult->fetch_assoc()["total"] === 0;
$showSignup = !$needsSetup && ($_GET["signup"] ?? "") === "1";
$currentUser = currentUser();
$searchValue = $_GET["search"] ?? "";
$search = is_string($searchValue) ? trim($searchValue) : "";
$editingItem = null;
$items = null;
$totalItems = 0;
$lowStockCount = 0;

if ($currentUser !== null) {
    $summaryResult = $conn->query(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(quantity <= reorder_level), 0) AS low_stock
         FROM StockItems"
    );
    $summary = $summaryResult->fetch_assoc();
    $totalItems = (int) $summary["total"];
    $lowStockCount = (int) $summary["low_stock"];

    $itemSql = "SELECT id, item_code, item_name, category, unit_price,
                       quantity, reorder_level
                FROM StockItems";
    if ($search !== "") {
        $itemSql .= " WHERE item_name LIKE ? OR item_code LIKE ?";
    }
    $itemSql .= " ORDER BY item_name ASC, id ASC";

    $itemStatement = $conn->prepare($itemSql);
    if ($search !== "") {
        $searchTerm = "%" . $search . "%";
        $itemStatement->bind_param("ss", $searchTerm, $searchTerm);
    }
    $itemStatement->execute();
    $items = $itemStatement->get_result();

    $editId = filter_var($_GET["edit"] ?? null, FILTER_VALIDATE_INT);
    if ($editId !== false && $editId !== null && $editId > 0) {
        $editStatement = $conn->prepare(
            "SELECT id, item_code, item_name, category, unit_price,
                    quantity, reorder_level
             FROM StockItems WHERE id = ?"
        );
        $editStatement->bind_param("i", $editId);
        $editStatement->execute();
        $editingItem = $editStatement->get_result()->fetch_assoc() ?: null;
        $editStatement->close();
    }
}

$messages = [
    "saved" => "Item saved successfully.",
    "updated" => "Item updated successfully.",
    "deleted" => "Item deleted successfully.",
    "staff-added" => "Staff account created successfully.",
    "invalid" => "Please check the item details and try again.",
    "duplicate" => "That item code is already in use.",
    "not-found" => "That item could not be found.",
    "owner-only" => "Only the owner can delete stock items.",
    "login-required" => "Please sign in to continue.",
    "login-failed" => "The user name or password was not correct.",
    "setup-closed" => "Owner setup has already been completed.",
    "setup-invalid" => "Choose a user name and a password of at least 12 characters. Passwords must match.",
    "signup-invalid" => "Choose a user name and a password of at least 12 characters. Passwords must match.",
    "signup-duplicate" => "That user name is already in use.",
    "staff-invalid" => "Choose a user name and a password of at least 12 characters.",
    "staff-duplicate" => "That user name is already in use.",
    "csrf" => "Your session expired. Please try again."
];
$noticeKey = $_GET["error"] ?? (($_GET["saved"] ?? "") === "1" ? "saved" : "");
$notice = $messages[$noticeKey] ?? "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f5f7fb">
    <title>Stock Manager | Tumaini Stationers</title>
    <link rel="stylesheet" href="STYLE.css">
</head>
<body class="dashboard-page">
<?php if ($currentUser === null): ?>
    <main class="auth-page">
        <section class="auth-card" aria-labelledby="auth-title">
            <a class="brand auth-brand" href="INDEX.PHP" aria-label="Stock Manager home">
                <span class="brand-mark">T</span>
                <span class="brand-name">Stock<span>Manager</span></span>
            </a>
            <p class="eyebrow">TUMAINI STATIONERS · ELDORET</p>
            <?php if ($notice !== ""): ?>
                <div class="form-notice <?= $noticeKey === "saved" ? "notice-success" : "notice-error" ?>" role="alert">
                    <?= escapeHtml($notice) ?>
                </div>
            <?php endif; ?>

            <?php if ($needsSetup): ?>
                <h1 id="auth-title">Set up the owner account</h1>
                <p class="auth-subtitle">Create the first owner login. This one-time setup is then disabled.</p>
                <form action="ACCOUNT.PHP" method="post" class="auth-form">
                    <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
                    <input type="hidden" name="action" value="setup">
                    <div class="form-field">
                        <label for="setup-username">Owner user name</label>
                        <input id="setup-username" name="username" type="text" minlength="3" maxlength="60" autocomplete="username" required autofocus>
                    </div>
                    <div class="form-field">
                        <label for="setup-password">Password</label>
                        <input id="setup-password" name="password" type="password" minlength="12" autocomplete="new-password" aria-describedby="password-help" required>
                        <small id="password-help">Use at least 12 characters.</small>
                    </div>
                    <div class="form-field">
                        <label for="setup-confirm">Confirm password</label>
                        <input id="setup-confirm" name="password_confirm" type="password" minlength="12" autocomplete="new-password" required>
                    </div>
                    <button class="button button-primary" type="submit">Create owner account</button>
                </form>
            <?php elseif ($showSignup): ?>
                <h1 id="auth-title">Create a staff account</h1>
                <p class="auth-subtitle">Sign up for staff access to manage stationery stock.</p>
                <form action="ACCOUNT.PHP" method="post" class="auth-form">
                    <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
                    <input type="hidden" name="action" value="signup">
                    <div class="form-field">
                        <label for="signup-username">User name</label>
                        <input id="signup-username" name="username" type="text" minlength="3" maxlength="60" autocomplete="username" required autofocus>
                    </div>
                    <div class="form-field">
                        <label for="signup-password">Password</label>
                        <input id="signup-password" name="password" type="password" minlength="12" autocomplete="new-password" aria-describedby="signup-password-help" required>
                        <small id="signup-password-help">Use at least 12 characters.</small>
                    </div>
                    <div class="form-field">
                        <label for="signup-confirm">Confirm password</label>
                        <input id="signup-confirm" name="password_confirm" type="password" minlength="12" autocomplete="new-password" required>
                    </div>
                    <button class="button button-primary" type="submit">Sign up</button>
                </form>
                <p class="auth-switch">Already have an account? <a href="INDEX.PHP">Log in</a></p>
            <?php else: ?>
                <h1 id="auth-title">Welcome back</h1>
                <p class="auth-subtitle">Sign in to manage stationery stock.</p>
                <form action="ACCOUNT.PHP" method="post" class="auth-form">
                    <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
                    <input type="hidden" name="action" value="login">
                    <div class="form-field">
                        <label for="username">User name</label>
                        <input id="username" name="username" type="text" maxlength="60" autocomplete="username" required autofocus>
                    </div>
                    <div class="form-field">
                        <label for="password">Password</label>
                        <input id="password" name="password" type="password" autocomplete="current-password" required>
                    </div>
                    <button class="button button-primary" type="submit">Login</button>
                </form>
                <p class="auth-switch">New here? <a href="INDEX.PHP?signup=1">Sign up</a></p>
            <?php endif; ?>
        </section>
    </main>
<?php else: ?>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="INDEX.PHP" aria-label="Stock Manager home">
                <span class="brand-mark">T</span>
                <span class="brand-name">Stock<span>Manager</span></span>
            </a>
            <p class="nav-caption">TUMAINI STATIONERS</p>
            <nav class="side-nav" aria-label="Main navigation">
                <a class="nav-link active" href="INDEX.PHP"><span class="nav-icon" aria-hidden="true">⌂</span> Stock overview</a>
                <a class="nav-link" href="REPORT.PHP?type=stock"><span class="nav-icon" aria-hidden="true">▤</span> Stock list report</a>
                <a class="nav-link" href="REPORT.PHP?type=reorder"><span class="nav-icon" aria-hidden="true">!</span> Reorder report<?= $lowStockCount > 0 ? " (" . $lowStockCount . ")" : "" ?></a>
                <a class="nav-link" href="#item-entry"><span class="nav-icon" aria-hidden="true">＋</span> Add item</a>
            </nav>
            <?php if ($currentUser["role"] === "owner"): ?>
                <section class="sidebar-help" aria-labelledby="staff-heading">
                    <h2 id="staff-heading">Add a staff login</h2>
                    <form action="ACCOUNT.PHP" method="post" class="staff-form">
                        <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
                        <input type="hidden" name="action" value="add-staff">
                        <label class="sr-only" for="staff-username">Staff user name</label>
                        <input id="staff-username" name="username" type="text" minlength="3" maxlength="60" placeholder="User name" required>
                        <label class="sr-only" for="staff-password">Staff password</label>
                        <input id="staff-password" name="password" type="password" minlength="12" placeholder="Password (12+ characters)" required>
                        <button class="button button-secondary" type="submit">Create staff account</button>
                    </form>
                </section>
            <?php endif; ?>
            <div class="sidebar-bottom">
                <div class="profile">
                    <span class="avatar"><?= $currentUser["role"] === "owner" ? "OW" : "ST" ?></span>
                    <span class="profile-copy"><strong><?= escapeHtml($currentUser["username"]) ?></strong><small><?= escapeHtml(ucfirst($currentUser["role"])) ?></small></span>
                    <form action="ACCOUNT.PHP" method="post">
                        <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
                        <input type="hidden" name="action" value="logout">
                        <button class="logout-button" type="submit">Sign out</button>
                    </form>
                </div>
            </div>
        </aside>

        <main class="main-content" id="overview">
            <header class="topbar">
                <div class="breadcrumb"><span>Stock Manager</span><span class="crumb-separator">/</span><strong>Stock overview</strong></div>
                <div class="topbar-actions"><span class="today-date"><?= date("D, M j, Y") ?></span></div>
            </header>

            <section class="page-heading">
                <div>
                    <p class="eyebrow">TUMAINI STATIONERS · ELDORET</p>
                    <h1>Stock overview</h1>
                    <p class="page-subtitle">See what is in stock and what needs re-ordering.</p>
                </div>
                <a class="button button-primary" href="REPORT.PHP?type=reorder">Print reorder list</a>
            </section>

            <?php if ($notice !== ""): ?>
                <div class="form-notice <?= in_array($noticeKey, ["saved", "updated", "deleted", "staff-added"], true) ? "notice-success" : "notice-error" ?>" role="status">
                    <?= escapeHtml($notice) ?>
                </div>
            <?php endif; ?>

            <?php if ($lowStockCount > 0): ?>
                <div class="reorder-alert" role="status">
                    <span class="alert-icon" aria-hidden="true">!</span>
                    <span><strong><?= number_format($lowStockCount) ?> item<?= $lowStockCount === 1 ? "" : "s" ?> need re-ordering.</strong> Quantity is at or below the reorder level.</span>
                    <a href="REPORT.PHP?type=reorder">View reorder list</a>
                </div>
            <?php else: ?>
                <div class="reorder-alert reorder-clear" role="status">
                    <span class="alert-icon" aria-hidden="true">✓</span>
                    <span><strong>No items need re-ordering.</strong> All recorded quantities are above their reorder levels.</span>
                </div>
            <?php endif; ?>

            <section class="stats-grid" aria-label="Stock statistics">
                <article class="stat-card stat-card-total">
                    <div class="stat-top"><span>Items in stock list</span><span class="stat-icon icon-blue" aria-hidden="true">▤</span></div>
                    <div class="stat-value"><?= number_format($totalItems) ?></div>
                    <div class="stat-note">All recorded stationery items</div>
                </article>
                <article class="stat-card">
                    <div class="stat-top"><span>Need re-ordering</span><span class="stat-icon icon-orange" aria-hidden="true">!</span></div>
                    <div class="stat-value"><?= number_format($lowStockCount) ?></div>
                    <div class="stat-note">Quantity ≤ reorder level</div>
                </article>
                <article class="stat-card">
                    <div class="stat-top"><span>Stock reports</span><span class="stat-icon icon-green" aria-hidden="true">▧</span></div>
                    <div class="stat-value">2</div>
                    <div class="stat-note"><a href="REPORT.PHP?type=stock">Stock list</a> · <a href="REPORT.PHP?type=reorder">Reorder list</a></div>
                </article>
            </section>

            <section class="employees-panel stock-entry-panel" id="item-entry">
                <div class="panel-heading">
                    <div>
                        <h2><?= $editingItem ? "Update stock item" : "Add a stock item" ?></h2>
                        <p>Enter item details; unit price is validated as a positive KES amount.</p>
                    </div>
                </div>
                <form action="SAVE.PHP" method="post" class="stock-form">
                    <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
                    <input type="hidden" name="action" value="<?= $editingItem ? "update" : "save" ?>">
                    <?php if ($editingItem): ?>
                        <input type="hidden" name="id" value="<?= (int) $editingItem["id"] ?>">
                    <?php endif; ?>
                    <div class="form-field">
                        <label for="item-code">Item code</label>
                        <input id="item-code" name="item_code" type="text" maxlength="40" value="<?= escapeHtml($editingItem["item_code"] ?? "") ?>" placeholder="e.g. PAPER-A4" required>
                    </div>
                    <div class="form-field">
                        <label for="item-name">Item name</label>
                        <input id="item-name" name="item_name" type="text" maxlength="150" value="<?= escapeHtml($editingItem["item_name"] ?? "") ?>" placeholder="e.g. A4 Paper Ream" required>
                    </div>
                    <div class="form-field">
                        <label for="category">Category</label>
                        <select id="category" name="category" required>
                            <option value="">Choose category</option>
                            <?php foreach (["Paper", "Writing", "Files", "Other"] as $category): ?>
                                <option value="<?= escapeHtml($category) ?>" <?= ($editingItem["category"] ?? "") === $category ? "selected" : "" ?>><?= escapeHtml($category) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="unit-price">Unit price (KES)</label>
                        <input id="unit-price" name="unit_price" type="number" min="0.01" max="99999999.99" step="0.01" inputmode="decimal" value="<?= escapeHtml($editingItem["unit_price"] ?? "") ?>" placeholder="0.00" required>
                    </div>
                    <div class="form-field">
                        <label for="quantity">Quantity in stock</label>
                        <input id="quantity" name="quantity" type="number" min="0" step="1" inputmode="numeric" value="<?= escapeHtml($editingItem["quantity"] ?? "") ?>" placeholder="0" required>
                    </div>
                    <div class="form-field">
                        <label for="reorder-level">Reorder level</label>
                        <input id="reorder-level" name="reorder_level" type="number" min="0" step="1" inputmode="numeric" value="<?= escapeHtml($editingItem["reorder_level"] ?? "") ?>" placeholder="0" required>
                    </div>
                    <div class="form-actions">
                        <button class="button button-primary" type="submit"><?= $editingItem ? "Update item" : "Save item" ?></button>
                        <?php if ($editingItem): ?>
                            <a class="button button-secondary" href="INDEX.PHP#item-entry">Clear</a>
                        <?php else: ?>
                            <button class="button button-secondary" type="reset">Clear</button>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="employees-panel" id="stock-items">
                <div class="panel-heading">
                    <div>
                        <h2>Stock items</h2>
                        <p>Search by part of an item name or item code.</p>
                    </div>
                    <form class="search-form" method="get" action="INDEX.PHP" role="search">
                        <label class="sr-only" for="stock-search">Search stock items</label>
                        <span class="search-icon" aria-hidden="true">⌕</span>
                        <input id="stock-search" type="search" name="search" value="<?= escapeHtml($search) ?>" placeholder="Search items...">
                        <?php if ($search !== ""): ?><a class="clear-search" href="INDEX.PHP#stock-items" aria-label="Clear search">×</a><?php endif; ?>
                    </form>
                </div>
                <div class="table-wrap">
                    <table class="employee-table stock-table">
                        <thead>
                        <tr>
                            <th>ITEM CODE</th><th>ITEM NAME</th><th>CATEGORY</th><th>UNIT PRICE</th><th>QTY IN STOCK</th><th>REORDER LEVEL</th><th>STATUS</th><th>ACTIONS</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if ($items->num_rows === 0): ?>
                            <tr><td class="empty-state" colspan="8">
                                <strong><?= $search === "" ? "No stock items yet" : "No matching items" ?></strong>
                                <span><?= $search === "" ? "Add your first item using the form above." : "Try another part of the name or item code." ?></span>
                            </td></tr>
                        <?php else: ?>
                            <?php while ($item = $items->fetch_assoc()): ?>
                                <?php $needsReorder = (int) $item["quantity"] <= (int) $item["reorder_level"]; ?>
                                <tr class="<?= $needsReorder ? "low-stock-row" : "" ?>">
                                    <td class="muted-cell"><?= escapeHtml($item["item_code"]) ?></td>
                                    <td><strong><?= escapeHtml($item["item_name"]) ?></strong></td>
                                    <td><span class="membership-badge"><?= escapeHtml($item["category"]) ?></span></td>
                                    <td class="muted-cell"><?= $item["unit_price"] === null ? "Not set" : "KES " . number_format((float) $item["unit_price"], 2) ?></td>
                                    <td><?= number_format((int) $item["quantity"]) ?></td>
                                    <td><?= number_format((int) $item["reorder_level"]) ?></td>
                                    <td><span class="stock-status <?= $needsReorder ? "stock-status-low" : "stock-status-ok" ?>"><?= $needsReorder ? "Re-order" : "In stock" ?></span></td>
                                    <td class="row-actions">
                                        <a class="small-action" href="INDEX.PHP?edit=<?= (int) $item["id"] ?>#item-entry">Edit</a>
                                        <?php if ($currentUser["role"] === "owner"): ?>
                                            <form action="SAVE.PHP" method="post" onsubmit="return confirm('Delete this stock item? This cannot be undone.');">
                                                <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int) $item["id"] ?>">
                                                <button class="small-action small-action-delete" type="submit">Delete</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <footer class="table-footer">
                    <span>Showing <strong><?= number_format($items->num_rows) ?></strong> item<?= $items->num_rows === 1 ? "" : "s" ?><?= $search !== "" ? " matching “" . escapeHtml($search) . "”" : "" ?></span>
                    <a href="REPORT.PHP?type=stock">Open printable stock report</a>
                </footer>
            </section>
            <footer class="page-footer">© <?= date("Y") ?> Tumaini Stationers <span>·</span> Stock Manager</footer>
        </main>
    </div>
<?php endif; ?>
</body>
</html>
<?php
if (isset($itemStatement)) {
    $itemStatement->close();
}
$conn->close();
?>
