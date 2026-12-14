
<?php
require_once __DIR__ . "/data_structures.php";

header("Content-Type: application/json; charset=UTF-8");

$topicTree = new TopicTree();
$root = $topicTree->getTree();

$topics = [];

foreach ($root->children as $topicNode) {
    $levels = [];

    foreach ($topicNode->children as $index => $levelNode) {
        $levels[] = [
            "number" => $index + 1,
            "name" => $levelNode->name
        ];
    }

    $topics[] = [
        "name" => $topicNode->name,
        "levels" => $levels
    ];
}

echo json_encode([
    "success" => true,
    "topics" => $topics
]);
exit;
