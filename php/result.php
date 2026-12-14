
<?php
session_start();

if (!isset($_SESSION["player_id"])) {
    header("Location: login.html");
    exit;
}

$result = $_SESSION["quiz_result"] ?? null;

if (!$result) {
    exit("No quiz result found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Result - Code Rush</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            background: #080b18;
            color: white;
            font-family: Arial, sans-serif;
            text-align: center;
            padding: 40px 20px;
        }

        .result-card {
            max-width: 600px;
            margin: 40px auto;
            padding: 30px;
            background: #11172b;
            border: 1px solid #343b5c;
            border-radius: 16px;
        }

        .result-card h1 {
            color: #a855f7;
        }

        .result-card p {
            font-size: 18px;
            margin: 15px;
        }

        .history {
            text-align: left;
            margin-top: 30px;
        }

        .history-item {
            padding: 12px;
            margin: 10px 0;
            background: #1b2340;
            border-radius: 8px;
        }

        .correct {
            color: #4ade80;
        }

        .wrong {
            color: #f87171;
        }

        a {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 25px;
            background: #9333ea;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }
    </style>
</head>

<body>

<div class="result-card">

    <h1>QUIZ COMPLETED!</h1>

    <p>Topic: <?= htmlspecialchars($result["topic"]) ?></p>
    <p>Level: <?= (int)$result["level"] ?></p>
    <p>Score: <?= (int)$result["score"] ?>/10</p>
    <p>Stars Earned: <?= (int)$result["stars"] ?></p>
    <p>Power Earned: <?= (int)$result["power"] ?></p>
    <p>Time Taken: <?= (int)$result["time"] ?> seconds</p>

    <div class="history">
        <h2>Answer History</h2>

        <?php foreach ($result["answer_history"] as $item): ?>

            <div class="history-item">

                <p>
                    <?= htmlspecialchars($item["question"]) ?>
                </p>

                <p>
                    Your Answer:
                    <?= htmlspecialchars($item["selected"]) ?>
                </p>

                <p>
                    Correct Answer:
                    <?= htmlspecialchars($item["correct"]) ?>
                </p>

                <strong class="<?= $item["is_correct"] ? 'correct' : 'wrong' ?>">
                    <?= $item["is_correct"] ? "Correct" : "Incorrect" ?>
                </strong>

            </div>

        <?php endforeach; ?>

    </div>

    <a href="topics.html">Play Again</a>

</div>

</body>
</html>
