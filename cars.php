
<?php

require_once "db.php";

$cars = [];
$error = "";

try {

    $sql = "
        SELECT
            cars.id,
            cars.brand,
            cars.model,
            cars.price_per_day,
            categories.name AS category
        FROM cars
        INNER JOIN categories
            ON cars.category_id = categories.id
        WHERE cars.availability = 1
        ORDER BY cars.brand ASC, cars.model ASC
    ";

    $stmt = $pdo->query($sql);
    $cars = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log("DrivePoint cars error: " . $e->getMessage());

    $error = "Nie udało się pobrać samochodów. Spróbuj ponownie później.";

}

?>

<!DOCTYPE html>
<html lang="pl">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Samochody - DrivePoint</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<main>

    <section id="cars">

        <h1>Samochody w DrivePoint</h1>

        <p>Sprawdź samochody dostępne do wynajęcia.</p>

        <?php if ($error !== ""): ?>

            <p class="error-message">
                <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
            </p>

        <?php elseif (count($cars) > 0): ?>

            <div class="car-grid">

                <?php foreach ($cars as $car): ?>

                    <div class="car-card">

                        <div class="car-info">

                            <h2>
                                <?= htmlspecialchars(
                                    $car["brand"] . " " . $car["model"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </h2>

                            <p>
                                Kategoria:
                                <?= htmlspecialchars(
                                    $car["category"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </p>

                            <p class="car-price">
                                Cena za dzień:
                                <?= number_format(
                                    (float)$car["price_per_day"],
                                    2,
                                    ",",
                                    " "
                                ) ?> zł
                            </p>

                        </div>

                        <a
                            href="index.php#booking"
                            class="btn"
                        >
                            Zarezerwuj
                        </a>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <p>Aktualnie nie ma dostępnych samochodów.</p>

        <?php endif; ?>

        <p>
            <a href="index.php">Powrót do strony głównej</a>
        </p>

    </section>

</main>

</body>
</html>

