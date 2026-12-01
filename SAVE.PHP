<?php
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/auth.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    header("Allow: POST");
    exit("Method not allowed.");
}

$user = requireLogin();
verifyCsrfToken();

$action = $_POST["action"] ?? "";
if ($action === "delete") {
    if ($user["role"] !== "owner") {
        header("Location: INDEX.PHP?error=owner-only");
        exit;
    }

    $itemId = filter_var($_POST["id"] ?? null, FILTER_VALIDATE_INT);
    if ($itemId === false || $itemId === null || $itemId < 1) {
        header("Location: INDEX.PHP?error=not-found");
        exit;
    }

    $deleteStatement = $conn->prepare("DELETE FROM StockItems WHERE id = ?");
    $deleteStatement->bind_param("i", $itemId);
    $deleteStatement->execute();
    $deleted = $deleteStatement->affected_rows;
    $deleteStatement->close();
    $conn->close();

    header("Location: INDEX.PHP?error=" . ($deleted === 1 ? "deleted" : "not-found"));
    exit;
}

if ($action !== "save" && $action !== "update") {
    http_response_code(400);
    exit("Invalid stock action.");
}

$itemCodeInput = $_POST["item_code"] ?? "";
$itemNameInput = $_POST["item_name"] ?? "";
$itemCode = is_string($itemCodeInput) ? trim($itemCodeInput) : "";
$itemName = is_string($itemNameInput) ? trim($itemNameInput) : "";
$category = $_POST["category"] ?? "";
$unitPrice = $_POST["unit_price"] ?? "";
$quantityInput = $_POST["quantity"] ?? "";
$reorderInput = $_POST["reorder_level"] ?? "";
$allowedCategories = ["Paper", "Writing", "Files", "Other"];
$quantity = filter_var($quantityInput, FILTER_VALIDATE_INT, ["options" => ["min_range" => 0, "max_range" => 2147483647]]);
$reorderLevel = filter_var($reorderInput, FILTER_VALIDATE_INT, ["options" => ["min_range" => 0, "max_range" => 2147483647]]);
$validPrice = is_string($unitPrice) && preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $unitPrice) && (float) $unitPrice > 0;

if (
    $itemCode === "" ||
    strlen($itemCode) > 40 ||
    $itemName === "" ||
    strlen($itemName) > 150 ||
    !is_string($category) ||
    !in_array($category, $allowedCategories, true) ||
    !$validPrice ||
    $quantity === false ||
    $reorderLevel === false
) {
    header("Location: INDEX.PHP?error=invalid#item-entry");
    exit;
}

$unitPriceValue = (float) $unitPrice;
$quantity = (int) $quantity;
$reorderLevel = (int) $reorderLevel;

try {
    if ($action === "save") {
        $saveStatement = $conn->prepare(
            "INSERT INTO StockItems
                (item_code, item_name, category, unit_price, quantity, reorder_level)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $saveStatement->bind_param(
            "sssdii",
            $itemCode,
            $itemName,
            $category,
            $unitPriceValue,
            $quantity,
            $reorderLevel
        );
        $saveStatement->execute();
        $saveStatement->close();
        $result = "saved";
    } else {
        $itemId = filter_var($_POST["id"] ?? null, FILTER_VALIDATE_INT);
        if ($itemId === false || $itemId === null || $itemId < 1) {
            header("Location: INDEX.PHP?error=not-found#item-entry");
            exit;
        }

        $existsStatement = $conn->prepare("SELECT id FROM StockItems WHERE id = ?");
        $existsStatement->bind_param("i", $itemId);
        $existsStatement->execute();
        $itemExists = $existsStatement->get_result()->num_rows === 1;
        $existsStatement->close();
        if (!$itemExists) {
            $conn->close();
            header("Location: INDEX.PHP?error=not-found#item-entry");
            exit;
        }

        $updateStatement = $conn->prepare(
            "UPDATE StockItems
             SET item_code = ?, item_name = ?, category = ?, unit_price = ?,
                 quantity = ?, reorder_level = ?
             WHERE id = ?"
        );
        $updateStatement->bind_param(
            "sssdiii",
            $itemCode,
            $itemName,
            $category,
            $unitPriceValue,
            $quantity,
            $reorderLevel,
            $itemId
        );
        $updateStatement->execute();
        $result = "updated";
        $updateStatement->close();
    }
} catch (mysqli_sql_exception $exception) {
    if ($exception->getCode() !== 1062) {
        throw $exception;
    }
    $conn->close();
    header("Location: INDEX.PHP?error=duplicate#item-entry");
    exit;
}

$conn->close();
header("Location: INDEX.PHP?error=" . $result . "#stock-items");
exit;
