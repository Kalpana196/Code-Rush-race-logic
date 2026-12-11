
<?php
session_start();

include "php/db.php";

if (!isset($_SESSION["player_id"])) {
    header("Location: login.html");
    exit();
}

$playerId = $_SESSION["player_id"];

$allowedTopics = ["Array", "Stack", "Queue", "Linked List", "Tree"];

$topic = $_GET["topic"] ?? "";
$level = (int)($_GET["level"] ?? 0);

if (!in_array($topic, $allowedTopics, true) || $level < 1 || $level > 5) {
    exit("Invalid topic or level selected.");
}

$bankFile = __DIR__ . "/question_bank.json";

if (!file_exists($bankFile)) {
    exit("Question bank file not found.");
}

$bank = json_decode(file_get_contents($bankFile), true);

if (!is_array($bank) || !isset($bank[$topic]["Level" . $level]["questions"])) {
    exit("Questions not found for this topic and level.");
}

function cleanAnswer($answer) {
    $answer = strtolower(trim((string)$answer));
    return preg_replace('/\s+/', ' ', $answer);
}

/* REMOVE QUESTION BANK SERIAL NUMBERS */

function cleanQuestionText($question) {
    return trim(preg_replace('/\s*\(Question\s*\d+\)/i', '', (string)$question));
}

function getQuestionType($question, $levelType) {
    return strtoupper($question["type"] ?? $question["question_type"] ?? $levelType);
}

$levelData = $bank[$topic]["Level" . $level];
$levelType = strtoupper($levelData["type"] ?? "MIXED");
$allQuestions = $levelData["questions"];

if (!is_array($allQuestions) || count($allQuestions) < 10) {
    exit("This level must contain at least 10 questions.");
}

/* START QUIZ */

if ($_SERVER["REQUEST_METHOD"] === "GET" && !isset($_GET["result"])) {

    shuffle($allQuestions);

    $_SESSION["active_quiz"] = [
        "topic" => $topic,
        "level" => $level,
        "questions" => array_slice($allQuestions, 0, 10),
        "start_time" => time()
    ];
}

/* CHECK ANSWERS */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_SESSION["active_quiz"]) ||
        $_SESSION["active_quiz"]["topic"] !== $topic ||
        $_SESSION["active_quiz"]["level"] !== $level
    ) {
        exit("Quiz session expired. Please start again.");
    }

    $questions = $_SESSION["active_quiz"]["questions"];
    $answers = $_POST["answers"] ?? [];
    $score = 0;
    $results = [];

    foreach ($questions as $index => $question) {

        $correctAnswer = $question["correct_answer"] ?? "";
        $userAnswer = $answers[$index] ?? "";

        $isCorrect = false;

        if (isset($question["options"]) && is_array($question["options"])) {

            $correctOption = strtoupper(trim((string)$correctAnswer));
            $selectedOption = strtoupper(trim((string)$userAnswer));

            if (
                isset($question["options"][$correctOption]) &&
                cleanAnswer($question["options"][$correctOption]) === cleanAnswer($userAnswer)
            ) {
                $isCorrect = true;
            } elseif ($selectedOption === $correctOption) {
                $isCorrect = true;
            } else {
                foreach ($question["options"] as $key => $option) {
                    if (
                        strtoupper((string)$key) === $correctOption &&
                        cleanAnswer($option) === cleanAnswer($userAnswer)
                    ) {
                        $isCorrect = true;
                        break;
                    }
                }
            }

        } else {
            $isCorrect = cleanAnswer($correctAnswer) === cleanAnswer($userAnswer);
        }

        if ($isCorrect) {
            $score++;
        }

        $results[] = [
            "question" => cleanQuestionText($question["question"] ?? ""),
            "your_answer" => $userAnswer,
            "correct_answer" => $correctAnswer,
            "is_correct" => $isCorrect,
            "explanation" => $question["explanation"] ?? ""
        ];
    }

    $timeTaken = max(0, time() - $_SESSION["active_quiz"]["start_time"]);

    $starsEarned = $score * 2;
    $powerEarned = max(0, ($score * 10) - intdiv($timeTaken, 10));

    mysqli_begin_transaction($conn);

    try {

        $query = "INSERT INTO quiz_attempts
                  (player_id, topic, level, score, stars_earned, power_earned, time_taken)
                  VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param(
            $stmt,
            "isiiiii",
            $playerId,
            $topic,
            $level,
            $score,
            $starsEarned,
            $powerEarned,
            $timeTaken
        );
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $query = "UPDATE players
                  SET total_stars = total_stars + ?,
                      total_power = total_power + ?
                  WHERE id = ?";

        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "iii", $starsEarned, $powerEarned, $playerId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $query = "INSERT INTO player_progress
                  (player_id, topic, level, stars_earned, power_earned, completed)
                  VALUES (?, ?, ?, ?, ?, 1)
                  ON DUPLICATE KEY UPDATE
                  stars_earned = GREATEST(stars_earned, VALUES(stars_earned)),
                  power_earned = GREATEST(power_earned, VALUES(power_earned)),
                  completed = 1";

        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param(
            $stmt,
            "isiii",
            $playerId,
            $topic,
            $level,
            $starsEarned,
            $powerEarned
        );
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);

    } catch (Throwable $error) {

        mysqli_rollback($conn);
        exit("Could not save quiz result. Please try again.");
    }

    $_SESSION["quiz_result"] = [
        "score" => $score,
        "stars" => $starsEarned,
        "power" => $powerEarned,
        "time" => $timeTaken,
        "details" => $results
    ];

    unset($_SESSION["active_quiz"]);

    header("Location: quiz.php?topic=" . urlencode($topic) . "&level=" . $level . "&result=1");
    exit();
}

