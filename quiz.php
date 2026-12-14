
<?php
session_start();

require_once __DIR__ . "/php/db.php";
require_once __DIR__ . "/php/data_structures.php";

if (!isset($_SESSION["player_id"])) {
    header("Location: login.html");
    exit();
}

$playerId = (int)$_SESSION["player_id"];

$allowedTopics = ["Array", "Stack", "Queue", "Linked List", "Tree"];

$topic = trim($_GET["topic"] ?? $_POST["topic"] ?? "");
$level = (int)($_GET["level"] ?? $_POST["level"] ?? 0);

if (!in_array($topic, $allowedTopics, true) || $level < 1 || $level > 5) {
    exit("Invalid topic or level.");
}

$questionFile = __DIR__ . "/question_bank.json";

if (!file_exists($questionFile)) {
    exit("Question bank file not found.");
}

$bank = json_decode(file_get_contents($questionFile), true);

if (!is_array($bank) || !isset($bank[$topic]["Level" . $level]["questions"])) {
    exit("Questions not found for this topic and level.");
}

$allQuestions = $bank[$topic]["Level" . $level]["questions"];

if (!is_array($allQuestions) || count($allQuestions) < 10) {
    exit("At least 10 questions are required in this level.");
}

function cleanQuestion($question) {
    $question = (string)$question;
    $question = preg_replace('/\s*\(Question\s+\d+\)\s*/i', ' ', $question);
    return trim($question);
}

function getQuestionOptions($question) {
    if (isset($question["options"]) && is_array($question["options"])) {
        return $question["options"];
    }

    return [];
}

function getCorrectAnswer($question) {
    $correct = trim((string)($question["correct_answer"] ?? ""));
    $options = getQuestionOptions($question);

    if (array_key_exists($correct, $options)) {
        return trim((string)$options[$correct]);
    }

    foreach ($options as $option) {
        if (strcasecmp(trim((string)$option), $correct) === 0) {
            return trim((string)$option);
        }
    }

    return $correct;
}

function getQuestionType($question) {
    $type = trim((string)($question["type"] ?? "Question"));

    $types = [
        "MCQ" => "Multiple Choice Question",
        "OUTPUT" => "Predict the Output",
        "PREDICT OUTPUT" => "Predict the Output",
        "PREDICT_OUTPUT" => "Predict the Output",
        "BUG" => "Find the Bug",
        "FIND BUG" => "Find the Bug",
        "FIND_BUG" => "Find the Bug"
    ];

    $key = strtoupper($type);

    return $types[$key] ?? $type;
}

function getQuestionCode($question) {
    $fields = [
        "code",
        "code_snippet",
        "program",
        "snippet",
        "code_block"
    ];

    foreach ($fields as $field) {
        if (isset($question[$field]) && is_string($question[$field]) && trim($question[$field]) !== "") {
            return $question[$field];
        }
    }

    return "";
}

$questionBank = new QuestionBank();

foreach ($allQuestions as $question) {
    $questionBank->addQuestion($question);
}

$selectedQuestions = $questionBank->getRandomQuestions(10);

$questionQueue = new QuestionQueue();

foreach ($selectedQuestions as $question) {
    $questionQueue->enqueue($question);
}

$selectedQuestions = [];

while (!$questionQueue->isEmpty()) {
    $selectedQuestions[] = $questionQueue->dequeue();
}

