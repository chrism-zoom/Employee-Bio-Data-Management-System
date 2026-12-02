<?php
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/auth.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    header("Allow: POST");
    exit("Method not allowed.");
}

verifyCsrfToken();
$action = $_POST["action"] ?? "";

if ($action === "setup") {
    $usernameInput = $_POST["username"] ?? "";
    $username = is_string($usernameInput) ? trim($usernameInput) : "";
    $password = $_POST["password"] ?? "";
    $passwordConfirm = $_POST["password_confirm"] ?? "";

    if (
        !preg_match('/^[A-Za-z0-9._-]{3,60}$/', $username) ||
        !is_string($password) ||
        strlen($password) < 12 ||
        !is_string($passwordConfirm) ||
        !hash_equals($password, $passwordConfirm)
    ) {
        header("Location: INDEX.PHP?error=setup-invalid");
        exit;
    }

    $conn->begin_transaction();
    $setupResult = $conn->query(
        "SELECT setup_complete
         FROM StockSettings
         WHERE setting_id = 1
         FOR UPDATE"
    );
    $settings = $setupResult->fetch_assoc();

    if ($settings === null || (int) $settings["setup_complete"] === 1) {
        $conn->rollback();
        header("Location: INDEX.PHP?error=setup-closed");
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $ownerStatement = $conn->prepare(
            "INSERT INTO StockUsers (username, password_hash, role)
             VALUES (?, ?, 'owner')"
        );
        $ownerStatement->bind_param("ss", $username, $passwordHash);
        $ownerStatement->execute();
        $ownerId = $conn->insert_id;
        $ownerStatement->close();
    } catch (mysqli_sql_exception $exception) {
        $conn->rollback();
        if ($exception->getCode() === 1062) {
            header("Location: INDEX.PHP?error=setup-invalid");
            exit;
        }
        throw $exception;
    }

    $conn->query("UPDATE StockSettings SET setup_complete = 1 WHERE setting_id = 1");
    $conn->commit();

    startAuthenticatedSession([
        "id" => $ownerId,
        "username" => $username,
        "role" => "owner"
    ]);
    header("Location: INDEX.PHP");
    exit;
}

if ($action === "signup") {
    $setupResult = $conn->query(
        "SELECT setup_complete
         FROM StockSettings
         WHERE setting_id = 1"
    );
    $settings = $setupResult->fetch_assoc();
    if ($settings === null || (int) $settings["setup_complete"] !== 1) {
        http_response_code(403);
        exit("Sign-up is unavailable until owner setup is complete.");
    }

    $usernameInput = $_POST["username"] ?? "";
    $username = is_string($usernameInput) ? trim($usernameInput) : "";
    $password = $_POST["password"] ?? "";
    $passwordConfirm = $_POST["password_confirm"] ?? "";
    if (
        !preg_match('/^[A-Za-z0-9._-]{3,60}$/', $username) ||
        !is_string($password) ||
        strlen($password) < 12 ||
        !is_string($passwordConfirm) ||
        !hash_equals($password, $passwordConfirm)
    ) {
        header("Location: INDEX.PHP?signup=1&error=signup-invalid");
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $staffStatement = $conn->prepare(
            "INSERT INTO StockUsers (username, password_hash, role)
             VALUES (?, ?, 'staff')"
        );
        $staffStatement->bind_param("ss", $username, $passwordHash);
        $staffStatement->execute();
        $staffId = $conn->insert_id;
        $staffStatement->close();
    } catch (mysqli_sql_exception $exception) {
        if ($exception->getCode() !== 1062) {
            throw $exception;
        }
        header("Location: INDEX.PHP?signup=1&error=signup-duplicate");
        exit;
    }

    startAuthenticatedSession([
        "id" => $staffId,
        "username" => $username,
        "role" => "staff"
    ]);
    header("Location: INDEX.PHP");
    exit;
}

if ($action === "login") {
    $usernameInput = $_POST["username"] ?? "";
    $username = is_string($usernameInput) ? trim($usernameInput) : "";
    $password = $_POST["password"] ?? "";
    if (!is_string($password)) {
        header("Location: INDEX.PHP?error=login-failed");
        exit;
    }

    $loginStatement = $conn->prepare(
        "SELECT id, username, password_hash, role
         FROM StockUsers
         WHERE username = ?
         LIMIT 1"
    );
    $loginStatement->bind_param("s", $username);
    $loginStatement->execute();
    $user = $loginStatement->get_result()->fetch_assoc();
    $loginStatement->close();

    if ($user === null || !password_verify($password, $user["password_hash"])) {
        header("Location: INDEX.PHP?error=login-failed");
        exit;
    }

    startAuthenticatedSession($user);
    header("Location: INDEX.PHP");
    exit;
}

if ($action === "add-staff") {
    $user = requireLogin();
    if ($user["role"] !== "owner") {
        http_response_code(403);
        exit("Only the owner can create staff accounts.");
    }

    $usernameInput = $_POST["username"] ?? "";
    $username = is_string($usernameInput) ? trim($usernameInput) : "";
    $password = $_POST["password"] ?? "";
    if (
        !preg_match('/^[A-Za-z0-9._-]{3,60}$/', $username) ||
        !is_string($password) ||
        strlen($password) < 12
    ) {
        header("Location: INDEX.PHP?error=staff-invalid");
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $staffStatement = $conn->prepare(
            "INSERT INTO StockUsers (username, password_hash, role)
             VALUES (?, ?, 'staff')"
        );
        $staffStatement->bind_param("ss", $username, $passwordHash);
        $staffStatement->execute();
        $staffStatement->close();
    } catch (mysqli_sql_exception $exception) {
        if ($exception->getCode() !== 1062) {
            throw $exception;
        }
        header("Location: INDEX.PHP?error=staff-duplicate");
        exit;
    }

    header("Location: INDEX.PHP?error=staff-added");
    exit;
}

if ($action === "logout") {
    requireLogin();
    verifyCsrfToken();
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $cookie = session_get_cookie_params();
        setcookie(
            session_name(),
            "",
            time() - 42000,
            $cookie["path"],
            $cookie["domain"],
            $cookie["secure"],
            $cookie["httponly"]
        );
    }
    session_destroy();
    header("Location: INDEX.PHP");
    exit;
}

http_response_code(400);
exit("Invalid action.");
