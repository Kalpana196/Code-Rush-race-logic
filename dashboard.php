
<?php
session_start();

require_once __DIR__ . "/php/db.php";
require_once __DIR__ . "/php/data_structures.php";

if (!isset($_SESSION["player_id"])) {
    header("Location: login.html");
    exit();
}

$playerId = (int)$_SESSION["player_id"];

// PLAYER DETAILS
$stmt = mysqli_prepare(
    $conn,
    "SELECT username, total_stars, total_power
     FROM players
     WHERE id = ?"
);

if (!$stmt) {
    exit("Unable to load player details.");
}

mysqli_stmt_bind_param($stmt, "i", $playerId);
mysqli_stmt_execute($stmt);

$playerResult = mysqli_stmt_get_result($stmt);
$player = mysqli_fetch_assoc($playerResult);

mysqli_stmt_close($stmt);

if (!$player) {
    session_destroy();
    header("Location: login.html");
    exit();
}

// LINKED LIST - PLAYER PROGRESS
$progressList = new ProgressLinkedList();

$stmt = mysqli_prepare(
    $conn,
    "SELECT topic, level, stars_earned, power_earned, completed
     FROM player_progress
     WHERE player_id = ?
     ORDER BY topic, level"
);

if (!$stmt) {
    exit("Unable to load progress.");
}

mysqli_stmt_bind_param($stmt, "i", $playerId);
mysqli_stmt_execute($stmt);

$progressResult = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($progressResult)) {
    $progressList->insert($row);
}

mysqli_stmt_close($stmt);

$completedLevels = $progressList->display();

// TREE - TOPIC AND LEVEL HIERARCHY
$topicTree = new TopicTree();
$root = $topicTree->getTree();

$totalTopics = count($root->children);
$totalLevels = 0;

foreach ($root->children as $topicNode) {
    $totalLevels += count($topicNode->children);
}

// COMPLETION CALCULATION
$completedCount = 0;

foreach ($completedLevels as $progress) {
    if ((int)$progress["completed"] === 1) {
        $completedCount++;
    }
}

$percentage = $totalLevels > 0
    ? round(($completedCount / $totalLevels) * 100)
    : 0;

// RECENT QUIZ ATTEMPTS
$recentAttempts = [];

$stmt = mysqli_prepare(
    $conn,
    "SELECT topic, level, score, stars_earned, power_earned, attempted_at
     FROM quiz_attempts
     WHERE player_id = ?
     ORDER BY attempted_at DESC
     LIMIT 5"
);

if (!$stmt) {
    exit("Unable to load recent attempts.");
}

mysqli_stmt_bind_param($stmt, "i", $playerId);
mysqli_stmt_execute($stmt);

$attemptResult = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($attemptResult)) {
    $recentAttempts[] = $row;
}

mysqli_stmt_close($stmt);

