
<?php
session_start();

require_once __DIR__ . "/db.php";
require_once __DIR__ . "/data_structures.php";

$tests = [];

function testResult($name, $passed, $details) {
    global $tests;

    $tests[] = [
        "name" => $name,
        "passed" => $passed,
        "details" => $details
    ];
}

// DATABASE CONNECTION
testResult(
    "Database Connection",
    isset($conn) && $conn instanceof mysqli && !$conn->connect_error,
    isset($conn) && !$conn->connect_error
        ? "Connected to MySQL."
        : "Database connection failed."
);

// DATABASE TABLES
$requiredTables = [
    "players",
    "questions",
    "player_progress",
    "quiz_attempts"
];

foreach ($requiredTables as $table) {
    $safeTable = mysqli_real_escape_string($conn, $table);
    $query = mysqli_query($conn, "SHOW TABLES LIKE '$safeTable'");

    testResult(
        "Table: " . $table,
        $query && mysqli_num_rows($query) > 0,
        $query && mysqli_num_rows($query) > 0
            ? "Table exists."
            : "Table missing. Create it in phpMyAdmin."
    );
}

// DATA STRUCTURES
try {
    $bank = new QuestionBank();
    $bank->addQuestion(["question" => "Test 1"]);
    $bank->addQuestion(["question" => "Test 2"]);

    testResult(
        "Array / Question Bank",
        $bank->size() === 2 &&
        count($bank->getRandomQuestions(1)) === 1,
        "Question storage and random selection checked."
    );
} catch (Throwable $e) {
    testResult("Array / Question Bank", false, $e->getMessage());
}

try {
    $stack = new AnswerStack();
    $stack->push("A");
    $stack->push("B");

    $passed = $stack->pop() === "B" &&
              $stack->peek() === "A";

    testResult(
        "Stack",
        $passed,
        "Push, Pop and Peek checked."
    );
} catch (Throwable $e) {
    testResult("Stack", false, $e->getMessage());
}

try {
    $queue = new QuestionQueue();
    $queue->enqueue("Q1");
    $queue->enqueue("Q2");

    $passed = $queue->dequeue() === "Q1" &&
              $queue->getFront() === "Q2";

    testResult(
        "Queue",
        $passed,
        "Enqueue and Dequeue checked."
    );
} catch (Throwable $e) {
    testResult("Queue", false, $e->getMessage());
}

try {
    $list = new ProgressLinkedList();
    $list->insert(["topic" => "Array", "level" => 1]);
    $found = $list->search("Array", 1);
    $list->delete("Array", 1);

    testResult(
        "Linked List",
        $found !== null && $list->isEmpty(),
        "Insert, Search and Delete checked."
    );
} catch (Throwable $e) {
    testResult("Linked List", false, $e->getMessage());
}

try {
    $tree = new TopicTree();
    $root = $tree->getTree();

    $passed = count($root->children) === 5 &&
              $tree->findTopic("Array") !== null;

    testResult(
        "Tree",
        $passed,
        "Five topics and topic searching checked."
    );
} catch (Throwable $e) {
    testResult("Tree", false, $e->getMessage());
}

// QUESTION BANK JSON
$questionFile = dirname(__DIR__) . "/question_bank.json";
$questionData = null;
$jsonValid = false;

if (file_exists($questionFile)) {
    $jsonContent = file_get_contents($questionFile);
    $questionData = json_decode($jsonContent, true);
    $jsonValid = json_last_error() === JSON_ERROR_NONE &&
                 is_array($questionData);
}

testResult(
    "Question Bank JSON",
    $jsonValid,
    $jsonValid
        ? "Valid JSON file found."
        : "question_bank.json missing or invalid."
);

// CHECK ALL TOPICS AND LEVELS
$topics = ["Array", "Stack", "Queue", "Linked List", "Tree"];
$questionCount = 0;
$allLevelsPresent = $jsonValid;

if ($jsonValid) {
    foreach ($topics as $topic) {
        for ($level = 1; $level <= 5; $level++) {
            $questions = $questionData[$topic]["Level" . $level]["questions"] ?? null;

            if (!is_array($questions)) {
                $allLevelsPresent = false;
                continue;
            }

            $questionCount += count($questions);
        }
    }
}

testResult(
    "Topic and Level Question Data",
    $allLevelsPresent,
    "Total questions found in expected topic/level structure: " . $questionCount
);

$allFifty = $jsonValid;

if ($jsonValid) {
    foreach ($topics as $topic) {
        for ($level = 1; $level <= 5; $level++) {
            $questions = $questionData[$topic]["Level" . $level]["questions"] ?? [];

            if (!is_array($questions) || count($questions) !== 50) {
                $allFifty = false;
            }
        }
    }
}

testResult(
    "50 Questions Per Level",
    $allFifty,
    $allFifty
        ? "All 25 levels contain exactly 50 questions."
        : "One or more levels do not contain exactly 50 questions."
);