$result = null;
$review = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_SESSION["quiz_questions"]) ||
        !isset($_SESSION["quiz_start_time"]) ||
        ($_SESSION["quiz_topic"] ?? "") !== $topic ||
        (int)($_SESSION["quiz_level"] ?? 0) !== $level
    ) {
        exit("Quiz session expired. Please start again.");
    }

    $questions = $_SESSION["quiz_questions"];
    $answers = $_POST["answers"] ?? [];

    if (!is_array($answers)) {
        $answers = [];
    }

    $answerStack = new AnswerStack();
    $score = 0;

    foreach ($questions as $index => $question) {

        $userAnswer = trim((string)($answers[$index] ?? ""));
        $correctAnswer = getCorrectAnswer($question);

        $isCorrect = (
            $userAnswer !== "" &&
            strcasecmp($userAnswer, $correctAnswer) === 0
        );

        if ($isCorrect) {
            $score++;
        }

        $answerStack->push([
            "question" => cleanQuestion($question["question"] ?? ""),
            "type" => getQuestionType($question),
            "code" => getQuestionCode($question),
            "user_answer" => $userAnswer === "" ? "Not answered" : $userAnswer,
            "correct_answer" => $correctAnswer,
            "is_correct" => $isCorrect,
            "explanation" => $question["explanation"] ?? ""
        ]);
    }

    while (!$answerStack->isEmpty()) {
        $review[] = $answerStack->pop();
    }

    $review = array_reverse($review);

    $timeTaken = max(0, time() - (int)$_SESSION["quiz_start_time"]);
    $stars = $score * 2;
    $power = max(0, ($score * 10) - intdiv($timeTaken, 10));

    mysqli_begin_transaction($conn);

    try {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO quiz_attempts
            (player_id, topic, level, score, stars_earned, power_earned, time_taken)
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        if (!$stmt) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $stmt,
            "isiiiii",
            $playerId,
            $topic,
            $level,
            $score,
            $stars,
            $power,
            $timeTaken
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception(mysqli_stmt_error($stmt));
        }

        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE players
             SET total_stars = total_stars + ?,
                 total_power = total_power + ?
             WHERE id = ?"
        );

        if (!$stmt) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param($stmt, "iii", $stars, $power, $playerId);

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception(mysqli_stmt_error($stmt));
        }

        mysqli_stmt_close($stmt);

        $completed = ($score >= 5) ? 1 : 0;

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO player_progress
            (player_id, topic, level, stars_earned, power_earned, completed)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
            stars_earned = stars_earned + VALUES(stars_earned),
            power_earned = power_earned + VALUES(power_earned),
            completed = GREATEST(completed, VALUES(completed))"
        );

        if (!$stmt) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $stmt,
            "isiiii",
            $playerId,
            $topic,
            $level,
            $stars,
            $power,
            $completed
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception(mysqli_stmt_error($stmt));
        }

        mysqli_stmt_close($stmt);

        mysqli_commit($conn);

        $result = [
            "score" => $score,
            "stars" => $stars,
            "power" => $power,
            "time" => $timeTaken
        ];

        unset(
            $_SESSION["quiz_questions"],
            $_SESSION["quiz_start_time"],
            $_SESSION["quiz_topic"],
            $_SESSION["quiz_level"]
        );

    } catch (Throwable $e) {
        mysqli_rollback($conn);
        exit("Unable to save quiz result: " . htmlspecialchars($e->getMessage()));
    }

} else {

    $_SESSION["quiz_questions"] = $selectedQuestions;
    $_SESSION["quiz_start_time"] = time();
    $_SESSION["quiz_topic"] = $topic;
    $_SESSION["quiz_level"] = $level;
}

