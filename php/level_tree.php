
<?php

require_once __DIR__ . "/data_structures.php";

header("Content-Type: application/json; charset=UTF-8");

$allowedTopics = ["Array", "Stack", "Queue", "Linked List", "Tree"];

$topic = $_GET["topic"] ?? "";

if (!in_array($topic, $allowedTopics, true)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid topic",
        "levels" => []
    ]);
    exit;
}

$topicTree = new TopicTree();
$root = $topicTree->getTree();

$levels = [];

foreach ($root->children as $topicNode) {

    if ($topicNode->name === $topic) {

        foreach ($topicNode->children as $index => $levelNode) {

            $levelTypes = [
                "MCQ",
                "PREDICT THE OUTPUT",
                "FIND THE BUG",
                "MIXED QUESTIONS",
                "MIXED QUESTIONS"
            ];

            $descriptions = [
                "Test your basic concepts with multiple-choice questions.",
                "Predict the output of different code snippets.",
                "Find errors in code and test your debugging skills.",
                "Solve a combination of different question types.",
                "Take on the final mixed-question challenge."
            ];

            $levels[] = [
                "number" => $index + 1,
                "name" => $levelNode->name,
                "type" => $levelTypes[$index],
                "description" => $descriptions[$index]
            ];
        }

        break;
    }
}

echo json_encode([
    "success" => true,
    "topic" => $topic,
    "levels" => $levels
]);

exit;
