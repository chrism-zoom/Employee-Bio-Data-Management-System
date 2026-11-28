<?php
require_once __DIR__ . "/db.php";

$search = trim($_GET["search"] ?? "");

$summaryResult = $conn->query(
    "SELECT
        COUNT(*) AS total,
        COALESCE(SUM(gender = 'Male'), 0) AS male,
        COALESCE(SUM(gender = 'Female'), 0) AS female,
        COALESCE(SUM(membership_duration = '5 Years'), 0) AS five_year
     FROM EmployeeTable"
);
$summary = $summaryResult->fetch_assoc();

$employeeSql = "SELECT id, first_name, last_name, email, phone_number,
                       gender, membership_duration, created_at
                FROM EmployeeTable";
if ($search !== "") {
    $employeeSql .= " WHERE first_name LIKE ? OR last_name LIKE ?
                      OR email LIKE ? OR phone_number LIKE ?";
}
$employeeSql .= " ORDER BY created_at DESC, id DESC LIMIT 100";

$employeeStatement = $conn->prepare($employeeSql);
if ($search !== "") {
    $searchTerm = "%" . $search . "%";
    $employeeStatement->bind_param(
        "ssss",
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm
    );
}
$employeeStatement->execute();
$employees = $employeeStatement->get_result();

function escapeHtml($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f5f7fb">
    <title>Dashboard | BioData</title>
    <link rel="stylesheet" href="STYLE.css">
</head>
<body class="dashboard-page">
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="INDEX.PHP" aria-label="BioData home">
            <span class="brand-mark">B</span>
            <span class="brand-name">bio<span>data</span></span>
        </a>

        <p class="nav-caption">WORKSPACE</p>
        <nav class="side-nav" aria-label="Main navigation">
            <a class="nav-link active" href="#overview">
                <span class="nav-icon" aria-hidden="true">⌂</span> Dashboard
            </a>
            <a class="nav-link" href="#employees">
                <span class="nav-icon" aria-hidden="true">▤</span> Employees
            </a>
            <button class="nav-link nav-button" type="button" data-open-dialog>
                <span class="nav-icon" aria-hidden="true">＋</span> Add employee
            </button>
        </nav>

        <div class="sidebar-bottom">
            <div class="help-card">
                <span class="help-icon" aria-hidden="true">i</span>
                <strong>Manage your team</strong>
                <p>Keep employee information organized in one place.</p>
            </div>
            <div class="profile">
                <span class="avatar">AD</span>
                <span class="profile-copy"><strong>Administrator</strong><small>Workspace</small></span>
                <span class="profile-menu" aria-hidden="true">···</span>
            </div>
        </div>
    </aside>

    <main class="main-content" id="overview">
        <header class="topbar">
            <div class="breadcrumb"><span>Workspace</span><span class="crumb-separator">/</span><strong>Dashboard</strong></div>
            <div class="topbar-actions">
                <span class="today-date"><?= date("D, M j, Y") ?></span>
                <span class="top-avatar" title="Administrator">AD</span>
            </div>
        </header>

        <section class="page-heading">
            <div>
                <p class="eyebrow">EMPLOYEE MANAGEMENT</p>
                <h1>Good day, Administrator <span class="wave" aria-hidden="true">✦</span></h1>
                <p class="page-subtitle">Here’s what’s happening with your team today.</p>
            </div>
            <button class="button button-primary" type="button" data-open-dialog>
                <span aria-hidden="true">＋</span> Add employee
            </button>
        </section>

        <?php if (($_GET["saved"] ?? "") === "1"): ?>
            <div class="success-notice" role="status">
                <span class="success-check" aria-hidden="true">✓</span>
                Employee record added successfully.
            </div>
        <?php endif; ?>

        <section class="stats-grid" aria-label="Employee statistics">
            <article class="stat-card stat-card-total">
                <div class="stat-top"><span>Total employees</span><span class="stat-icon icon-blue" aria-hidden="true">▤</span></div>
                <div class="stat-value"><?= number_format((int) $summary["total"]) ?></div>
                <div class="stat-note"><span class="note-dot blue-dot"></span> In your employee records</div>
            </article>
            <article class="stat-card">
                <div class="stat-top"><span>Male employees</span><span class="stat-icon icon-violet" aria-hidden="true">♙</span></div>
                <div class="stat-value"><?= number_format((int) $summary["male"]) ?></div>
                <div class="stat-note"><span class="note-dot violet-dot"></span> <?= (int) $summary["total"] > 0 ? number_format(((int) $summary["male"] / (int) $summary["total"]) * 100, 1) : "0" ?>% of your team</div>
            </article>
            <article class="stat-card">
                <div class="stat-top"><span>Female employees</span><span class="stat-icon icon-orange" aria-hidden="true">♙</span></div>
                <div class="stat-value"><?= number_format((int) $summary["female"]) ?></div>
                <div class="stat-note"><span class="note-dot orange-dot"></span> <?= (int) $summary["total"] > 0 ? number_format(((int) $summary["female"] / (int) $summary["total"]) * 100, 1) : "0" ?>% of your team</div>
            </article>
            <article class="stat-card">
                <div class="stat-top"><span>5-year members</span><span class="stat-icon icon-green" aria-hidden="true">✦</span></div>
                <div class="stat-value"><?= number_format((int) $summary["five_year"]) ?></div>
                <div class="stat-note"><span class="note-dot green-dot"></span> Long-term membership</div>
            </article>
        </section>

        <section class="employees-panel" id="employees">
            <div class="panel-heading">
                <div>
                    <h2>Employee directory</h2>
                    <p>Browse and search employee bio-data.</p>
                </div>
                <form class="search-form" method="get" action="INDEX.PHP" role="search">
                    <label class="sr-only" for="employee-search">Search employees</label>
                    <span class="search-icon" aria-hidden="true">⌕</span>
                    <input id="employee-search" type="search" name="search" value="<?= escapeHtml($search) ?>" placeholder="Search employees...">
                    <?php if ($search !== ""): ?>
                        <a class="clear-search" href="INDEX.PHP" aria-label="Clear search">×</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="table-wrap">
                <table class="employee-table">
                    <thead>
                    <tr>
                        <th>EMPLOYEE</th>
                        <th>PHONE NUMBER</th>
                        <th>GENDER</th>
                        <th>MEMBERSHIP</th>
                        <th>DATE ADDED</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($employees->num_rows === 0): ?>
                        <tr>
                            <td class="empty-state" colspan="5">
                                <span class="empty-icon" aria-hidden="true">▤</span>
                                <strong><?= $search === "" ? "No employees yet" : "No employees found" ?></strong>
                                <span><?= $search === "" ? "Add your first employee to get started." : "Try searching by another name, email or phone." ?></span>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php while ($employee = $employees->fetch_assoc()): ?>
                            <?php
                            $fullName = $employee["first_name"] . " " . $employee["last_name"];
                            $initials = strtoupper(
                                substr($employee["first_name"], 0, 1) .
                                substr($employee["last_name"], 0, 1)
                            );
                            ?>
                            <tr>
                                <td>
                                    <div class="employee-cell">
                                        <span class="employee-avatar"><?= escapeHtml($initials) ?></span>
                                        <span class="employee-copy">
                                            <strong><?= escapeHtml($fullName) ?></strong>
                                            <small><?= escapeHtml($employee["email"]) ?></small>
                                        </span>
                                    </div>
                                </td>
                                <td class="muted-cell"><?= escapeHtml($employee["phone_number"]) ?></td>
                                <td><span class="gender-badge <?= strtolower(escapeHtml($employee["gender"])) ?>"><?= escapeHtml($employee["gender"]) ?></span></td>
                                <td><span class="membership-badge"><?= escapeHtml($employee["membership_duration"]) ?></span></td>
                                <td class="muted-cell"><?= date("M j, Y", strtotime($employee["created_at"])) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <footer class="table-footer">
                <span>Showing <strong><?= number_format($employees->num_rows) ?></strong><?= $employees->num_rows === 100 ? " latest" : "" ?> employee<?= $employees->num_rows === 1 ? "" : "s" ?><?= $search !== "" ? " matching “" . escapeHtml($search) . "”" : "" ?></span>
                <span class="secure-note"><span class="secure-dot"></span> Employee records</span>
            </footer>
        </section>

        <footer class="page-footer">© <?= date("Y") ?> BioData <span>·</span> Employee information management</footer>
    </main>
</div>

<dialog class="employee-dialog" id="add-employee-dialog" aria-labelledby="dialog-title">
    <div class="dialog-heading">
        <div>
            <p class="eyebrow">NEW RECORD</p>
            <h2 id="dialog-title">Add employee</h2>
            <p>Fill in the details to add someone to your directory.</p>
        </div>
        <button class="dialog-close" type="button" data-close-dialog aria-label="Close dialog">×</button>
    </div>
    <form action="SAVE.PHP" method="post" class="employee-form">
        <div class="form-grid">
            <div class="form-field">
                <label for="first-name">First name</label>
                <input id="first-name" type="text" name="first_name" autocomplete="given-name" placeholder="e.g. Amina" required>
            </div>
            <div class="form-field">
                <label for="last-name">Last name</label>
                <input id="last-name" type="text" name="last_name" autocomplete="family-name" placeholder="e.g. Otieno" required>
            </div>
            <div class="form-field form-field-wide">
                <label for="address">Address</label>
                <input id="address" type="text" name="address" autocomplete="street-address" placeholder="Residential address" required>
            </div>
            <div class="form-field">
                <label for="email">Email address</label>
                <input id="email" type="email" name="email" autocomplete="email" placeholder="name@example.com" required>
            </div>
            <div class="form-field">
                <label for="phone-number">Phone number</label>
                <input id="phone-number" type="tel" name="phone_number" autocomplete="tel" pattern="07[0-9]{8}" title="Enter a 10-digit number starting with 07" placeholder="0712345678" required>
            </div>
            <fieldset class="form-field form-field-wide gender-field">
                <legend>Gender</legend>
                <label class="radio-option"><input type="radio" name="gender" value="Female" required> Female</label>
                <label class="radio-option"><input type="radio" name="gender" value="Male" required> Male</label>
            </fieldset>
            <div class="form-field form-field-wide">
                <label for="membership-duration">Membership duration</label>
                <select id="membership-duration" name="membership_duration" required>
                    <option value="">Select a duration</option>
                    <option value="1 Year">1 Year</option>
                    <option value="3 Years">3 Years</option>
                    <option value="5 Years">5 Years</option>
                </select>
            </div>
        </div>
        <div class="dialog-actions">
            <button class="button button-secondary" type="button" data-close-dialog>Cancel</button>
            <button class="button button-primary" type="submit" name="submit">Save employee</button>
        </div>
    </form>
</dialog>
<script>
    const employeeDialog = document.getElementById("add-employee-dialog");
    document.querySelectorAll("[data-open-dialog]").forEach((button) => {
        button.addEventListener("click", () => employeeDialog.showModal());
    });
    document.querySelectorAll("[data-close-dialog]").forEach((button) => {
        button.addEventListener("click", () => employeeDialog.close());
    });
    employeeDialog.addEventListener("click", (event) => {
        if (event.target === employeeDialog) employeeDialog.close();
    });
</script>
</body>
</html>
<?php
$employeeStatement->close();
$conn->close();
?>
