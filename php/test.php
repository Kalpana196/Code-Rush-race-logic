
<?php
require_once __DIR__ . "/data_structures.php";

$results = [];

function addResult($name, $status, $details) {
    global $results;
    $results[] = [
        "name" => $name,
        "status" => $status,
        "details" => $details
    ];
}

// 1. ARRAY / QUESTION BANK
try {
    $bank = new QuestionBank();

    $bank->addQuestion(["question" => "What is an array?"]);
    $bank->addQuestion(["question" => "What is an index?"]);
    $bank->addQuestion(["question" => "What is traversal?"]);

    $randomQuestions = $bank->getRandomQuestions(2);

    addResult(
        "Array / Question Bank",
        $bank->size() === 3 && count($randomQuestions) === 2,
        "Questions stored: " . $bank->size() .
        " | Random questions selected: " . count($randomQuestions)
    );
} catch (Throwable $e) {
    addResult("Array / Question Bank", false, $e->getMessage());
}

// 2. STACK
try {
    $stack = new AnswerStack();

    $stack->push("Answer A");
    $stack->push("Answer B");

    $top = $stack->peek();
    $removed = $stack->pop();

    addResult(
        "Stack",
        $top === "Answer B" &&
        $removed === "Answer B" &&
        $stack->size() === 1,
        "Push, Peek and Pop operations tested successfully."
    );
} catch (Throwable $e) {
    addResult("Stack", false, $e->getMessage());
}

// 3. QUEUE
try {
    $queue = new QuestionQueue();

    $queue->enqueue("Question 1");
    $queue->enqueue("Question 2");
    $queue->enqueue("Question 3");

    $front = $queue->getFront();
    $removed = $queue->dequeue();
    $newFront = $queue->getFront();

    addResult(
        "Queue",
        $front === "Question 1" &&
        $removed === "Question 1" &&
        $newFront === "Question 2",
        "Enqueue, Front and Dequeue operations tested successfully."
    );
} catch (Throwable $e) {
    addResult("Queue", false, $e->getMessage());
}

// 4. LINKED LIST
try {
    $list = new ProgressLinkedList();

    $list->insert([
        "topic" => "Array",
        "level" => 1
    ]);

    $list->insert([
        "topic" => "Stack",
        "level" => 2
    ]);

    $found = $list->search("Array", 1);

    $list->delete("Stack", 2);

    $displayed = $list->display();

    addResult(
        "Linked List",
        $found !== null && count($displayed) === 1,
        "Insert, Search, Delete and Display operations tested successfully."
    );
} catch (Throwable $e) {
    addResult("Linked List", false, $e->getMessage());
}

// 5. TREE
try {
    $tree = new TopicTree();

    $root = $tree->getTree();
    $arrayTopic = $tree->findTopic("Array");

    addResult(
        "Tree",
        $root !== null &&
        count($root->children) === 5 &&
        $arrayTopic !== null &&
        count($arrayTopic->children) === 5,
        "Root, 5 topics and 5 levels per topic checked successfully."
    );
} catch (Throwable $e) {
    addResult("Tree", false, $e->getMessage());
}

$total = count($results);
$passed = 0;

foreach ($results as $result) {
    if ($result["status"]) {
        $passed++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Code Rush - DS Test</title>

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
            padding: 40px 7%;
        }

        h1 {
            text-align: center;
            color: #00e5ff;
            margin-bottom: 10px;
        }

        .subtitle {
            text-align: center;
            color: #aaa;
            margin-bottom: 35px;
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
            padding: 20px;
            margin-bottom: 15px;
        }

        .test-card h3 {
            margin-bottom: 10px;
        }

        .test-card p {
            color: #aaa;
            line-height: 1.6;
        }

        .passed {
            color: #00e676;
        }

        .failed {
            color: #ff5252;
        }

        .back {
            display: inline-block;
            margin-top: 25px;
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
    <p class="subtitle">Data Structures Implementation Test</p>

    <div class="summary">
        <h2><?php echo $passed; ?> / <?php echo $total; ?> Tests Passed</h2>
        <p>
            <?php
            echo $passed === $total
                ? "All five Data Structure tests passed."
                : "Some tests failed. Check the error details below.";
            ?>
        </p>
    </div>

    <?php foreach ($results as $result): ?>

        <div class="test-card">

            <h3 class="<?php echo $result["status"] ? "passed" : "failed"; ?>">
                <?php echo $result["status"] ? "✓ PASS" : "✗ FAIL"; ?>
                - <?php echo htmlspecialchars($result["name"]); ?>
            </h3>

            <p>
                <?php echo htmlspecialchars($result["details"]); ?>
            </p>

        </div>

    <?php endforeach; ?>

    <a href="../dashboard.php" class="back">Back to Dashboard</a>

</body>
</html>
