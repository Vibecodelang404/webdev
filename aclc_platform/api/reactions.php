<?php
require_once __DIR__ . '/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'];
$data = input_data();
$allowedReactions = ['love', 'like', 'dislike', 'insightful', 'wow'];

if ($method === 'GET') {
    $target = $_GET['target'] ?? '';
    $targetId = (int)($_GET['target_id'] ?? 0);
    if (!in_array($target, ['post', 'comment'], true) || $targetId <= 0) {
        fail('Valid target and target_id are required.', 422);
    }

    if ($target === 'post') {
        $canViewPrivate = is_authenticated();
        $stmt = $canViewPrivate
            ? $pdo->prepare("SELECT id FROM posts WHERE id = ?")
            : $pdo->prepare("SELECT id FROM posts WHERE id = ? AND visibility = 'public'");
        $stmt->execute([$targetId]);
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            fail('Post not found.', 404);
        }

        $breakdownStmt = $pdo->prepare("SELECT reaction, COUNT(*) AS total FROM post_likes WHERE post_id = ? GROUP BY reaction");
        $breakdownStmt->execute([$targetId]);
    } else {
        require_auth();
        $breakdownStmt = $pdo->prepare("SELECT reaction, COUNT(*) AS total FROM comment_likes WHERE comment_id = ? GROUP BY reaction");
        $breakdownStmt->execute([$targetId]);
    }

    $counts = array_fill_keys($allowedReactions, 0);
    foreach ($breakdownStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (isset($counts[$row['reaction']])) {
            $counts[$row['reaction']] = (int)$row['total'];
        }
    }

    respond([
        'success' => true,
        'target' => $target,
        'target_id' => $targetId,
        'total' => array_sum($counts),
        'breakdown' => $counts,
    ]);
}

if (!in_array($method, ['POST', 'DELETE'], true)) {
    fail('Method not allowed.', 405);
}

$target = $data['target'] ?? $_GET['target'] ?? '';
$targetId = (int)($data['target_id'] ?? $_GET['target_id'] ?? 0);
if (!in_array($target, ['post', 'comment'], true) || $targetId <= 0) {
    fail('Valid target and target_id are required.', 422);
}

$isAuthenticated = is_authenticated();
if ($target === 'comment' && !$isAuthenticated) {
    require_auth();
}

if ($target === 'post') {
    $postStmt = $isAuthenticated
        ? $pdo->prepare("SELECT id FROM posts WHERE id = ?")
        : $pdo->prepare("SELECT id FROM posts WHERE id = ? AND visibility = 'public'");
    $postStmt->execute([$targetId]);
    if (!$postStmt->fetch(PDO::FETCH_ASSOC)) {
        fail('Post not found.', 404);
    }
}

$reaction = in_array(($data['reaction'] ?? 'like'), $allowedReactions, true) ? $data['reaction'] : 'like';
$userId = current_reaction_user_id();

try {
    $pdo->beginTransaction();

    if ($target === 'post') {
        if ($method === 'POST') {
            $stmt = $pdo->prepare("INSERT INTO post_likes (user_id, post_id, reaction) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE reaction = VALUES(reaction)");
            $stmt->execute([$userId, $targetId, $reaction]);
            if ($stmt->rowCount() === 1) {
                $pdo->prepare("UPDATE posts SET likes = likes + 1 WHERE id = ?")->execute([$targetId]);
            }
        } else {
            $stmt = $pdo->prepare("DELETE FROM post_likes WHERE user_id = ? AND post_id = ?");
            $stmt->execute([$userId, $targetId]);
            if ($stmt->rowCount() > 0) {
                $pdo->prepare("UPDATE posts SET likes = GREATEST(0, likes - 1) WHERE id = ?")->execute([$targetId]);
            }
        }

        $countStmt = $pdo->prepare("SELECT likes FROM posts WHERE id = ?");
        $countStmt->execute([$targetId]);
    } else {
        if ($method === 'POST') {
            $stmt = $pdo->prepare("INSERT INTO comment_likes (user_id, comment_id, reaction) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE reaction = VALUES(reaction)");
            $stmt->execute([$userId, $targetId, $reaction]);
            if ($stmt->rowCount() === 1) {
                $pdo->prepare("UPDATE comments SET likes = likes + 1 WHERE id = ?")->execute([$targetId]);
            }
        } else {
            $stmt = $pdo->prepare("DELETE FROM comment_likes WHERE user_id = ? AND comment_id = ?");
            $stmt->execute([$userId, $targetId]);
            if ($stmt->rowCount() > 0) {
                $pdo->prepare("UPDATE comments SET likes = GREATEST(0, likes - 1) WHERE id = ?")->execute([$targetId]);
            }
        }

        $countStmt = $pdo->prepare("SELECT likes FROM comments WHERE id = ?");
        $countStmt->execute([$targetId]);
    }

    $pdo->commit();
    respond(['success' => true, 'message' => 'Reaction updated.', 'count' => (int)$countStmt->fetchColumn()]);
} catch (PDOException $e) {
    $pdo->rollBack();
    fail('Reaction could not be saved.', 500);
}
