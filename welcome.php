
<?php

session_start();

$message = "";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submittedToken = $_POST["csrf_token"] ?? "";
    $sessionToken = $_SESSION["csrf_token"] ?? "";

    if (
        !is_string($submittedToken) ||
        !is_string($sessionToken) ||
        $submittedToken === "" ||
        !hash_equals($sessionToken, $submittedToken)
    ) {
        $message = "Formularz wygasł. Odśwież stronę i spróbuj ponownie.";

    } else {

        $name = $_POST["visitor-name"] ?? "";

        if (!is_string($name)) {
            $name = "";
        }

        $name = trim($name);

        if (
            mb_strlen($name, "UTF-8") < 2 ||
            mb_strlen($name, "UTF-8") > 60
        ) {
            $message = "Imię musi zawierać od 2 do 60 znaków.";

        } else {

            setcookie(
                "drivepoint_user",
                $name,
                [
                    "expires" => time() + (86400 * 30),
                    "path" => "/drivepoint/",
                    "secure" => !empty($_SERVER["HTTPS"]) &&
                                $_SERVER["HTTPS"] !== "off",
                    "httponly" => true,
                    "samesite" => "Lax"
                ]
            );

            header("Location: welcome.php");
            exit;
        }
    }
}

$savedName = $_COOKIE["drivepoint_user"] ?? "";

if (!is_string($savedName)) {
    $savedName = "";
}

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

?>

<!DOCTYPE html>
<html lang="pl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Witamy - DrivePoint</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 30px 15px;
            margin: 0;
        }

        .container {
            max-width: 600px;
            margin: 30px auto;
            padding: 35px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        h1 {
            color: #111827;
        }

        input {
            width: 100%;
            padding: 13px;
            margin: 15px 0;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        button, a {
            display: inline-block;
            padding: 12px 20px;
            background: #111827;
            color: white;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
        }

        button:hover, a:hover {
            background: #f5b400;
            color: #111827;
        }

        .message {
            color: #b42318;
            margin: 15px 0;
        }
    </style>
</head>

<body>

<div class="container">

    <?php if ($savedName !== ""): ?>

        <h1>
            Witaj ponownie, <?= e($savedName) ?>!
        </h1>

        <p>Miło Cię znowu widzieć w DrivePoint.</p>

        <p>Zapamiętaliśmy Twoje imię dzięki ciasteczkom.</p>

    <?php else: ?>

        <h1>Witamy w DrivePoint!</h1>

        <p>Podaj swoje imię, abyśmy mogli Cię zapamiętać.</p>

        <form method="POST" action="welcome.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION["csrf_token"]) ?>"
            >

            <label for="visitor-name">Twoje imię:</label>

            <input
                type="text"
                id="visitor-name"
                name="visitor-name"
                placeholder="Np. Jan"
                minlength="2"
                maxlength="60"
                required
            >

            <button type="submit">
                Zapamiętaj mnie
            </button>

        </form>

    <?php endif; ?>

    <?php if ($message !== ""): ?>

        <p class="message"><?= e($message) ?></p>

    <?php endif; ?>

    <br><br>

    <a href="index.php">Powrót do strony głównej</a>

</div>

</body>
</html>

