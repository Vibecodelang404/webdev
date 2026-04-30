<?php
require_once __DIR__ . '/bootstrap.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed.', 405);
}

$totalPosts = (int)$pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$totalInteractions = (int)$pdo->query("SELECT (SELECT COALESCE(SUM(likes),0) FROM posts) + (SELECT COUNT(*) FROM comments)")->fetchColumn();
$newsCount = (int)$pdo->query("SELECT COUNT(*) FROM posts WHERE type='news'")->fetchColumn();
$eventCount = (int)$pdo->query("SELECT COUNT(*) FROM posts WHERE type='event'")->fetchColumn();
$newsLikes = (int)$pdo->query("SELECT COALESCE(SUM(likes), 0) FROM posts WHERE type='news'")->fetchColumn();
$eventLikes = (int)$pdo->query("SELECT COALESCE(SUM(likes), 0) FROM posts WHERE type='event'")->fetchColumn();
$studentsCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$pendingStudents = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='student' AND status='pending'")->fetchColumn();

$comments = $pdo->query("SELECT comment_text FROM comments")->fetchAll(PDO::FETCH_ASSOC);
$badWords = ['stupid', 'idiot', 'hate', 'dumb', 'fake'];
$flaggedComments = 0;
foreach ($comments as $comment) {
    $text = strtolower($comment['comment_text']);
    foreach ($badWords as $word) {
        if (strpos($text, $word) !== false) {
            $flaggedComments++;
            break;
        }
    }
}

respond([
    'success' => true,
    'stats' => [
        'total_posts' => $totalPosts,
        'total_interactions' => $totalInteractions,
        'news_count' => $newsCount,
        'event_count' => $eventCount,
        'news_likes' => $newsLikes,
        'event_likes' => $eventLikes,
        'students_count' => $studentsCount,
        'pending_students' => $pendingStudents,
        'flagged_comments' => $flaggedComments,
    ],
]);
