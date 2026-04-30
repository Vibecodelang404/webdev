<?php
require_once __DIR__ . '/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'];
$data = input_data();

if ($method === 'GET') {
    require_admin();
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    if ($id > 0) {
        $stmt = $pdo->prepare("SELECT id, username, first_name, last_name, email, year_level, section, role, status, created_at FROM users WHERE id = ? AND role = 'student'");
        $stmt->execute([$id]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$student) {
            fail('Student not found.', 404);
        }
        respond(['success' => true, 'student' => $student]);
    }

    $stmt = $pdo->query("SELECT id, username, first_name, last_name, email, year_level, section, role, status, created_at FROM users WHERE role = 'student' ORDER BY created_at DESC");
    respond(['success' => true, 'students' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($method === 'POST') {
    require_admin();

    if (($data['action'] ?? '') === 'approve') {
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) fail('Student id is required.', 422);
        $pdo->prepare("UPDATE users SET status = 'approved' WHERE id = ? AND role = 'student'")->execute([$id]);
        respond(['success' => true, 'message' => 'Student approved.']);
    }

    require_fields($data, ['username', 'first_name', 'last_name', 'email', 'year_level', 'section', 'password']);

    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, first_name, last_name, email, year_level, section, password_hash, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'student', ?)");
        $stmt->execute([
            trim((string)$data['username']),
            trim((string)$data['first_name']),
            trim((string)$data['last_name']),
            trim((string)$data['email']),
            trim((string)$data['year_level']),
            trim((string)$data['section']),
            password_hash((string)$data['password'], PASSWORD_DEFAULT),
            $data['status'] ?? 'approved',
        ]);
        respond(['success' => true, 'message' => 'Student created.', 'id' => (int)$pdo->lastInsertId()], 201);
    } catch (PDOException $e) {
        fail('Username already exists or student could not be created.', 409);
    }
}

if (in_array($method, ['PUT', 'PATCH'], true)) {
    require_admin();
    $id = (int)($data['id'] ?? ($_GET['id'] ?? 0));
    if ($id <= 0) fail('Student id is required.', 422);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'student'");
    $stmt->execute([$id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$student) fail('Student not found.', 404);

    $fields = [
        'username' => trim((string)($data['username'] ?? $student['username'])),
        'first_name' => trim((string)($data['first_name'] ?? $student['first_name'])),
        'last_name' => trim((string)($data['last_name'] ?? $student['last_name'])),
        'email' => trim((string)($data['email'] ?? $student['email'])),
        'year_level' => trim((string)($data['year_level'] ?? $student['year_level'])),
        'section' => trim((string)($data['section'] ?? $student['section'])),
        'status' => $data['status'] ?? $student['status'],
    ];

    if (!empty($data['password'])) {
        $update = $pdo->prepare("UPDATE users SET username=?, first_name=?, last_name=?, email=?, year_level=?, section=?, status=?, password_hash=? WHERE id=? AND role='student'");
        $update->execute(array_merge(array_values($fields), [password_hash((string)$data['password'], PASSWORD_DEFAULT), $id]));
    } else {
        $update = $pdo->prepare("UPDATE users SET username=?, first_name=?, last_name=?, email=?, year_level=?, section=?, status=? WHERE id=? AND role='student'");
        $update->execute(array_merge(array_values($fields), [$id]));
    }

    respond(['success' => true, 'message' => 'Student updated.']);
}

if ($method === 'DELETE') {
    require_admin();
    $id = (int)($data['id'] ?? ($_GET['id'] ?? 0));
    if ($id <= 0) fail('Student id is required.', 422);
    $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'student'")->execute([$id]);
    respond(['success' => true, 'message' => 'Student deleted.']);
}

fail('Method not allowed.', 405);
