
<?php

include "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    exit("Invalid Request.");
}

$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";
$confirmPassword = $_POST["confirmPassword"] ?? "";
$terms = $_POST["terms"] ?? "";

if ($username === "" || $password === "" || $confirmPassword === "") {
    exit("Please fill all fields.");
}

if ($terms !== "accepted") {
    exit("Please accept Terms and Conditions.");
}

if ($password !== $confirmPassword) {
    exit("Passwords do not match.");
}

if (strlen($password) < 6) {
    exit("Password must contain at least 6 characters.");
}


// CHECK EXISTING USERNAME

$checkQuery = "SELECT id FROM players WHERE username = ?";

$stmt = mysqli_prepare($conn, $checkQuery);

if (!$stmt) {
    exit("Database error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) > 0) {
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    exit("Player name already exists. Please choose another.");
}

mysqli_stmt_close($stmt);


// HASH PASSWORD

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);


// INSERT PLAYER

$insertQuery = "INSERT INTO players (username, password) VALUES (?, ?)";

$stmt = mysqli_prepare($conn, $insertQuery);

if (!$stmt) {
    exit("Database error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "ss", $username, $hashedPassword);

if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);
    mysqli_close($conn);

    echo "<h2>Registration Successful!</h2>";
    echo "<p>Your Code Rush account has been created.</p>";
    echo '<a href="../login.html">Go to Login</a>';

} else {

    echo "Registration failed: " . mysqli_stmt_error($stmt);

    mysqli_stmt_close($stmt);
    mysqli_close($conn);

}

?>
