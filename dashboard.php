
<?php

session_start();
include "php/db.php";

// Check login session
if (!isset($_SESSION["player_id"])) {
    header("Location: login.html");
    exit();
}

$playerId = $_SESSION["player_id"];

// Get player details
$query = "SELECT username, total_stars, total_power FROM players WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    die("Database error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $playerId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$player = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$player) {
    session_unset();
    session_destroy();
    header("Location: login.html");
    exit();
}

// Get completed levels
$progressQuery = "SELECT COUNT(*) AS completed FROM player_progress WHERE player_id = ? AND completed = 1";

$stmt = mysqli_prepare($conn, $progressQuery);
mysqli_stmt_bind_param($stmt, "i", $playerId);
mysqli_stmt_execute($stmt);

$progressResult = mysqli_stmt_get_result($stmt);
$progress = mysqli_fetch_assoc($progressResult);

$completedLevels = $progress["completed"] ?? 0;

mysqli_stmt_close($stmt);
mysqli_close($conn);

$username = htmlspecialchars($player["username"], ENT_QUOTES, "UTF-8");
$totalStars = (int)$player["total_stars"];
$totalPower = (int)$player["total_power"];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Code Rush</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="dashboard-body">

    <header class="dashboard-navbar">

        <div class="auth-logo">CODE<span>RUSH</span></div>

        <nav>
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="leaderboard.html">Leaderboard</a>
            <a href="profile.html">My Profile</a>
        </nav>

        <a href="php/logout.php" class="dashboard-logout">Logout ↗</a>

    </header>

    <main class="dashboard-container">

        <section class="dashboard-welcome">

            <div>
                <p class="dashboard-tag">PLAYER DASHBOARD</p>

                <h1>WELCOME BACK, <span><?php echo $username; ?>!</span></h1>

                <p>Ready to test your logic and beat your own records?</p>
            </div>

            <div class="welcome-icon">🎮</div>

        </section>

        <section class="dashboard-stats">

            <div class="stat-card">
                <div class="stat-icon">⭐</div>
                <div>
                    <p>Total Stars</p>
                    <h2 id="totalStars"><?php echo $totalStars; ?></h2>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">⚡</div>
                <div>
                    <p>Total Power</p>
                    <h2 id="totalPower"><?php echo $totalPower; ?></h2>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">🏆</div>
                <div>
                    <p>Completed Levels</p>
                    <h2 id="completedLevels"><?php echo (int)$completedLevels; ?></h2>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">🎯</div>
                <div>
                    <p>Topics</p>
                    <h2>5</h2>
                </div>
            </div>

        </section>

        <section class="dashboard-section">

            <div class="section-heading">
                <div>
                    <p class="dashboard-tag">START PLAYING</p>
                    <h2>Choose Your Topic</h2>
                </div>

                <p>5 Topics Available</p>
            </div>

            <div class="dashboard-topics">

                <a href="topics.html" class="dashboard-topic">
                    <div class="topic-icon">📊</div>
                    <h3>Array</h3>
                    <p>Learn array operations and logic.</p>
                    <span>Explore Topic →</span>
                </a>

                <a href="topics.html" class="dashboard-topic">
                    <div class="topic-icon">📚</div>
                    <h3>Stack</h3>
                    <p>Test your LIFO data structure knowledge.</p>
                    <span>Explore Topic →</span>
                </a>

                <a href="topics.html" class="dashboard-topic">
                    <div class="topic-icon">🚶</div>
                    <h3>Queue</h3>
                    <p>Challenge your FIFO concepts.</p>
                    <span>Explore Topic →</span>
                </a>

                <a href="topics.html" class="dashboard-topic">
                    <div class="topic-icon">🔗</div>
                    <h3>Linked List</h3>
                    <p>Practice nodes and connections.</p>
                    <span>Explore Topic →</span>
                </a>

                <a href="topics.html" class="dashboard-topic">
                    <div class="topic-icon">🌳</div>
                    <h3>Tree</h3>
                    <p>Explore tree structures and traversal.</p>
                    <span>Explore Topic →</span>
                </a>

            </div>

        </section>

        <section class="dashboard-bottom">

            <div class="dashboard-banner">
                <div>
                    <p class="dashboard-tag">YOUR NEXT CHALLENGE</p>
                    <h2>Ready to Race Your Logic?</h2>
                    <p>Select a topic and start solving questions.</p>
                    <a href="topics.html" class="dashboard-play-btn">
                        PLAY NOW →
                    </a>
                </div>
                <div class="banner-icon">💻</div>
            </div>

            <div class="leaderboard-shortcut">
                <div class="shortcut-icon">🏆</div>
                <h3>Leaderboard</h3>
                <p>Check player rankings and challenge their records.</p>
                <a href="leaderboard.html">View Leaderboard →</a>
            </div>

        </section>

    </main>

    <footer class="dashboard-footer">
        © 2026 Code Rush: Race Your Logic. All Rights Reserved.
    </footer>

</body>
</html>
