
<?php

require_once "data_structures.php";

function createQuizQueue($topic, $level) {

    $file = __DIR__ . "/../question_bank.json";

    if (!file_exists($file)) {
        die("Question bank not found.");
    }

    $data = json_decode(file_get_contents($file), true);

    if (!is_array($data)) {
        die("Invalid question bank JSON.");
    }

    $questions = $data[$topic]["levels"][(string)$level] ?? [];

    if (count($questions) < 10) {
        die("At least 10 questions are required.");
    }

    shuffle($questions);

    $selectedQuestions = array_slice($questions, 0, 10);

    $queue = new QuestionQueue();

    foreach ($selectedQuestions as $question) {
        $queue->enqueue($question);
    }

    return $queue;
}

?>
