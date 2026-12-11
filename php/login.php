
<?php

session_start();
include "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    exit("Invalid Request.");
}

$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";

if ($username === "" || $password === "") {
    exit("Please enter username and password.");
}

$query = "SELECT id, username, password FROM players WHERE username = ?";

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    exit("Database error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 1) {

    $player = mysqli_fetch_assoc($result);

    if (password_verify($password, $player["password"])) {

        $_SESSION["player_id"] = $player["id"];
        $_SESSION["player_name"] = $player["username"];

        mysqli_stmt_close($stmt);
        mysqli_close($conn);

        header("Location: ../dashboard.php");
        exit();

    } else {
        echo "Incorrect username or password.";
    }

} else {
    echo "Incorrect username or password.";
}

mysqli_stmt_close($stmt);
mysqli_close($conn);

?>
