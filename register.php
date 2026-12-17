
<?php

session_start();

require_once "db.php";

$message = "";
$messageType = "";
$name = "";
$email = "";

// TOKEN CSRF

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// OBSŁUGA FORMULARZA

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submittedToken = $_POST["csrf_token"] ?? "";
    $sessionToken = $_SESSION["csrf_token"] ?? "";

    if (
        !is_string($submittedToken) ||
        !is_string($sessionToken) ||
        $submittedToken === "" ||
        !hash_equals($sessionToken, $submittedToken)
    ) {

        $message = "Formularz wygasł lub jest nieprawidłowy.";
        $messageType = "error";

    } else {

        $nameInput = $_POST["name"] ?? "";
        $emailInput = $_POST["email"] ?? "";
        $password = $_POST["password"] ?? "";

        $name = is_string($nameInput) ? trim($nameInput) : "";
        $email = is_string($emailInput)
            ? strtolower(trim($emailInput))
            : "";

        // WALIDACJA DANYCH

        if (
            mb_strlen($name, "UTF-8") < 2 ||
            mb_strlen($name, "UTF-8") > 100
        ) {

            $message = "Imię musi zawierać od 2 do 100 znaków.";

        } elseif (
            strlen($email) > 150 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {

            $message = "Podaj poprawny adres e-mail (maksymalnie 150 znaków).";

        } elseif (
            !is_string($password) ||
            strlen($password) < 8
        ) {

            $message = "Hasło musi mieć minimum 8 znaków.";

        } elseif (strlen($password) > 4096) {

            $message = "Podane hasło jest zbyt długie.";

        } else {

            // HASHOWANIE HASŁA

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $role = "user";

            // ZAPISANIE UŻYTKOWNIKA

            try {

                $stmt = $pdo->prepare(
                    "INSERT INTO users (name, email, password, role)
                     VALUES (:name, :email, :password, :role)"
                );

                $stmt->execute([
                    "name" => $name,
                    "email" => $email,
                    "password" => $hashedPassword,
                    "role" => $role
                ]);

                $message = "Konto zostało utworzone! Możesz się zalogować.";
                $messageType = "success";

                // ZMIANA TOKENU PO REJESTRACJI

                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                // WYCZYSZCZENIE FORMULARZA

                $name = "";
                $email = "";

            } catch (PDOException $e) {

                // SPRAWDZENIE DUPLIKATU E-MAILA

                if (
                    $e->getCode() === "23000" &&
                    isset($e->errorInfo[1]) &&
                    (int)$e->errorInfo[1] === 1062
                ) {

                    $message = "Konto z tym adresem e-mail już istnieje.";

                } else {

                    error_log(
                        "DrivePoint registration error: " . $e->getMessage()
                    );

                    $message = "Wystąpił błąd podczas rejestracji. Spróbuj ponownie.";

                }

                $messageType = "error";

            }

        }

        if ($messageType === "") {
            $messageType = "error";
        }

    }

}

?>

<!DOCTYPE html>
<html lang="pl">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Rejestracja - DrivePoint</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<div class="auth-container">

    <h1>Utwórz konto</h1>

    <p>Dołącz do DrivePoint.</p>

    <form method="POST" action="register.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
        >

        <label for="name">Imię:</label>

        <input
            type="text"
            id="name"
            name="name"
            value="<?= htmlspecialchars($name, ENT_QUOTES, "UTF-8") ?>"
            minlength="2"
            maxlength="100"
            autocomplete="name"
            required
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
            minlength="8"
            maxlength="4096"
            autocomplete="new-password"
            required
        >

        <button type="submit">
            Zarejestruj się
        </button>

    </form>

    <?php if ($message !== ""): ?>

        <p class="<?= $messageType === "success" ? "success-message" : "error-message" ?>">
            <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
        </p>

    <?php endif; ?>

    <a href="login.php">
        Mam już konto – zaloguj się
    </a>

</div>

</body>
</html>



