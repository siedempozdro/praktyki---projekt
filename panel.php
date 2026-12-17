
<?php

session_start();

// SPRAWDZENIE LOGOWANIA

if (
    !isset($_SESSION["user"]) ||
    !is_array($_SESSION["user"]) ||
    empty($_SESSION["user"]["id"]) ||
    empty($_SESSION["user"]["name"]) ||
    empty($_SESSION["user"]["email"])
) {

    header("Location: login.php");
    exit;

}

// TOKEN CSRF

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$user = $_SESSION["user"];

$isAdmin = ($user["role"] ?? "user") === "admin";

?>

<!DOCTYPE html>
<html lang="pl">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Panel użytkownika - DrivePoint</title>

    <link rel="stylesheet" href="style.css">

    <style>

        .panel-container {
            max-width: 700px;
            margin: 50px auto;
            padding: 35px;
            background: #1c1c1c;
            color: #eee;
            border: 1px solid #444;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }

        .panel-container h1,
        .panel-container h2 {
            color: #d4af37;
        }

        .panel-container p {
            line-height: 1.7;
        }

        .button {
            display: inline-block;
            margin: 10px 5px 10px 0;
            padding: 12px 20px;
            background: #d4af37;
            color: #111;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
        }

        .button:hover {
            background: #f5c84c;
            color: #111;
        }

        .logout-form {
            display: inline-block;
            margin: 0;
        }

        @media (max-width: 600px) {

            .panel-container {
                margin: 20px 12px;
                padding: 22px 16px;
            }

            .button {
                display: block;
                text-align: center;
                margin: 12px 0;
            }

            .logout-form {
                display: block;
            }

            .logout-form button {
                width: 100%;
            }

        }

    </style>

</head>

<body>

<div class="panel-container">

    <h1>Witaj w DrivePoint!</h1>

    <h2>
        Witaj,
        <?= htmlspecialchars($user["name"], ENT_QUOTES, "UTF-8") ?>!
    </h2>

    <p>Jesteś zalogowany do swojego konta.</p>

    <p>
        Adres e-mail:
        <?= htmlspecialchars($user["email"], ENT_QUOTES, "UTF-8") ?>
    </p>

    <?php if ($isAdmin): ?>

        <p>Masz uprawnienia administratora.</p>

        <a href="admin.php" class="button">
            Panel administratora
        </a>

    <?php endif; ?>

    <br>

    <a href="index.php" class="button">
        Przejdź do wypożyczalni
    </a>

    <form
        action="logout.php"
        method="POST"
        class="logout-form"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
        >

        <button type="submit" class="button">
            Wyloguj się
        </button>

    </form>

</div>

</body>
</html>


