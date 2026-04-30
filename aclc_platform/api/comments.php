<?php
require_once __DIR__ . '/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'];
$data = input_data();

if ($method === 'GET') {
    if (isset($_GET['post_id'])) {
        $canViewPrivate = is_authenticated();
        $postStmt = $canViewPrivate
            ? $pdo->prepare("SELECT id FROM posts WHERE id = ?")
            : $pdo->prepare("SELECT id FROM posts WHERE id = ? AND visibility = 'public'");
        $postStmt->execute([(int)$_GET['post_id']]);
        if (!$postStmt->fetch(PDO::FETCH_ASSOC)) {
            fail('Post not found.', 404);
        }

        $stmt = $pdo->prepare("SELECT * FROM comments WHERE post_id = ? ORDER BY created_at ASC");
        $stmt->execute([(int)$_GET['post_id']]);
    } else {
        require_admin();
        $stmt = $pdo->query("SELECT c.*, p.title AS post_title FROM comments c LEFT JOIN posts p ON c.post_id = p.id ORDER BY c.created_at DESC");
    }

    respond(['success' => true, 'comments' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($method === 'POST') {
    require_auth();
    require_fields($data, ['post_id', 'comment_text']);

    $commentText = trim((string)$data['comment_text']);
    if ($commentText === '') fail('Comment cannot be empty.', 422);

    $parentId = isset($data['parent_id']) ? (int)$data['parent_id'] : 0;
    $studentName = $_SESSION['username'];

    $stmt = $pdo->prepare("INSERT INTO comments (post_id, student_name, comment_text, parent_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([(int)$data['post_id'], $studentName, htmlspecialchars($commentText), $parentId]);

    respond(['success' => true, 'message' => 'Comment created.', 'id' => (int)$pdo->lastInsertId(), 'student_name' => $studentName], 201);
}

if ($method === 'DELETE') {
    require_admin();
    $id = (int)($data['id'] ?? ($_GET['id'] ?? 0));
    if ($id <= 0) fail('Comment id is required.', 422);

    $pdo->prepare("DELETE FROM comments WHERE id = ? OR parent_id = ?")->execute([$id, $id]);
    respond(['success' => true, 'message' => 'Comment deleted.']);
}

fail('Method not allowed.', 405);
