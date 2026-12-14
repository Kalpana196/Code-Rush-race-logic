
<?php
session_start();

require_once __DIR__ . "/php/db.php";

if (!isset($_SESSION["player_id"])) {
    header("Location: login.html");
    exit();
}

$query = "SELECT id, username, total_stars, total_power
          FROM players
          ORDER BY total_stars DESC, total_power DESC, username ASC";

$result = mysqli_query($conn, $query);

if (!$result) {
    exit("Unable to load leaderboard: " . htmlspecialchars(mysqli_error($conn)));
}

$players = [];

while ($row = mysqli_fetch_assoc($result)) {
    $players[] = $row;
}

$currentPlayerId = (int)$_SESSION["player_id"];

$currentRank = 0;

foreach ($players as $index => $player) {
    if ((int)$player["id"] === $currentPlayerId) {
        $currentRank = $index + 1;
        break;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaderboard - Code Rush</title>
    <link rel="stylesheet" href="css/style.css">

    <style>
        body {
            background: #080b18;
            color: white;
        }

        .leaderboard-container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 25px;
        }

        .leaderboard-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .leaderboard-header h1 {
            color: #00eaff;
            font-size: 36px;
        }

        .rank-card {
            background: #111a30;
            border: 1px solid #263b60;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            text-align: center;
        }

        .rank-card h2 {
            color: #00eaff;
        }

        .leaderboard-table {
            width: 100%;
            border-collapse: collapse;
            background: #111a30;
            border-radius: 12px;
            overflow: hidden;
        }

        .leaderboard-table th,
        .leaderboard-table td {
            padding: 16px;
            text-align: center;
            border-bottom: 1px solid #263b60;
        }

        .leaderboard-table th {
            color: #00eaff;
            background: #172440;
        }

        .leaderboard-table tr.current-player {
            background: #17344b;
            color: #00eaff;
            font-weight: bold;
        }

        .leaderboard-table tr:hover {
            background: #1a2945;
        }

        .back-btn {
            display: inline-block;
            margin-bottom: 20px;
            padding: 10px 20px;
            background: #00d5ef;
            color: #07101c;
            text-decoration: none;
            border-radius: 7px;
            font-weight: bold;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        .empty-message {
            text-align: center;
            padding: 25px;
            color: #aaa;
        }
    </style>
</head>

<body>

<div class="leaderboard-container">

    <a href="dashboard.php" class="back-btn">← Dashboard</a>

    <div class="leaderboard-header">
        <h1>🏆 Code Rush Leaderboard</h1>
        <p>Compete, earn stars and reach the top!</p>
    </div>

    <div class="rank-card">
        <h2>Your Current Rank</h2>

        <p>
            <?php
            echo $currentRank > 0
                ? "#" . $currentRank
                : "Not Ranked";
            ?>
        </p>
    </div>

    <div class="table-wrapper">

        <table class="leaderboard-table">

            <thead>
                <tr>
                    <th>Rank</th>
                    <th>Player</th>
                    <th>⭐ Stars</th>
                    <th>⚡ Power</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($players)): ?>

                    <tr>
                        <td colspan="4" class="empty-message">
                            No players found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($players as $index => $player): ?>

                        <tr class="<?php echo ((int)$player["id"] === $currentPlayerId) ? "current-player" : ""; ?>">

                            <td>
                                <?php echo $index + 1; ?>
                                <?php
                                if ($index === 0) echo " 🥇";
                                elseif ($index === 1) echo " 🥈";
                                elseif ($index === 2) echo " 🥉";
                                ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($player["username"]); ?>

                                <?php
                                if ((int)$player["id"] === $currentPlayerId) {
                                    echo " (You)";
                                }
                                ?>
                            </td>

                            <td><?php echo (int)$player["total_stars"]; ?></td>

                            <td><?php echo (int)$player["total_power"]; ?></td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>
