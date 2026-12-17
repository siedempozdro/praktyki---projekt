
<?php

session_start();

if (
    !isset($_SESSION["user"]) ||
    ($_SESSION["user"]["role"] ?? "user") !== "admin"
) {
    http_response_code(403);
    exit("Brak dostępu. Ta strona jest tylko dla administratora.");
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];

require_once "db.php";

$message = "";
$messageType = "error";

try {

    /*
    |--------------------------------------------------------------------------
    | OBSŁUGA FORMULARZY
    |--------------------------------------------------------------------------
    */

    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        $submittedToken = $_POST["csrf_token"] ?? "";

        if (
            !is_string($submittedToken) ||
            !hash_equals($csrfToken, $submittedToken)
        ) {
            http_response_code(403);
            exit("Nieprawidłowy token bezpieczeństwa. Odśwież stronę i spróbuj ponownie.");
        }

        /*
        |--------------------------------------------------------------------------
        | DODAWANIE SAMOCHODU
        |--------------------------------------------------------------------------
        */

        if (isset($_POST["add_car"])) {

            $categoryId = filter_var(
                $_POST["category_id"] ?? "",
                FILTER_VALIDATE_INT
            );

            $brand = trim($_POST["brand"] ?? "");
            $model = trim($_POST["model"] ?? "");
            $rawPrice = trim($_POST["price_per_day"] ?? "");
            $availability = $_POST["availability"] ?? "";

            $price = filter_var($rawPrice, FILTER_VALIDATE_FLOAT);

            $categoryCheck = $pdo->prepare(
                "SELECT id FROM categories WHERE id = :id"
            );

            if ($categoryId !== false && $categoryId > 0) {
                $categoryCheck->execute(["id" => $categoryId]);
                $categoryExists = $categoryCheck->fetch() !== false;
            } else {
                $categoryExists = false;
            }

            if (!$categoryExists) {
                $message = "Wybierz prawidłową kategorię.";

            } elseif ($brand === "" || $model === "") {
                $message = "Marka i model samochodu są wymagane.";

            } elseif (
                !preg_match('/^\d+(?:\.\d{1,2})?$/', $rawPrice) ||
                $price === false ||
                $price <= 0
            ) {
                $message = "Podaj prawidłową cenę większą od zera (maksymalnie dwa miejsca po przecinku).";

            } elseif (!in_array($availability, ["0", "1"], true)) {
                $message = "Wybierz prawidłową dostępność samochodu.";

            } else {

                $stmt = $pdo->prepare(
                    "INSERT INTO cars
                    (category_id, brand, model, price_per_day, availability)
                    VALUES
                    (:category_id, :brand, :model, :price, :availability)"
                );

                $stmt->execute([
                    "category_id" => $categoryId,
                    "brand" => $brand,
                    "model" => $model,
                    "price" => $price,
                    "availability" => (int)$availability
                ]);

                header("Location: admin.php?success=car_added");
                exit;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | ZMIANA STATUSU REZERWACJI
        |--------------------------------------------------------------------------
        */

        elseif (
            isset($_POST["reservation_id"]) &&
            isset($_POST["status"])
        ) {

            $reservationId = filter_var(
                $_POST["reservation_id"],
                FILTER_VALIDATE_INT
            );

            $status = $_POST["status"];

            $allowedStatuses = [
                "pending",
                "confirmed",
                "cancelled"
            ];

            if (
                $reservationId === false ||
                $reservationId <= 0 ||
                !in_array($status, $allowedStatuses, true)
            ) {
                $message = "Nieprawidłowe dane rezerwacji.";

            } else {

                $pdo->beginTransaction();

                // Pobranie i zablokowanie rezerwacji.
                $reservationQuery = $pdo->prepare(
                    "SELECT car_id, start_date, days
                     FROM reservations
                     WHERE id = :id
                     FOR UPDATE"
                );

                $reservationQuery->execute([
                    "id" => $reservationId
                ]);

                $reservation = $reservationQuery->fetch();

                if (!$reservation) {

                    $pdo->rollBack();
                    $message = "Nie znaleziono rezerwacji.";

                } else {

                    $conflict = false;

                    // Przed potwierdzeniem sprawdzamy kolizję terminów.
                    if ($status === "confirmed") {

                        $checkReservation = $pdo->prepare(
                            "SELECT id
                             FROM reservations
                             WHERE car_id = :car_id
                             AND id <> :reservation_id
                             AND status <> 'cancelled'
                             AND start_date < DATE_ADD(:end_date, INTERVAL :days DAY)
                             AND DATE_ADD(start_date, INTERVAL days DAY) > :start_date
                             LIMIT 1"
                        );

                        $checkReservation->execute([
                            "car_id" => (int)$reservation["car_id"],
                            "reservation_id" => $reservationId,
                            "end_date" => $reservation["start_date"],
                            "days" => (int)$reservation["days"],
                            "start_date" => $reservation["start_date"]
                        ]);

                        $existingReservation = $checkReservation->fetch();

                        if ($existingReservation) {
                            $conflict = true;
                            $message = "Nie można potwierdzić rezerwacji. Samochód jest już zarezerwowany w tym terminie.";
                        }
                    }

                    if (!$conflict) {

                        $update = $pdo->prepare(
                            "UPDATE reservations
                             SET status = :status
                             WHERE id = :id"
                        );

                        $update->execute([
                            "status" => $status,
                            "id" => $reservationId
                        ]);

                        $pdo->commit();

                        header("Location: admin.php?success=status_updated");
                        exit;
                    }

                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                }
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | KOMUNIKATY PO PRZEKIEROWANIU
    |--------------------------------------------------------------------------
    */

    if (isset($_GET["success"])) {

        if ($_GET["success"] === "car_added") {
            $message = "Samochód został dodany.";
            $messageType = "success";

        } elseif ($_GET["success"] === "status_updated") {
            $message = "Status rezerwacji został zmieniony.";
            $messageType = "success";

        } elseif ($_GET["success"] === "car_deleted") {
            $message = "Samochód został usunięty.";
            $messageType = "success";
        }
    }

    if (isset($_GET["error"])) {

        if ($_GET["error"] === "car_has_reservations") {
            $message = "Nie można usunąć samochodu, ponieważ ma przypisane rezerwacje.";

        } elseif ($_GET["error"] === "delete_failed") {
            $message = "Nie udało się usunąć samochodu.";
        }
    }

    /*
    |--------------------------------------------------------------------------
    | POBIERANIE KATEGORII
    |--------------------------------------------------------------------------
    */

    $categoriesStmt = $pdo->query(
        "SELECT id, name
         FROM categories
         ORDER BY name"
    );

    $categories = $categoriesStmt->fetchAll();

    /*
    |--------------------------------------------------------------------------
    | POBIERANIE REZERWACJI
    |--------------------------------------------------------------------------
    */

    $reservationsStmt = $pdo->query(
        "SELECT
            reservations.id,
            customers.name,
            customers.email,
            cars.brand,
            cars.model,
            reservations.car_id,
            reservations.start_date,
            reservations.days,
            reservations.total_price,
            reservations.status
         FROM reservations
         INNER JOIN customers
            ON reservations.customer_id = customers.id
         INNER JOIN cars
            ON reservations.car_id = cars.id
         ORDER BY reservations.id DESC"
    );

    $reservations = $reservationsStmt->fetchAll();

    $totalReservations = count($reservations);

    /*
    |--------------------------------------------------------------------------
    | STATYSTYKI REZERWACJI
    |--------------------------------------------------------------------------
    */

    $pendingCount = 0;
    $confirmedCount = 0;
    $cancelledCount = 0;

    $countStmt = $pdo->query(
        "SELECT status, COUNT(*) AS total
         FROM reservations
         GROUP BY status"
    );

    foreach ($countStmt->fetchAll() as $count) {

        if ($count["status"] === "pending") {
            $pendingCount = (int)$count["total"];

        } elseif ($count["status"] === "confirmed") {
            $confirmedCount = (int)$count["total"];

        } elseif ($count["status"] === "cancelled") {
            $cancelledCount = (int)$count["total"];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | POBIERANIE SAMOCHODÓW
    |--------------------------------------------------------------------------
    */

    $carsStmt = $pdo->query(
        "SELECT
            cars.id,
            cars.brand,
            cars.model,
            cars.price_per_day,
            cars.availability,
            categories.name AS category_name
         FROM cars
         LEFT JOIN categories
            ON cars.category_id = categories.id
         ORDER BY cars.id DESC"
    );

    $cars = $carsStmt->fetchAll();

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("DrivePoint admin error: " . $e->getMessage());

    http_response_code(500);
    exit("Wystąpił błąd podczas obsługi panelu administratora. Sprawdź log błędów PHP.");
}

$statusLabels = [
    "pending" => "Oczekująca",
    "confirmed" => "Potwierdzona",
    "cancelled" => "Anulowana"
];

?>

<!DOCTYPE html>
<html lang="pl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Panel administratora - DrivePoint</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #080909;
            padding: 30px 15px;
            color: #f5f5f5;
            margin: 0;
        }

        .container {
            max-width: 1100px;
            margin: auto;
            background: #151515;
            color: #f5f5f5;
            padding: 30px;
            border-radius: 12px;
            border: 1px solid #a98132;
        }

        h1, h2, h3 {
            color: #d6ad55;
        }

        h1 {
            margin-top: 0;
        }

        hr {
            border: 0;
            border-top: 1px solid #80652f;
            margin: 30px 0;
        }

        .message {
            padding: 13px;
            margin: 20px 0;
            border-radius: 7px;
        }

        .message-success {
            background: #183b26;
            color: #b8efc9;
            border: 1px solid #3c8653;
        }

        .message-error {
            background: #481d1d;
            color: #ffd0d0;
            border: 1px solid #a94c4c;
        }

        .reservation-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin: 25px 0;
        }

        .reservation-stats div {
            background: #222;
            border: 1px solid #80652f;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }

        .reservation-stats h3 {
            font-size: 16px;
        }

        .reservation-stats p {
            font-size: 30px;
            font-weight: bold;
            color: #d99c00;
            margin: 10px 0;
        }

        .table-responsive {
            width: 100%;
            max-height: 350px;
            overflow-y: auto;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin: 20px 0;
        }

        table {
            width: 100%;
            min-width: 750px;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #444;
            text-align: left;
            vertical-align: middle;
        }

        th {
            background: #242424;
            color: #d6ad55;
            position: sticky;
            top: 0;
        }

        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 6px;
            font-weight: bold;
            font-size: 12px;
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

        form.car-form {
            display: grid;
            gap: 12px;
            max-width: 550px;
        }

        label {
            color: #d6ad55;
            font-weight: bold;
        }

        input, select {
            width: 100%;
            padding: 10px;
            background: #242424;
            color: #fff;
            border: 1px solid #a98132;
            border-radius: 5px;
        }

        button, .button {
            display: inline-block;
            padding: 10px 16px;
            background: #c49a45;
            color: #111;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
        }

        button:hover, .button:hover {
            background: #e0bb68;
        }

        .container a:not(.button) {
            color: #d6ad55;
            text-decoration: none;
        }

        .container a:not(.button):hover {
            color: #f0cf80;
            text-decoration: underline;
        }

        .inline-form {
            margin-top: 8px;
        }

        .inline-form select {
            margin-bottom: 7px;
        }

        @media (max-width: 600px) {
            body {
                padding: 12px 8px;
            }

            .container {
                padding: 16px 10px;
            }

            h1 {
                font-size: 24px;
            }

            h2 {
                font-size: 20px;
            }

            .reservation-stats {
                grid-template-columns: 1fr 1fr;
                gap: 8px;
            }

            .reservation-stats div {
                padding: 12px 5px;
            }

            .reservation-stats p {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Panel administratora DrivePoint</h1>

    <?php if ($message !== ""): ?>
        <div class="message message-<?= htmlspecialchars($messageType, ENT_QUOTES, "UTF-8") ?>">
            <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <!-- STATYSTYKI -->

    <h2>Statystyki rezerwacji</h2>

    <div class="reservation-stats">

        <div>
            <h3>Wszystkie rezerwacje</h3>
            <p><?= $totalReservations ?></p>
        </div>

        <div>
            <h3>Oczekujące</h3>
            <p><?= $pendingCount ?></p>
        </div>

        <div>
            <h3>Potwierdzone</h3>
            <p><?= $confirmedCount ?></p>
        </div>

        <div>
            <h3>Anulowane</h3>
            <p><?= $cancelledCount ?></p>
        </div>

    </div>

    <!-- REZERWACJE -->

    <h2>Lista rezerwacji</h2>

    <?php if (count($reservations) > 0): ?>

        <div class="table-responsive">

            <table>

                <tr>
                    <th>ID</th>
                    <th>Klient</th>
                    <th>E-mail</th>
                    <th>Samochód</th>
                    <th>Data</th>
                    <th>Dni</th>
                    <th>Cena</th>
                    <th>Status i akcje</th>
                </tr>

                <?php foreach ($reservations as $row): ?>

                    <tr>

                        <td><?= (int)$row["id"] ?></td>

                        <td>
                            <?= htmlspecialchars($row["name"], ENT_QUOTES, "UTF-8") ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row["email"], ENT_QUOTES, "UTF-8") ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $row["brand"] . " " . $row["model"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row["start_date"], ENT_QUOTES, "UTF-8") ?>
                        </td>

                        <td><?= (int)$row["days"] ?></td>

                        <td>
                            <?= htmlspecialchars((string)$row["total_price"], ENT_QUOTES, "UTF-8") ?> zł
                        </td>

                        <td>

                            <span class="status status-<?= htmlspecialchars($row["status"], ENT_QUOTES, "UTF-8") ?>">
                                <?= htmlspecialchars(
                                    $statusLabels[$row["status"]] ?? "Nieznany",
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </span>

                            <form method="POST" class="inline-form">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>"
                                >

                                <input
                                    type="hidden"
                                    name="reservation_id"
                                    value="<?= (int)$row["id"] ?>"
                                >

                                <select name="status" required>

                                    <option value="pending"
                                        <?= $row["status"] === "pending" ? "selected" : "" ?>>
                                        Oczekująca
                                    </option>

                                    <option value="confirmed"
                                        <?= $row["status"] === "confirmed" ? "selected" : "" ?>>
                                        Potwierdzona
                                    </option>

                                    <option value="cancelled"
                                        <?= $row["status"] === "cancelled" ? "selected" : "" ?>>
                                        Anulowana
                                    </option>

                                </select>

                                <button type="submit">
                                    Zmień status
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </table>

        </div>

    <?php else: ?>

        <p>Brak zapisanych rezerwacji.</p>

    <?php endif; ?>

    <hr>

    <!-- DODAWANIE SAMOCHODÓW -->

    <h2>Zarządzanie samochodami</h2>

    <h3>Dodaj nowy samochód</h3>

    <form method="POST" action="admin.php" class="car-form">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>"
        >

        <input type="hidden" name="add_car" value="1">

        <label for="category_id">Kategoria:</label>

        <select name="category_id" id="category_id" required>

            <option value="">Wybierz kategorię</option>

            <?php foreach ($categories as $category): ?>

                <option value="<?= (int)$category["id"] ?>">
                    <?= htmlspecialchars($category["name"], ENT_QUOTES, "UTF-8") ?>
                </option>

            <?php endforeach; ?>

        </select>

        <label for="brand">Marka:</label>

        <input
            type="text"
            name="brand"
            id="brand"
            maxlength="100"
            required
        >

        <label for="model">Model:</label>

        <input
            type="text"
            name="model"
            id="model"
            maxlength="100"
            required
        >

        <label for="price_per_day">Cena za dzień (zł):</label>

        <input
            type="number"
            name="price_per_day"
            id="price_per_day"
            min="0.01"
            step="0.01"
            required
        >

        <label for="availability">Dostępność:</label>

        <select name="availability" id="availability" required>
            <option value="1">Dostępny</option>
            <option value="0">Niedostępny</option>
        </select>

        <button type="submit">
            Dodaj samochód
        </button>

    </form>

    <hr>

    <!-- LISTA SAMOCHODÓW -->

    <h3>Lista samochodów</h3>

    <div class="table-responsive">

        <table>

            <tr>
                <th>ID</th>
                <th>Kategoria</th>
                <th>Marka i model</th>
                <th>Cena za dzień</th>
                <th>Dostępność</th>
                <th>Akcje</th>
            </tr>

            <?php if (count($cars) > 0): ?>

                <?php foreach ($cars as $car): ?>

                    <tr>

                        <td><?= (int)$car["id"] ?></td>

                        <td>
                            <?= htmlspecialchars(
                                $car["category_name"] ?? "",
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $car["brand"] . " " . $car["model"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars((string)$car["price_per_day"], ENT_QUOTES, "UTF-8") ?> zł
                        </td>

                        <td>
                            <?= $car["availability"] ? "Dostępny" : "Niedostępny" ?>
                        </td>

                        <td>

                            <a href="edit-car.php?id=<?= (int)$car["id"] ?>">
                                Edytuj
                            </a>

                            |

                            <form
                                method="POST"
                                action="delete-car.php"
                                style="display:inline;"
                                onsubmit="return confirm('Czy na pewno chcesz usunąć ten samochód?')"
                            >

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int)$car["id"] ?>"
                                >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>"
                                >

                                <button type="submit">
                                    Usuń
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6">Brak samochodów w bazie.</td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

    <br>

    <a href="index.php" class="button">
        Powrót do strony głównej
    </a>

</div>

</body>
</html>


