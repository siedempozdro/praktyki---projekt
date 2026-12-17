
<?php

$host = "localhost";
$dbname = "drivepoint";
$username = "root";
$password = "";
$charset = "utf8mb4";

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

try {

    $pdo = new PDO(
        $dsn,
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {

    error_log("DrivePoint database connection error: " . $e->getMessage());

    http_response_code(500);

    exit("Nie udało się połączyć z bazą danych. Spróbuj ponownie później.");

}

?>

