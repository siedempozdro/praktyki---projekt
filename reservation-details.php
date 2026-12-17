
<?php

session_start();

require_once "db.php";

/*
|--------------------------------------------------------------------------
| 1. SPRAWDZENIE SESJI
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION["reservation"]) ||
    !is_array($_SESSION["reservation"]) ||
    empty($_SESSION["reservation"]["id"]) ||
    empty($_SESSION["reservation"]["email"])
) {
    header("Location: index.php");
    exit;
}

$reservationId = filter_var(
    $_SESSION["reservation"]["id"],
    FILTER_VALIDATE_INT
);

$customerEmail = $_SESSION["reservation"]["email"];

if (
    $reservationId === false ||
    $reservationId < 1 ||
    !is_string($customerEmail) ||
    !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)
) {
    http_response_code(400);
    exit("Nieprawidłowe dane rezerwacji.");
}

/*
|--------------------------------------------------------------------------
| 2. POBRANIE REZERWACJI Z BAZY PRZEZ PDO
|--------------------------------------------------------------------------
*/

try {
    $stmt = $pdo->prepare(
        "SELECT
            reservations.id,
            reservations.start_date,
            reservations.days,
            reservations.total_price,
            reservations.status,
            customers.name,
            customers.email,
            cars.brand,
            cars.model
         FROM reservations
         INNER JOIN customers
            ON reservations.customer_id = customers.id
         INNER JOIN cars
            ON reservations.car_id = cars.id
         WHERE reservations.id = :reservation_id
           AND customers.email = :email
         LIMIT 1"
    );

    $stmt->execute([
        "reservation_id" => $reservationId,
        "email" => $customerEmail
    ]);

    $reservation = $stmt->fetch();

} catch (PDOException $e) {
    error_log("DrivePoint reservation details error: " . $e->getMessage());

    http_response_code(500);
    exit("Wystąpił błąd podczas pobierania rezerwacji.");
}

/*
|--------------------------------------------------------------------------
| 3. SPRAWDZENIE WYNIKU
|--------------------------------------------------------------------------
*/

if (!$reservation) {
    http_response_code(404);
    exit("Nie znaleziono rezerwacji.");
}

/*
|--------------------------------------------------------------------------
| 4. TŁUMACZENIE STATUSU
|--------------------------------------------------------------------------
*/

$statusLabels = [
    "pending" => "Oczekująca",
    "confirmed" => "Potwierdzona",
    "cancelled" => "Anulowana"
];

$status = $reservation["status"];

$statusLabel = $statusLabels[$status] ?? "Nieznany";

$statusClass = in_array(
    $status,
    ["pending", "confirmed", "cancelled"],
    true
) ? $status : "unknown";

/*
|--------------------------------------------------------------------------
| 5. FUNKCJA ZABEZPIECZAJĄCA TEKST
|--------------------------------------------------------------------------
*/

function e($value)
{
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

    <title>Moja rezerwacja - DrivePoint</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #080909;
            color: #f5f5f5;
            padding: 30px 15px;
            margin: 0;
            line-height: 1.6;
        }

        .container {
            width: 100%;
            max-width: 650px;
            margin: 30px auto;
            background: #151515;
            padding: 35px;
            border-radius: 12px;
            border: 1px solid #a98132;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }

        h1 {
            color: #d6ad55;
            margin-top: 0;
        }

        .details {
            padding: 18px;
            background: #222;
            border-radius: 8px;
            border: 1px solid #80652f;
        }

        .details p {
            margin: 12px 0;
            overflow-wrap: anywhere;
        }

        .price {
            color: #d6ad55;
            font-size: 25px;
            font-weight: bold;
            margin-top: 25px;
        }

        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 6px;
            font-weight: bold;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-confirmed {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .status-unknown {
            background: #ddd;
            color: #222;
        }

        .button {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 20px;
            background: #c49a45;
            color: #111;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
        }

        .button:hover {
            background: #e0bb68;
        }

        @media (max-width: 600px) {
            .container {
                padding: 22px;
                margin: 10px auto;
            }

            .price {
                font-size: 21px;
            }
        }

    </style>

</head>

<body>

<div class="container">

    <h1>Twoja rezerwacja</h1>

    <p>Dziękujemy za skorzystanie z wypożyczalni DrivePoint.</p>

    <div class="details">

        <p>
            <strong>Numer rezerwacji:</strong>
            <?= (int)$reservation["id"] ?>
        </p>

        <p>
            <strong>Imię i nazwisko:</strong>
            <?= e($reservation["name"]) ?>
        </p>

        <p>
            <strong>E-mail:</strong>
            <?= e($reservation["email"]) ?>
        </p>

        <p>
            <strong>Samochód:</strong>
            <?= e($reservation["brand"] . " " . $reservation["model"]) ?>
        </p>

        <p>
            <strong>Data rozpoczęcia:</strong>
            <?= e($reservation["start_date"]) ?>
        </p>

        <p>
            <strong>Liczba dni:</strong>
            <?= (int)$reservation["days"] ?>
        </p>

        <p>
            <strong>Status:</strong>

            <span class="status status-<?= e($statusClass) ?>">
                <?= e($statusLabel) ?>
            </span>
        </p>

    </div>

    <p class="price">
        Całkowity koszt:
        <?= number_format((float)$reservation["total_price"], 2, ",", " ") ?> zł
    </p>

    <a href="index.php" class="button">
        Powrót do strony głównej
    </a>

</div>

</body>
</html>


