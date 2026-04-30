<?php
require_once __DIR__ . '/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'];
$data = input_data();
$allowedPostTypes = ['news', 'event', 'announcement', 'advisory', 'achievement', 'activity'];

if ($method === 'GET') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $canViewPrivate = is_authenticated();

    if ($id > 0) {
        if ($canViewPrivate) {
            $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
            $stmt->execute([$id]);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ? AND visibility = 'public'");
            $stmt->execute([$id]);
        }
        $post = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$post) {
            fail('Post not found.', 404);
        }
        respond(['success' => true, 'post' => format_post($post)]);
    }

    $type = $_GET['type'] ?? null;
    if (in_array($type, $allowedPostTypes, true)) {
        if ($canViewPrivate) {
            $stmt = $pdo->prepare("SELECT * FROM posts WHERE type = ? ORDER BY created_at DESC");
            $stmt->execute([$type]);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM posts WHERE type = ? AND visibility = 'public' ORDER BY created_at DESC");
            $stmt->execute([$type]);
        }
    } else {
        $stmt = $canViewPrivate
            ? $pdo->query("SELECT * FROM posts ORDER BY created_at DESC")
            : $pdo->query("SELECT * FROM posts WHERE visibility = 'public' ORDER BY created_at DESC");
    }

    $posts = array_map('format_post', $stmt->fetchAll(PDO::FETCH_ASSOC));
    respond(['success' => true, 'posts' => $posts]);
}

if ($method === 'POST') {
    require_admin();
    require_fields($data, ['title', 'content', 'type']);

    $type = in_array($data['type'], $allowedPostTypes, true) ? $data['type'] : 'news';
    $createdAt = !empty($data['scheduled_date']) ? date('Y-m-d H:i:s', strtotime((string)$data['scheduled_date'])) : date('Y-m-d H:i:s');
    $eventDate = !empty($data['event_date']) ? $data['event_date'] : null;
    $imagePath = isset($_FILES['post_image']) ? store_post_images($_FILES['post_image']) : null;
    $visibility = in_array(($data['visibility'] ?? 'public'), ['public', 'private'], true) ? $data['visibility'] : 'public';

    $stmt = $pdo->prepare("INSERT INTO posts (title, content, type, image_path, created_at, event_date, sdg_indicator, visibility) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        trim((string)$data['title']),
        trim((string)$data['content']),
        $type,
        $imagePath,
        $createdAt,
        $eventDate,
        normalize_sdg_indicators($data['sdg_indicator'] ?? [4]),
        $visibility,
    ]);

    respond(['success' => true, 'message' => 'Post created.', 'id' => (int)$pdo->lastInsertId()], 201);
}

if (in_array($method, ['PUT', 'PATCH'], true)) {
    require_admin();
    $id = (int)($data['id'] ?? ($_GET['id'] ?? 0));
    if ($id <= 0) {
        fail('Post id is required.', 422);
    }

    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
    $stmt->execute([$id]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$post) {
        fail('Post not found.', 404);
    }

    $title = trim((string)($data['title'] ?? $post['title']));
    $content = trim((string)($data['content'] ?? $post['content']));
    $type = in_array(($data['type'] ?? $post['type']), $allowedPostTypes, true) ? ($data['type'] ?? $post['type']) : 'news';
    $eventDate = array_key_exists('event_date', $data) ? ($data['event_date'] ?: null) : $post['event_date'];
    $sdg = array_key_exists('sdg_indicator', $data) ? normalize_sdg_indicators($data['sdg_indicator']) : $post['sdg_indicator'];
    $visibility = in_array(($data['visibility'] ?? $post['visibility'] ?? 'public'), ['public', 'private'], true) ? ($data['visibility'] ?? $post['visibility'] ?? 'public') : 'public';

    $update = $pdo->prepare("UPDATE posts SET title=?, content=?, type=?, event_date=?, sdg_indicator=?, visibility=? WHERE id=?");
    $update->execute([$title, $content, $type, $eventDate, $sdg, $visibility, $id]);

    respond(['success' => true, 'message' => 'Post updated.']);
}

if ($method === 'DELETE') {
    require_admin();
    $id = (int)($data['id'] ?? ($_GET['id'] ?? 0));
    if ($id <= 0) {
        fail('Post id is required.', 422);
    }

    $stmt = $pdo->prepare("SELECT image_path FROM posts WHERE id = ?");
    $stmt->execute([$id]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$post) {
        fail('Post not found.', 404);
    }

    foreach (parse_json_or_single($post['image_path'] ?? null) as $path) {
        $absolutePath = __DIR__ . '/../' . $path;
        if (is_file($absolutePath)) {
            unlink($absolutePath);
        }
    }

    $pdo->beginTransaction();
    try {
        $commentStmt = $pdo->prepare("SELECT id FROM comments WHERE post_id = ?");
        $commentStmt->execute([$id]);
        $commentIds = array_map('intval', $commentStmt->fetchAll(PDO::FETCH_COLUMN));

        if (!empty($commentIds)) {
            $placeholders = implode(',', array_fill(0, count($commentIds), '?'));
            $pdo->prepare("DELETE FROM comment_likes WHERE comment_id IN ($placeholders)")->execute($commentIds);
            $pdo->prepare("DELETE FROM comments WHERE post_id = ?")->execute([$id]);
        }

        $pdo->prepare("DELETE FROM post_likes WHERE post_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM posts WHERE id = ?")->execute([$id]);
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        fail('Post could not be deleted.', 500);
    }

    respond(['success' => true, 'message' => 'Post deleted.']);
}

fail('Method not allowed.', 405);