/* SHOW RESULT */

if (isset($_GET["result"])) {

    if (!isset($_SESSION["quiz_result"])) {
        exit("No quiz result found. Please start a new quiz.");
    }

    $result = $_SESSION["quiz_result"];
    unset($_SESSION["quiz_result"]);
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
                font-family: Arial, sans-serif;
                background: #10101d;
                color: white;
                padding: 30px 15px;
            }

            .result-box {
                max-width: 700px;
                margin: 40px auto;
                padding: 30px;
                background: #1d1d32;
                border-radius: 15px;
                text-align: center;
            }

            .result-box h1 {
                color: #00e5ff;
            }

            .result-stats {
                display: flex;
                justify-content: center;
                flex-wrap: wrap;
                gap: 15px;
                margin: 25px 0;
            }

            .stat {
                background: #292945;
                padding: 18px;
                border-radius: 10px;
                min-width: 120px;
            }

            .review {
                text-align: left;
                margin-top: 30px;
            }

            .review-item {
                background: #292945;
                padding: 15px;
                margin: 12px 0;
                border-radius: 10px;
            }

            .correct {
                color: #55e69a;
            }

            .wrong {
                color: #ff7777;
            }

            .result-button {
                display: inline-block;
                margin: 10px;
                padding: 12px 22px;
                background: #00c8e5;
                color: #10101d;
                text-decoration: none;
                border-radius: 8px;
                font-weight: bold;
            }
        </style>
    </head>

    <body>

        <div class="result-box">

            <h1>Quiz Completed!</h1>
            <h2><?php echo htmlspecialchars($topic); ?> - Level <?php echo $level; ?></h2>

            <div class="result-stats">

                <div class="stat">
                    <h2><?php echo $result["score"]; ?>/10</h2>
                    <p>Correct Answers</p>
                </div>

                <div class="stat">
                    <h2><?php echo $result["stars"]; ?></h2>
                    <p>Stars Earned</p>
                </div>

                <div class="stat">
                    <h2><?php echo $result["power"]; ?></h2>
                    <p>Power Earned</p>
                </div>

            </div>

            <p>Time Taken: <?php echo $result["time"]; ?> seconds</p>

            <div class="review">
                <h2>Answer Review</h2>

                <?php foreach ($result["details"] as $index => $item) { ?>

                    <div class="review-item">

                        <h3>Question <?php echo $index + 1; ?></h3>

                        <p><?php echo htmlspecialchars($item["question"]); ?></p>

                        <p>
                            Your Answer:
                            <?php echo htmlspecialchars((string)$item["your_answer"]); ?>
                        </p>

                        <p>
                            Correct Answer:
                            <?php echo htmlspecialchars((string)$item["correct_answer"]); ?>
                        </p>

                        <strong class="<?php echo $item["is_correct"] ? "correct" : "wrong"; ?>">
                            <?php echo $item["is_correct"] ? "Correct" : "Incorrect"; ?>
                        </strong>

                        <?php if ($item["explanation"] !== "") { ?>
                            <p>
                                Explanation:
                                <?php echo htmlspecialchars($item["explanation"]); ?>
                            </p>
                        <?php } ?>

                    </div>

                <?php } ?>
            </div>

            <a class="result-button" href="levels.html?topic=<?php echo urlencode($topic); ?>">
                Back to Levels
            </a>

            <a class="result-button" href="dashboard.php">
                Dashboard
            </a>

        </div>

    </body>
    </html>

    <?php
    exit();
}

