
<?php

session_start();

require_once "db.php";

$message = "";
$email = "";

// TOKEN CSRF

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// OBSŁUGA LOGOWANIA

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submittedToken = $_POST["csrf_token"] ?? "";
    $sessionToken = $_SESSION["csrf_token"] ?? "";

    $emailInput = $_POST["email"] ?? "";
    $password = $_POST["password"] ?? "";

    if (!is_string($emailInput)) {
        $emailInput = "";
    }

    $email = strtolower(trim($emailInput));

    // SPRAWDZENIE CSRF

    if (
        !is_string($submittedToken) ||
        !is_string($sessionToken) ||
        $submittedToken === "" ||
        !hash_equals($sessionToken, $submittedToken)
    ) {

        $message = "Formularz wygasł lub jest nieprawidłowy. Odśwież stronę.";

    } elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 150 ||
        !is_string($password) ||
        $password === "" ||
        strlen($password) > 4096
    ) {

        $message = "Niepoprawny e-mail lub hasło.";

    } else {

        try {

            // POBRANIE UŻYTKOWNIKA

            $stmt = $pdo->prepare(
                "SELECT id, name, email, password, role
                 FROM users
                 WHERE email = :email
                 LIMIT 1"
            );

            $stmt->execute([
                "email" => $email
            ]);

            $user = $stmt->fetch();

            // WERYFIKACJA HASŁA

            if (
                $user &&
                password_verify($password, $user["password"])
            ) {

                // ODNOWIENIE SESJI

                session_regenerate_id(true);

                // ZAPISANIE UŻYTKOWNIKA

                $_SESSION["user"] = [
                    "id" => (int)$user["id"],
                    "name" => $user["name"],
                    "email" => $user["email"],
                    "role" => $user["role"] ?? "user"
                ];

                // NOWY TOKEN CSRF

                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                // PRZEKIEROWANIE

                header("Location: panel.php");
                exit;

            } else {

                $message = "Niepoprawny e-mail lub hasło.";

            }

        } catch (PDOException $e) {

            error_log("DrivePoint login error: " . $e->getMessage());

            $message = "Wystąpił błąd podczas logowania. Spróbuj ponownie później.";

        }

    }

}

?>

<!DOCTYPE html>
<html lang="pl">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Logowanie - DrivePoint</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<div class="auth-container">

    <h1>Logowanie</h1>

    <p>Zaloguj się do DrivePoint.</p>

    <form method="POST" action="login.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
        >

        <label for="email">E-mail:</label>

        <input
            type="email"
            id="email"
            name="email"
            value="<?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?>"
            maxlength="150"
            autocomplete="email"
            required
        >

        <label for="password">Hasło:</label>

        <input
            type="password"
            id="password"
            name="password"
            autocomplete="current-password"
            required
        >

        <button type="submit">
            Zaloguj się
        </button>

    </form>

    <?php if ($message !== ""): ?>

        <p class="auth-message">
            <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
        </p>

    <?php endif; ?>

    <a href="register.php">
        Nie masz konta? Zarejestruj się
    </a>

</div>

</body>
</html>


