<?php
require_once __DIR__ . '/bootstrap.php';

require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    fail('Method not allowed.', 405);
}

$postsStmt = $pdo->query("SELECT * FROM posts WHERE created_at <= NOW() ORDER BY created_at DESC");
$posts = array_map('format_post', $postsStmt->fetchAll(PDO::FETCH_ASSOC));

$commentCounts = [];
if (!empty($posts)) {
    $postIds = array_column($posts, 'id');
    $placeholders = implode(',', array_fill(0, count($postIds), '?'));
    $stmt = $pdo->prepare("SELECT post_id, COUNT(*) AS total FROM comments WHERE post_id IN ($placeholders) GROUP BY post_id");
    $stmt->execute($postIds);
    $commentCounts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

foreach ($posts as &$post) {
    $post['comment_count'] = (int)($commentCounts[$post['id']] ?? 0);
}
unset($post);

$userId = (int)$_SESSION['user_id'];
$likedPosts = $pdo->prepare("SELECT post_id, reaction FROM post_likes WHERE user_id = ?");
$likedPosts->execute([$userId]);

$likedComments = $pdo->prepare("SELECT comment_id, reaction FROM comment_likes WHERE user_id = ?");
$likedComments->execute([$userId]);

$bulletins = [];
$xmlPath = __DIR__ . '/../data/announcements.xml';
if (file_exists($xmlPath)) {
    $xml = simplexml_load_file($xmlPath);
    foreach ($xml->announcement as $item) {
        $bulletins[] = [
            'id' => (string)$item->id,
            'category' => (string)$item->category,
            'title' => (string)$item->title,
            'date' => (string)$item->date,
            'description' => (string)$item->description,
        ];
    }
}

respond([
    'success' => true,
    'posts' => $posts,
    'user_reactions' => [
        'posts' => $likedPosts->fetchAll(PDO::FETCH_KEY_PAIR),
        'comments' => $likedComments->fetchAll(PDO::FETCH_KEY_PAIR),
    ],
    'bulletins' => $bulletins,
]);
