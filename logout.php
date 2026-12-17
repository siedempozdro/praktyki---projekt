
<?php

session_start();

/*
|--------------------------------------------------------------------------
| 1. SPRAWDZENIE METODY ŻĄDANIA
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| 2. SPRAWDZENIE TOKENU CSRF
|--------------------------------------------------------------------------
*/

$submittedToken = $_POST["csrf_token"] ?? "";
$sessionToken = $_SESSION["csrf_token"] ?? "";

if (
    !is_string($submittedToken) ||
    !is_string($sessionToken) ||
    $submittedToken === "" ||
    $sessionToken === "" ||
    !hash_equals($sessionToken, $submittedToken)
) {
    http_response_code(403);
    exit("Nieprawidłowe żądanie wylogowania.");
}

/*
|--------------------------------------------------------------------------
| 3. USUNIĘCIE DANYCH SESJI
|--------------------------------------------------------------------------
*/

$_SESSION = [];

/*
|--------------------------------------------------------------------------
| 4. USUNIĘCIE CIASTECZKA SESYJNEGO
|--------------------------------------------------------------------------
*/

if (ini_get("session.use_cookies")) {
    $cookieParams = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        [
            "expires" => time() - 42000,
            "path" => $cookieParams["path"],
            "domain" => $cookieParams["domain"],
            "secure" => $cookieParams["secure"],
            "httponly" => $cookieParams["httponly"],
            "samesite" => "Lax"
        ]
    );
}

/*
|--------------------------------------------------------------------------
| 5. ZNISZCZENIE SESJI
|--------------------------------------------------------------------------
*/

session_destroy();

/*
|--------------------------------------------------------------------------
| 6. PRZEKIEROWANIE
|--------------------------------------------------------------------------
*/

header("Location: login.php");
exit;

?>