// TOPIC COLORS
$topicColors = [
    "Array" => "#00eaff",
    "Stack" => "#ffbd59",
    "Queue" => "#54e69b",
    "Linked List" => "#bd8cff",
    "Tree" => "#ff7777"
];

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard - Code Rush</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        body {
            background: #080b18;
            color: white;
        }

        .dashboard {
            padding: 35px 7%;
            min-height: 100vh;
        }

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 35px;
        }

        .dashboard-header h1 {
            color: #00eaff;
        }

        .header-buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .header-btn {
            padding: 10px 20px;
            border-radius: 7px;
            text-decoration: none;
            color: white;
            font-weight: bold;
        }

        .logout-btn {
            background: #ff5555;
        }

        .leaderboard-btn {
            background: #00bcd4;
            color: #07101c;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 20px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: #111a30;
            padding: 25px;
            border: 1px solid #263b60;
            border-radius: 12px;
        }

        .stat-card h2 {
            color: #00eaff;
            margin-bottom: 12px;
            font-size: 19px;
        }

        .stat-card p {
            font-size: 25px;
            font-weight: bold;
        }

        .progress-section,
        .recent-section {
            margin-top: 35px;
        }

        .progress-section h2,
        .recent-section h2 {
            color: #00eaff;
            margin-bottom: 20px;
        }

        .progress-bar {
            background: #1b2942;
            height: 13px;
            border-radius: 20px;
            overflow: hidden;
            margin: 15px 0;
        }

        .progress-fill {
            height: 100%;
            background: #00eaff;
            width: <?php echo $percentage; ?>%;
            transition: width 0.5s ease;
        }

        .topics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 20px;
            margin-top: 25px;
        }

        .topic-card {
            background: #111a30;
            padding: 22px;
            border: 1px solid #263b60;
            border-radius: 12px;
            transition: 0.3s;
        }

        .topic-card:hover {
            transform: translateY(-5px);
            border-color: #00eaff;
        }

        .topic-card h3 {
            margin-bottom: 10px;
        }

        .topic-card a {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 18px;
            background: #00d5ef;
            color: #07101c;
            border-radius: 7px;
            text-decoration: none;
            font-weight: bold;
        }

        .topic-card a:hover {
            background: #00eaff;
        }

        .recent-card {
            background: #111a30;
            border: 1px solid #263b60;
            border-radius: 10px;
            padding: 18px;
            margin-bottom: 12px;
        }

        .recent-card p {
            margin: 6px 0;
        }

        .empty-message {
            color: #aaa;
            padding: 15px 0;
        }

        @media(max-width: 600px) {
            .dashboard {
                padding: 25px 5%;
            }

            .dashboard-header {
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>

<div class="dashboard">

    <div class="dashboard-header">

        <div>
            <h1>
                Welcome,
                <?php echo htmlspecialchars($player["username"]); ?>!
            </h1>

            <p>Ready for your next coding race?</p>
        </div>

        <div class="header-buttons">

            <a href="leaderboard.php"
               class="header-btn leaderboard-btn">
                🏆 Leaderboard
            </a>

            <a href="php/logout.php"
               class="header-btn logout-btn">
                Logout
            </a>

        </div>

    </div>

    <!-- PLAYER STATISTICS -->

    <div class="stats-grid">

        <div class="stat-card">
            <h2>⭐ Total Stars</h2>
            <p><?php echo (int)$player["total_stars"]; ?></p>
        </div>

        <div class="stat-card">
            <h2>⚡ Total Power</h2>
            <p><?php echo (int)$player["total_power"]; ?></p>
        </div>

        <div class="stat-card">
            <h2>🏆 Completed Levels</h2>
            <p>
                <?php echo $completedCount; ?>/<?php echo $totalLevels; ?>
            </p>
        </div>

        <div class="stat-card">
            <h2>📚 Topics</h2>
            <p><?php echo $totalTopics; ?></p>
        </div>

    </div>

    <!-- OVERALL PROGRESS -->

    <section class="progress-section">

        <h2>Overall Progress</h2>

        <p><?php echo $percentage; ?>% Completed</p>

        <div class="progress-bar">
            <div class="progress-fill"></div>
        </div>

    </section>

    <!-- TOPIC SELECTION -->

    <section class="progress-section">

        <h2>Choose Your Topic</h2>

        <div class="topics-grid">

            <?php foreach ($root->children as $topicNode): ?>

                <div class="topic-card">

                    <h3 style="color: <?php echo $topicColors[$topicNode->name] ?? '#00eaff'; ?>">

                        <?php echo htmlspecialchars($topicNode->name); ?>

                    </h3>

                    <p>
                        <?php echo count($topicNode->children); ?>
                        Levels Available
                    </p>

                    <a href="levels.html?topic=<?php echo urlencode($topicNode->name); ?>">
                        Start Race
                    </a>

                </div>

            <?php endforeach; ?>

        </div>

    </section>

    <!-- LINKED LIST PROGRESS -->

    <section class="recent-section">

        <h2>Completed Level Progress</h2>

        <?php if (empty($completedLevels)): ?>

            <p class="empty-message">
                No levels completed yet. Start your first race!
            </p>

        <?php else: ?>

            <?php foreach ($completedLevels as $progress): ?>

                <div class="recent-card">

                    <p>
                        <strong>
                            <?php echo htmlspecialchars($progress["topic"]); ?>
                        </strong>

                        - Level <?php echo (int)$progress["level"]; ?>
                    </p>

                    <p>
                        ⭐ <?php echo (int)$progress["stars_earned"]; ?>

                        | ⚡ <?php echo (int)$progress["power_earned"]; ?>
                    </p>

                    <p>
                        Status:

                        <?php
                        echo ((int)$progress["completed"] === 1)
                            ? "Completed"
                            : "In Progress";
                        ?>
                    </p>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

    <!-- RECENT QUIZ ATTEMPTS -->

    <section class="recent-section">

        <h2>Recent Quiz Attempts</h2>

        <?php if (empty($recentAttempts)): ?>

            <p class="empty-message">
                No quiz attempts available yet.
            </p>

        <?php else: ?>

            <?php foreach ($recentAttempts as $attempt): ?>

                <div class="recent-card">

                    <p>
                        <strong>
                            <?php echo htmlspecialchars($attempt["topic"]); ?>
                        </strong>

                        - Level <?php echo (int)$attempt["level"]; ?>
                    </p>

                    <p>
                        Score: <?php echo (int)$attempt["score"]; ?>/10
                    </p>

                    <p>
                        ⭐ <?php echo (int)$attempt["stars_earned"]; ?>

                        | ⚡ <?php echo (int)$attempt["power_earned"]; ?>
                    </p>

                    <p>
                        Date:
                        <?php echo htmlspecialchars($attempt["attempted_at"]); ?>
                    </p>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

</div>

</body>
</html>
