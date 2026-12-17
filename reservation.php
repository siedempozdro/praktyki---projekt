
<?php

session_start();
require_once "db.php";

function showMessage($title, $message, $success = false) {
    $color = $success ? "#d4af37" : "#ff7777";

    echo '<!DOCTYPE html>
    <html lang="pl">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>DrivePoint - Rezerwacja</title>
        <style>
            body {
                margin: 0;
                min-height: 100vh;
                display: flex;
                justify-content: center;
                align-items: center;
                background: #111;
                color: #eee;
                font-family: Arial, sans-serif;
            }
            .message-box {
                width: 90%;
                max-width: 500px;
                padding: 35px;
                background: #1c1c1c;
                border: 1px solid #444;
                border-radius: 12px;
                text-align: center;
                box-sizing: border-box;
            }
            h1 { color: ' . $color . '; }
            p { line-height: 1.6; }
            a {
                display: inline-block;
                margin-top: 20px;
                padding: 12px 22px;
                background: #d4af37;
                color: #111;
                text-decoration: none;
                border-radius: 6px;
                font-weight: bold;
            }
        </style>
    </head>
    <body>
        <div class="message-box">
            <h1>' . htmlspecialchars($title, ENT_QUOTES, "UTF-8") . '</h1>
            <p>' . htmlspecialchars($message, ENT_QUOTES, "UTF-8") . '</p>
            <a href="index.php#booking">Wróć do rezerwacji</a>
        </div>
    </body>
    </html>';

    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

/* CSRF */

$submittedToken = $_POST["csrf_token"] ?? "";
$sessionToken = $_SESSION["csrf_token"] ?? "";

if (
    !is_string($submittedToken) ||
    !is_string($sessionToken) ||
    $submittedToken === "" ||
    !hash_equals($sessionToken, $submittedToken)
) {
    showMessage(
        "Błąd bezpieczeństwa",
        "Formularz wygasł. Odśwież stronę i spróbuj ponownie."
    );
}

/* Dane formularza */

$name = $_POST["customer-name"] ?? "";
$email = $_POST["customer-email"] ?? "";
$carValue = $_POST["car_id"]
    ?? $_POST["booking-car-id"]
    ?? $_POST["booking-car"]
    ?? "";

$startDate = $_POST["start-date"] ?? "";
$daysInput = $_POST["booking-days"] ?? "";

if (
    !is_string($name) ||
    !is_string($email) ||
    !is_string($carValue) &&
    !is_int($carValue) ||
    !is_string($startDate)
) {
    showMessage("Błędne dane", "Sprawdź dane formularza.");
}

$name = trim($name);
$email = strtolower(trim($email));
$carValue = trim((string)$carValue);
$startDate = trim($startDate);

$days = filter_var($daysInput, FILTER_VALIDATE_INT);

/* Walidacja */

if (mb_strlen($name, "UTF-8") < 3 || mb_strlen($name, "UTF-8") > 150) {
    showMessage("Nieprawidłowe dane", "Imię i nazwisko musi zawierać od 3 do 150 znaków.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    showMessage("Nieprawidłowy e-mail", "Podaj prawidłowy adres e-mail (maksymalnie 150 znaków).");
}

if ($carValue === "" || strlen($carValue) > 255) {
    showMessage("Nie wybrano samochodu", "Wybierz samochód z listy.");
}

if ($days === false || $days < 1 || $days > 30) {
    showMessage("Nieprawidłowy okres", "Liczba dni musi wynosić od 1 do 30.");
}

/* Walidacja daty */

$dateObject = DateTime::createFromFormat("!Y-m-d", $startDate);
$dateErrors = DateTime::getLastErrors();

$dateIsValid = (
    $dateObject !== false &&
    $dateObject->format("Y-m-d") === $startDate &&
    (
        $dateErrors === false ||
        (
            $dateErrors["warning_count"] === 0 &&
            $dateErrors["error_count"] === 0
        )
    )
);

if (!$dateIsValid) {
    showMessage("Nieprawidłowa data", "Wybierz prawidłową datę rozpoczęcia wynajmu.");
}

if ($dateObject < new DateTime("today")) {
    showMessage("Nieprawidłowa data", "Data rozpoczęcia nie może być wcześniejsza niż dzisiejsza.");
}

/* Rezerwacja */

try {
    $pdo->beginTransaction();

    /*
     * Najpierw szukamy samochodu po ID.
     * Obsługujemy też starszy formularz wysyłający nazwę auta.
     */

    if (ctype_digit($carValue)) {
        $stmtCar = $pdo->prepare("
            SELECT id, brand, model, price_per_day, availability
            FROM cars
            WHERE id = :car_id
            LIMIT 1
            FOR UPDATE
        ");

        $stmtCar->execute([
            "car_id" => (int)$carValue
        ]);

    } else {
        $stmtCar = $pdo->prepare("
            SELECT id, brand, model, price_per_day, availability
            FROM cars
            WHERE TRIM(CONCAT_WS(' ', brand, model)) = :car_name
            LIMIT 1
            FOR UPDATE
        ");

        $stmtCar->execute([
            "car_name" => $carValue
        ]);
    }

    $car = $stmtCar->fetch(PDO::FETCH_ASSOC);

    if (!$car) {
        throw new Exception("Nie znaleziono wybranego samochodu. Odśwież stronę i wybierz auto ponownie.");
    }

    if ((int)$car["availability"] !== 1) {
        throw new Exception("Wybrany samochód nie jest obecnie dostępny.");
    }

    $carId = (int)$car["id"];
    $pricePerDay = (float)$car["price_per_day"];

    if ($pricePerDay <= 0) {
        throw new Exception("Cena samochodu jest nieprawidłowa.");
    }

    /* Koniec wynajmu */

    $endDate = clone $dateObject;
    $endDate->modify("+" . $days . " days");
    $endDateString = $endDate->format("Y-m-d");

    /* Kontrola kolizji terminów */

    $stmtOverlap = $pdo->prepare("
        SELECT id
        FROM reservations
        WHERE car_id = :car_id
          AND status <> 'cancelled'
          AND start_date < :end_date
          AND DATE_ADD(start_date, INTERVAL days DAY) > :start_date
        LIMIT 1
    ");

    $stmtOverlap->execute([
        "car_id" => $carId,
        "end_date" => $endDateString,
        "start_date" => $startDate
    ]);

    if ($stmtOverlap->fetch()) {
        throw new Exception("Wybrany samochód jest już zarezerwowany w tym terminie. Wybierz inną datę.");
    }

    /* Cena */

    $totalPrice = round($pricePerDay * $days, 2);

    /* Zapis klienta */

    $stmtCustomer = $pdo->prepare("
        INSERT INTO customers (name, email)
        VALUES (:name, :email)
        ON DUPLICATE KEY UPDATE name = VALUES(name)
    ");

    $stmtCustomer->execute([
        "name" => $name,
        "email" => $email
    ]);

    /* ID klienta */

    $stmtCustomerId = $pdo->prepare("
        SELECT id
        FROM customers
        WHERE email = :email
        LIMIT 1
    ");

    $stmtCustomerId->execute([
        "email" => $email
    ]);

    $customer = $stmtCustomerId->fetch(PDO::FETCH_ASSOC);

    if (!$customer) {
        throw new Exception("Nie udało się odnaleźć danych klienta.");
    }

    $customerId = (int)$customer["id"];

    /* Zapis rezerwacji */

    $stmtReservation = $pdo->prepare("
        INSERT INTO reservations
        (
            customer_id,
            car_id,
            start_date,
            days,
            total_price,
            status
        )
        VALUES
        (
            :customer_id,
            :car_id,
            :start_date,
            :days,
            :total_price,
            'pending'
        )
    ");

    $stmtReservation->execute([
        "customer_id" => $customerId,
        "car_id" => $carId,
        "start_date" => $startDate,
        "days" => $days,
        "total_price" => $totalPrice
    ]);

    $reservationId = (int)$pdo->lastInsertId();

    $pdo->commit();

    /* Dane do strony szczegółów */

    session_regenerate_id(true);

    $_SESSION["reservation"] = [
        "id" => $reservationId,
        "email" => $email
    ];

    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

    header("Location: reservation-details.php");
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("DrivePoint reservation error: " . $e->getMessage());

    $allowedMessages = [
        "Nie znaleziono wybranego samochodu. Odśwież stronę i wybierz auto ponownie.",
        "Wybrany samochód nie jest obecnie dostępny.",
        "Cena samochodu jest nieprawidłowa.",
        "Wybrany samochód jest już zarezerwowany w tym terminie. Wybierz inną datę.",
        "Nie udało się odnaleźć danych klienta."
    ];

    $message = in_array($e->getMessage(), $allowedMessages, true)
        ? $e->getMessage()
        : "Nie udało się zapisać rezerwacji. Sprawdź log błędów PHP.";

    showMessage("Nie udało się zrealizować rezerwacji", $message);
}