// CHECK QUESTION FORMAT
$formatValid = $jsonValid;

if ($jsonValid) {
    foreach ($topics as $topic) {
        for ($level = 1; $level <= 5; $level++) {
            $questions = $questionData[$topic]["Level" . $level]["questions"] ?? [];

            foreach ($questions as $question) {
                if (
                    !is_array($question) ||
                    empty($question["question"]) ||
                    empty($question["correct_answer"])
                ) {
                    $formatValid = false;
                    break 3;
                }

                if (
                    isset($question["options"]) &&
                    !is_array($question["options"])
                ) {
                    $formatValid = false;
                    break 3;
                }
            }
        }
    }
}

testResult(
    "Question Format",
    $formatValid,
    $formatValid
        ? "Question and answer fields checked."
        : "Some questions have missing or invalid fields."
);

// CHECK CURRENT LOGIN
$loggedIn = isset($_SESSION["player_id"]);

testResult(
    "Player Login Session",
    $loggedIn,
    $loggedIn
        ? "Logged-in player ID: " . (int)$_SESSION["player_id"]
        : "Login first to test player-related features."
);

// CHECK PLAYER RECORD
if ($loggedIn) {
    $playerId = (int)$_SESSION["player_id"];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, username, total_stars, total_power FROM players WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $playerId);
    mysqli_stmt_execute($stmt);
    $playerResult = mysqli_stmt_get_result($stmt);
    $player = mysqli_fetch_assoc($playerResult);

    testResult(
        "Player Database Record",
        $player !== null,
        $player
            ? "Player record found: " . $player["username"]
            : "Player record not found."
    );

    mysqli_stmt_close($stmt);
}

// CHECK QUIZ ATTEMPTS
if ($loggedIn) {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total FROM quiz_attempts WHERE player_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $playerId);
    mysqli_stmt_execute($stmt);
    $attemptResult = mysqli_stmt_get_result($stmt);
    $attemptData = mysqli_fetch_assoc($attemptResult);

    testResult(
        "Quiz Attempts Table",
        $attemptData !== null,
        $attemptData
            ? "Recorded attempts: " . $attemptData["total"]
            : "Could not read quiz attempts."
    );

    mysqli_stmt_close($stmt);
}

// CHECK DASHBOARD AND OTHER FILES
$root = dirname(__DIR__);

$requiredFiles = [
    "dashboard.php",
    "topics.html",
    "levels.html",
    "quiz.php",
    "leaderboard.php",
    "question_bank.json"
];

foreach ($requiredFiles as $file) {
    testResult(
        "File: " . $file,
        file_exists($root . "/" . $file),
        file_exists($root . "/" . $file)
            ? "File found."
            : "File missing."
    );
}

$total = count($tests);
$passed = 0;

foreach ($tests as $test) {
    if ($test["passed"]) {
        $passed++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Code Rush - Full Project Test</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    background: #080b18;
    color: white;
    font-family: Arial, sans-serif;
    padding: 35px 7%;
}

h1 {
    text-align: center;
    color: #00e5ff;
    margin-bottom: 10px;
}

.subtitle {
    text-align: center;
    color: #aaa;
    margin-bottom: 30px;
}

.summary {
    background: #111a30;
    border: 1px solid #263b60;
    border-radius: 12px;
    padding: 25px;
    text-align: center;
    margin-bottom: 25px;
}

.summary h2 {
    color: #00e5ff;
    margin-bottom: 10px;
}

.test-card {
    background: #111a30;
    border: 1px solid #263b60;
    border-radius: 10px;
    padding: 17px;
    margin-bottom: 12px;
}

.test-card h3 {
    margin-bottom: 8px;
}

.test-card p {
    color: #aaa;
    line-height: 1.5;
}

.pass {
    color: #00e676;
}

.fail {
    color: #ff5252;
}

.back {
    display: inline-block;
    margin-top: 20px;
    padding: 12px 22px;
    background: #00c8ff;
    color: #080b18;
    text-decoration: none;
    border-radius: 7px;
    font-weight: bold;
}
</style>
</head>

<body>

<h1>CODE RUSH</h1>
<p class="subtitle">Complete Project Verification</p>

<div class="summary">
    <h2><?php echo $passed; ?> / <?php echo $total; ?> Tests Passed</h2>
    <p>
        <?php echo $passed === $total
            ? "All automated checks passed."
            : "Some checks need attention. See the results below."; ?>
    </p>
</div>

<?php foreach ($tests as $test): ?>

<div class="test-card">
    <h3 class="<?php echo $test["passed"] ? "pass" : "fail"; ?>">
        <?php echo $test["passed"] ? "✓ PASS" : "✗ FAIL"; ?>
        - <?php echo htmlspecialchars($test["name"]); ?>
    </h3>

    <p><?php echo htmlspecialchars($test["details"]); ?></p>
</div>

<?php endforeach; ?>

<a class="back" href="../dashboard.php">Back to Dashboard</a>

</body>
</html>
