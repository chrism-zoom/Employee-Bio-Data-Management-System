<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
    session_set_cookie_params([
        "httponly" => true,
        "secure" => $isHttps,
        "samesite" => "Lax"
    ]);
    session_start();
}

header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Permissions-Policy: camera=(), microphone=(), geolocation=()");

function currentUser(): ?array
{
    if (!isset($_SESSION["user_id"], $_SESSION["username"], $_SESSION["role"])) {
        return null;
    }

    return [
        "id" => (int) $_SESSION["user_id"],
        "username" => (string) $_SESSION["username"],
        "role" => (string) $_SESSION["role"]
    ];
}

function csrfToken(): string
{
    if (!isset($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

function verifyCsrfToken(): void
{
    $submittedToken = $_POST["csrf_token"] ?? "";
    if (!is_string($submittedToken) || !hash_equals(csrfToken(), $submittedToken)) {
        http_response_code(403);
        exit("Your session expired. Return to the Stock Manager and try again.");
    }
}

function requireLogin(): array
{
    $user = currentUser();
    if ($user === null) {
        header("Location: INDEX.PHP?error=login-required");
        exit;
    }

    return $user;
}

function startAuthenticatedSession(array $user): void
{
    session_regenerate_id(true);
    $_SESSION["user_id"] = (int) $user["id"];
    $_SESSION["username"] = (string) $user["username"];
    $_SESSION["role"] = (string) $user["role"];
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