/* SHOW QUIZ */

if (!isset($_SESSION["active_quiz"])) {
    exit("Quiz could not be loaded. Please try again.");
}

$questions = $_SESSION["active_quiz"]["questions"];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Play Quiz - Code Rush</title>
    <link rel="stylesheet" href="css/style.css">

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #10101d;
            color: white;
            padding: 25px 15px;
        }

        .quiz-container {
            max-width: 850px;
            margin: 30px auto;
        }

        .quiz-header {
            background: #1d1d32;
            padding: 22px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .question-card {
            background: #1d1d32;
            padding: 22px;
            border-radius: 12px;
            margin-bottom: 18px;
        }

        .question-card pre {
            background: #10101d;
            padding: 15px;
            border-radius: 8px;
            overflow-x: auto;
            color: #00e5ff;
            white-space: pre-wrap;
        }

        .option {
            display: block;
            background: #292945;
            padding: 13px;
            margin: 10px 0;
            border-radius: 8px;
            cursor: pointer;
        }

        .option input {
            margin-right: 10px;
        }

        .answer-input {
            width: 100%;
            padding: 12px;
            margin-top: 12px;
            border: 1px solid #555;
            border-radius: 8px;
            background: #10101d;
            color: white;
            box-sizing: border-box;
        }

        .submit-button {
            padding: 14px 28px;
            background: #00d5ee;
            color: #10101d;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            font-size: 16px;
        }

        .timer {
            color: #00e5ff;
            font-weight: bold;
            float: right;
        }
    </style>
</head>

<body>

    <div class="quiz-container">

        <div class="quiz-header">
            <span class="timer">Time: <span id="timer">0</span> sec</span>
            <h1><?php echo htmlspecialchars($topic); ?></h1>
            <h2>Level <?php echo $level; ?></h2>
            <p>Answer all 10 questions. Each correct answer earns 2 stars.</p>
        </div>

        <form method="POST" id="quizForm">

            <?php foreach ($questions as $index => $question) {

                $questionText = cleanQuestionText($question["question"] ?? "Question not available");
                $options = $question["options"] ?? [];
                $code = $question["code"] ?? $question["code_snippet"] ?? $question["program"] ?? "";
                $type = getQuestionType($question, $levelType);

            ?>

                <div class="question-card">

                    <h3>Question <?php echo $index + 1; ?> of 10</h3>

                    <p><?php echo htmlspecialchars($questionText); ?></p>

                    <?php if ($code !== "") { ?>
                        <pre><?php echo htmlspecialchars($code); ?></pre>
                    <?php } ?>

                    <?php if (is_array($options) && count($options) > 0) { ?>

                        <?php foreach ($options as $key => $option) { ?>

                            <label class="option">
                                <input
                                    type="radio"
                                    name="answers[<?php echo $index; ?>]"
                                    value="<?php echo htmlspecialchars((string)$key); ?>"
                                    required
                                >
                                <?php echo htmlspecialchars((string)$key); ?>.
                                <?php echo htmlspecialchars((string)$option); ?>
                            </label>

                        <?php } ?>

                    <?php } else { ?>

                        <label>
                            Your Answer:
                            <input
                                class="answer-input"
                                type="text"
                                name="answers[<?php echo $index; ?>]"
                                placeholder="Enter your answer"
                                required
                            >
                        </label>

                    <?php } ?>

                </div>

            <?php } ?>

            <button type="submit" class="submit-button">
                Submit Quiz
            </button>

        </form>

    </div>

    <script>
        let seconds = 0;

        setInterval(function() {
            seconds++;
            document.getElementById("timer").textContent = seconds;
        }, 1000);
    </script>

</body>
</html>