$displayQuestions = (
    $_SERVER["REQUEST_METHOD"] === "POST"
) ? [] : $selectedQuestions;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Code Rush Quiz</title>
    <link rel="stylesheet" href="css/style.css">

    <style>
        body {
            background: #080b18;
            color: white;
        }

        .quiz-container {
            max-width: 950px;
            margin: 40px auto;
            padding: 25px;
        }

        .quiz-header {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        .quiz-header h1 {
            color: #00eaff;
        }

        .timer {
            color: #00eaff;
            font-size: 20px;
            font-weight: bold;
        }

        .question-card {
            background: #111a30;
            border: 1px solid #263b60;
            border-radius: 12px;
            padding: 22px;
            margin-bottom: 20px;
        }

        .question-card h3 {
            margin-bottom: 15px;
            color: #00eaff;
        }

        .question-type {
            display: inline-block;
            background: #24204b;
            color: #b9a7ff;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            margin-bottom: 15px;
        }

        .question-text {
            font-size: 16px;
            line-height: 1.7;
            margin-bottom: 15px;
        }

        .code-box {
            background: #080d1b;
            border: 1px solid #00a9c7;
            border-radius: 9px;
            padding: 18px;
            margin: 15px 0;
            overflow-x: auto;
        }

        .code-box pre {
            color: #70eaff;
            font-family: Consolas, monospace;
            font-size: 14px;
            line-height: 1.7;
            white-space: pre-wrap;
            margin: 0;
        }

        .option {
            display: block;
            background: #1a2945;
            padding: 12px;
            margin: 10px 0;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.3s;
        }

        .option:hover {
            background: #263d63;
        }

        .option input {
            margin-right: 10px;
        }

        .answer-input {
            width: 100%;
            box-sizing: border-box;
            padding: 13px;
            background: #080d1b;
            border: 1px solid #263b60;
            border-radius: 8px;
            color: white;
            outline: none;
            margin-top: 10px;
        }

        .answer-input:focus {
            border-color: #00eaff;
        }

        .submit-btn, .back-btn {
            display: inline-block;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            background: #00d5ef;
            color: #07101c;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
            margin-top: 15px;
        }

        .result-card {
            background: #111a30;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            border: 1px solid #00eaff;
        }

        .result-card h1 {
            color: #00eaff;
        }

        .review-card {
            background: #111a30;
            padding: 18px;
            border-radius: 10px;
            margin: 15px 0;
        }

        .correct {
            color: #54e69b;
        }

        .incorrect {
            color: #ff7777;
        }
    </style>
</head>

<body>

<div class="quiz-container">

<?php if ($result !== null): ?>

    <div class="result-card">
        <h1>Quiz Completed!</h1>
        <h2><?php echo htmlspecialchars($topic); ?> - Level <?php echo $level; ?></h2>

        <h2>Score: <?php echo $result["score"]; ?>/10</h2>
        <h3>⭐ Stars Earned: <?php echo $result["stars"]; ?></h3>
        <h3>⚡ Power Earned: <?php echo $result["power"]; ?></h3>
        <p>Time Taken: <?php echo $result["time"]; ?> seconds</p>

        <a href="dashboard.php" class="back-btn">Dashboard</a>
        <a href="levels.html?topic=<?php echo urlencode($topic); ?>" class="back-btn">Levels</a>
    </div>

    <h2>Answer Review</h2>

    <?php foreach ($review as $index => $item): ?>
        <div class="review-card">
            <h3>Question <?php echo $index + 1; ?></h3>

            <p class="question-type">
                <?php echo htmlspecialchars($item["type"]); ?>
            </p>

            <p><?php echo htmlspecialchars($item["question"]); ?></p>

            <?php if ($item["code"] !== ""): ?>
                <div class="code-box">
                    <pre><?php echo htmlspecialchars($item["code"]); ?></pre>
                </div>
            <?php endif; ?>

            <p>
                Your Answer:
                <span class="<?php echo $item["is_correct"] ? "correct" : "incorrect"; ?>">
                    <?php echo htmlspecialchars($item["user_answer"]); ?>
                </span>
            </p>

            <p class="correct">
                Correct Answer: <?php echo htmlspecialchars($item["correct_answer"]); ?>
            </p>

            <p>
                Explanation:
                <?php echo htmlspecialchars($item["explanation"]); ?>
            </p>
        </div>
    <?php endforeach; ?>

<?php else: ?>

    <div class="quiz-header">
        <div>
            <h1>Code Rush</h1>
            <p>
                <?php echo htmlspecialchars($topic); ?>
                - Level <?php echo $level; ?>
            </p>
        </div>

        <div class="timer">
            Time: <span id="timer">00:00</span>
        </div>
    </div>

    <form method="POST" id="quizForm">

        <input type="hidden" name="topic" value="<?php echo htmlspecialchars($topic); ?>">
        <input type="hidden" name="level" value="<?php echo $level; ?>">

        <?php foreach ($displayQuestions as $index => $question): ?>

            <div class="question-card">

                <h3>Question <?php echo $index + 1; ?></h3>

                <span class="question-type">
                    <?php echo htmlspecialchars(getQuestionType($question)); ?>
                </span>

                <p class="question-text">
                    <?php echo htmlspecialchars(cleanQuestion($question["question"] ?? "")); ?>
                </p>

                <?php
                $options = getQuestionOptions($question);
                $code = getQuestionCode($question);
                ?>

                <?php if ($code !== ""): ?>
                    <div class="code-box">
                        <pre><?php echo htmlspecialchars($code); ?></pre>
                    </div>
                <?php endif; ?>

                <?php if (!empty($options)): ?>

                    <?php foreach ($options as $key => $option): ?>
                        <label class="option">
                            <input
                                type="radio"
                                name="answers[<?php echo $index; ?>]"
                                value="<?php echo htmlspecialchars((string)$option); ?>"
                            >
                            <?php echo htmlspecialchars((string)$option); ?>
                        </label>
                    <?php endforeach; ?>

                <?php else: ?>

                    <input
                        type="text"
                        class="answer-input"
                        name="answers[<?php echo $index; ?>]"
                        placeholder="Enter your answer"
                        autocomplete="off"
                    >

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

        <button type="submit" class="submit-btn">
            Submit Quiz
        </button>

    </form>

    <script>
        let seconds = 0;
        const timerElement = document.getElementById("timer");
        const quizForm = document.getElementById("quizForm");

        const timer = setInterval(function() {
            seconds++;

            const minutes = Math.floor(seconds / 60);
            const remainingSeconds = seconds % 60;

            timerElement.textContent =
                String(minutes).padStart(2, "0") + ":" +
                String(remainingSeconds).padStart(2, "0");
        }, 1000);

        quizForm.addEventListener("submit", function() {
            clearInterval(timer);
        });
    </script>

<?php endif; ?>

</div>

</body>
</html>
