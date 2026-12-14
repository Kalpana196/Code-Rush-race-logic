
<?php

// 1. ARRAY - Question Bank
class QuestionBank {
    private $questions = [];

    public function addQuestion($question) {
        $this->questions[] = $question;
    }

    public function getQuestions() {
        return $this->questions;
    }

    public function getRandomQuestions($limit = 10) {
        $questions = $this->questions;
        shuffle($questions);
        return array_slice($questions, 0, $limit);
    }

    public function size() {
        return count($this->questions);
    }
}

// 2. STACK - Answer History
class AnswerStack {
    private $items = [];

    public function push($answer) {
        $this->items[] = $answer;
    }

    public function pop() {
        if ($this->isEmpty()) {
            return null;
        }

        return array_pop($this->items);
    }

    public function peek() {
        if ($this->isEmpty()) {
            return null;
        }

        return $this->items[count($this->items) - 1];
    }

    public function isEmpty() {
        return count($this->items) === 0;
    }

    public function size() {
        return count($this->items);
    }
}

// 3. QUEUE - Question Processing
class QuestionQueue {
    private $items = [];
    private $front = 0;

    public function enqueue($question) {
        $this->items[] = $question;
    }

    public function dequeue() {
        if ($this->isEmpty()) {
            return null;
        }

        $question = $this->items[$this->front];
        $this->front++;

        return $question;
    }

    public function getFront() {
        return $this->isEmpty() ? null : $this->items[$this->front];
    }

    public function getRear() {
        return $this->isEmpty() ? null : $this->items[count($this->items) - 1];
    }

    public function isEmpty() {
        return $this->front >= count($this->items);
    }

    public function size() {
        return count($this->items) - $this->front;
    }
}

// 4. LINKED LIST - Player Progress
class ProgressNode {
    public $data;
    public $next;

    public function __construct($data) {
        $this->data = $data;
        $this->next = null;
    }
}

class ProgressLinkedList {
    private $head = null;

    public function insert($data) {
        $newNode = new ProgressNode($data);

        if ($this->head === null) {
            $this->head = $newNode;
            return;
        }

        $temp = $this->head;

        while ($temp->next !== null) {
            $temp = $temp->next;
        }

        $temp->next = $newNode;
    }

    public function search($topic, $level) {
        $temp = $this->head;

        while ($temp !== null) {
            if (
                $temp->data["topic"] === $topic &&
                (int)$temp->data["level"] === (int)$level
            ) {
                return $temp->data;
            }

            $temp = $temp->next;
        }

        return null;
    }

    public function delete($topic, $level) {
        if ($this->head === null) {
            return false;
        }

        if (
            $this->head->data["topic"] === $topic &&
            (int)$this->head->data["level"] === (int)$level
        ) {
            $this->head = $this->head->next;
            return true;
        }

        $temp = $this->head;

        while ($temp->next !== null) {
            if (
                $temp->next->data["topic"] === $topic &&
                (int)$temp->next->data["level"] === (int)$level
            ) {
                $temp->next = $temp->next->next;
                return true;
            }

            $temp = $temp->next;
        }

        return false;
    }

    public function display() {
        $result = [];
        $temp = $this->head;

        while ($temp !== null) {
            $result[] = $temp->data;
            $temp = $temp->next;
        }

        return $result;
    }

    public function isEmpty() {
        return $this->head === null;
    }
}

// 5. TREE - Topic and Level Hierarchy
class TopicTreeNode {
    public $name;
    public $children = [];

    public function __construct($name) {
        $this->name = $name;
    }

    public function addChild($child) {
        $this->children[] = $child;
    }
}

class TopicTree {
    private $root;

    public function __construct() {
        $this->root = new TopicTreeNode("Code Rush");

        $topics = [
            "Array",
            "Stack",
            "Queue",
            "Linked List",
            "Tree"
        ];

        foreach ($topics as $topic) {
            $topicNode = new TopicTreeNode($topic);

            for ($i = 1; $i <= 5; $i++) {
                $topicNode->addChild(
                    new TopicTreeNode("Level " . $i)
                );
            }

            $this->root->addChild($topicNode);
        }
    }

    public function getTree() {
        return $this->root;
    }

    public function findTopic($topicName) {
        foreach ($this->root->children as $topicNode) {
            if ($topicNode->name === $topicName) {
                return $topicNode;
            }
        }

        return null;
    }

    public function displayTree($node = null, $depth = 0) {
        if ($node === null) {
            $node = $this->root;
        }

        $result = str_repeat("  ", $depth) . $node->name . "\n";

        foreach ($node->children as $chiald) {
            $result .= $this->displayTree($child, $depth + 1);
        }

        return $result;
    }
}

?>
