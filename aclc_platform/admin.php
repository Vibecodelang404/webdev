<?php
session_start();
date_default_timezone_set('Asia/Manila');

// Security Check
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

require_once 'config/db.php';

$pdo->exec("ALTER TABLE `posts` MODIFY `type` enum('news','event','announcement','advisory','achievement','activity') NOT NULL DEFAULT 'news'");

$visibilityColumn = $pdo->query("SHOW COLUMNS FROM `posts` LIKE 'visibility'");
if (!$visibilityColumn->fetch(PDO::FETCH_ASSOC)) {
    $pdo->exec("ALTER TABLE `posts` ADD `visibility` enum('public','private') NOT NULL DEFAULT 'public' AFTER `sdg_indicator`");
}

$sdgOptions = [
    1 => 'No Poverty',
    2 => 'Zero Hunger',
    3 => 'Good Health and Well-being',
    4 => 'Quality Education',
    5 => 'Gender Equality',
    6 => 'Clean Water and Sanitation',
    7 => 'Affordable and Clean Energy',
    8 => 'Decent Work and Economic Growth',
    9 => 'Industry, Innovation and Infrastructure',
    10 => 'Reduced Inequalities',
    11 => 'Sustainable Cities and Communities',
    12 => 'Responsible Consumption and Production',
    13 => 'Climate Action',
    14 => 'Life Below Water',
    15 => 'Life on Land',
    16 => 'Peace, Justice and Strong Institutions',
    17 => 'Partnerships for the Goals',
];

$postTypeOptions = [
    'news' => 'News Article',
    'event' => 'ACLC Event',
    'announcement' => 'Announcement',
    'advisory' => 'Advisory',
    'achievement' => 'Achievement',
    'activity' => 'Campus Activity',
];

$reactionOptions = [
    'love' => ['label' => 'Love', 'color' => '#dc3545'],
    'like' => ['label' => 'Like', 'color' => '#0d6efd'],
    'dislike' => ['label' => 'Dislike', 'color' => '#6c757d'],
    'insightful' => ['label' => 'Insightful', 'color' => '#ffc107'],
    'wow' => ['label' => 'Wow', 'color' => '#20c997'],
];

// --- Analytics & Queries ---
$totalPosts = $pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$totalInteractions = $pdo->query("SELECT (SELECT COALESCE(SUM(likes),0) FROM posts) + (SELECT COUNT(*) FROM comments)")->fetchColumn();
$newsCount = $pdo->query("SELECT COUNT(*) FROM posts WHERE type='news'")->fetchColumn();
$eventCount = $pdo->query("SELECT COUNT(*) FROM posts WHERE type='event'")->fetchColumn();
$publicPosts = $pdo->query("SELECT COUNT(*) FROM posts WHERE visibility='public'")->fetchColumn();
$privatePosts = $pdo->query("SELECT COUNT(*) FROM posts WHERE visibility='private'")->fetchColumn();
$newsLikes = $pdo->query("SELECT COALESCE(SUM(likes), 0) FROM posts WHERE type='news'")->fetchColumn();
$eventLikes = $pdo->query("SELECT COALESCE(SUM(likes), 0) FROM posts WHERE type='event'")->fetchColumn();
$postLikeSources = $pdo->query("
    SELECT
        COALESCE(SUM(CASE WHEN user_id < 0 THEN 1 ELSE 0 END), 0) AS guest_likes,
        COALESCE(SUM(CASE WHEN user_id > 0 THEN 1 ELSE 0 END), 0) AS student_likes
    FROM post_likes
")->fetch(PDO::FETCH_ASSOC);
$guestPostLikes = (int)($postLikeSources['guest_likes'] ?? 0);
$studentPostLikes = (int)($postLikeSources['student_likes'] ?? 0);
$reactionCounts = array_fill_keys(array_keys($reactionOptions), 0);
$reactionRows = $pdo->query("
    SELECT reaction, COUNT(*) AS total
    FROM (
        SELECT reaction FROM post_likes
        UNION ALL
        SELECT reaction FROM comment_likes
    ) reactions
    GROUP BY reaction
")->fetchAll(PDO::FETCH_ASSOC);
foreach ($reactionRows as $row) {
    if (isset($reactionCounts[$row['reaction']])) {
        $reactionCounts[$row['reaction']] = (int)$row['total'];
    }
}
$totalReactions = array_sum($reactionCounts);

$allPosts = $pdo->query("
    SELECT
        p.*,
        COALESCE(SUM(CASE WHEN pl.user_id < 0 THEN 1 ELSE 0 END), 0) AS guest_likes,
        COALESCE(SUM(CASE WHEN pl.user_id > 0 THEN 1 ELSE 0 END), 0) AS student_likes
    FROM posts p
    LEFT JOIN post_likes pl ON pl.post_id = p.id
    GROUP BY p.id
    ORDER BY p.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
$allComments = $pdo->query("SELECT c.*, p.title as post_title FROM comments c LEFT JOIN posts p ON c.post_id = p.id ORDER BY c.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$allStudents = $pdo->query("SELECT * FROM users WHERE role='student' ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$pendingStudents = array_filter($allStudents, function ($student) {
    return isset($student['status']) && $student['status'] === 'pending';
});
$approvedStudents = count($allStudents) - count($pendingStudents);
$bulletinCount = 0;
if (file_exists('data/announcements.xml')) {
    $bulletinXml = simplexml_load_file('data/announcements.xml');
    $bulletinCount = $bulletinXml ? count($bulletinXml->announcement) : 0;
}
$badWords = ['stupid', 'idiot', 'hate', 'dumb','tangina', 'gago', 'tanga', 'bobo', 'hayop', 'bwiset'];
$flaggedCommentsCount = 0;
foreach ($allComments as $comment) {
    $commentLower = strtolower($comment['comment_text']);
    foreach ($badWords as $word) {
        if (strpos($commentLower, $word) !== false) {
            $flaggedCommentsCount++;
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <link rel="icon" type="image/*" href="assets/img/logo2.ico">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ACLC Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="admin-page">
    <nav class="navbar navbar-expand-lg navbar-elegant sticky-top">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold d-flex align-items-center" href="admin.php">
                <div class="admin-brand-icon"><i class="bi bi-grid-1x2-fill fs-6"></i></div>
                ACLC Admin Workspace
            </a>
            <div class="d-flex align-items-center gap-2 justify-content-end">
                <span class="text-dark small fw-medium d-none d-md-inline"><i class="bi bi-person-circle me-1 opacity-75"></i> <?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></span>
                <a href="index.php" class="btn btn-sm btn-outline-dark rounded-pill px-3"><i class="bi bi-box-arrow-up-right me-1"></i>View Feed</a>
                <button onclick="confirmLogout(event)" class="btn btn-sm btn-danger rounded-pill px-3"><i class="bi bi-power me-1"></i>Logout</button>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 py-5 max-w-7xl admin-shell">
        <div class="admin-hero d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4 mb-4">
            <div>
                <div class="admin-eyebrow mb-2">Admin Dashboard</div>
                <h1 class="admin-title mb-2 text-dark">Dashboard Overview</h1>
                <p class="text-muted mb-0">Manage publications, urgent bulletins, students, and moderation in one workspace.</p>
            </div>
            <div class="admin-hero-actions">
                <a href="#studentsSection" class="admin-quick-link"><i class="bi bi-person-check"></i><span>Students</span></a>
                <a href="#publicationsSection" class="admin-quick-link"><i class="bi bi-card-list"></i><span>Posts</span></a>
                <a href="#commentsSection" class="admin-quick-link"><i class="bi bi-shield-check"></i><span>Moderation</span></a>
                <button class="btn btn-primary rounded-pill px-4 fw-bold admin-primary-action" data-bs-toggle="modal" data-bs-target="#newPostModal"><i class="bi bi-plus-lg me-1"></i>New Post</button>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="card kpi-card admin-kpi h-100">
                    <div class="card-body d-flex align-items-center p-4">
                        <div class="kpi-icon bg-primary bg-opacity-10 text-primary me-3"><i class="bi bi-journal-text"></i></div>
                        <div>
                            <h3 class="fw-bold mb-0 text-dark"><?= $totalPosts ?></h3><span class="text-muted small text-uppercase fw-bold" style="letter-spacing: 0.5px;">Total Posts</span>
                            <div class="kpi-subtext"><?= $publicPosts ?> public / <?= $privatePosts ?> private</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card kpi-card admin-kpi h-100">
                    <div class="card-body d-flex align-items-center p-4">
                        <div class="kpi-icon bg-success bg-opacity-10 text-success me-3"><i class="bi bi-people-fill"></i></div>
                        <div>
                            <h3 class="fw-bold mb-0 text-dark"><?= $totalInteractions ?: 0 ?></h3><span class="text-muted small text-uppercase fw-bold" style="letter-spacing: 0.5px;">Interactions</span>
                            <div class="kpi-subtext">Reactions and comments</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card kpi-card admin-kpi h-100">
                    <div class="card-body d-flex align-items-center p-4">
                        <div class="kpi-icon bg-info bg-opacity-10 text-info me-3"><i class="bi bi-person-badge-fill"></i></div>
                        <div>
                            <h3 class="fw-bold mb-0 text-dark"><?= count($allStudents) ?></h3><span class="text-muted small text-uppercase fw-bold" style="letter-spacing: 0.5px;">Students</span>
                            <div class="kpi-subtext"><?= $approvedStudents ?> approved / <?= count($pendingStudents) ?> pending</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card kpi-card admin-kpi h-100">
                    <div class="card-body d-flex align-items-center p-4">
                        <div class="kpi-icon bg-warning bg-opacity-10 text-warning me-3"><i class="bi bi-shield-check"></i></div>
                        <div>
                            <h3 class="fw-bold mb-0 text-dark"><?= $flaggedCommentsCount ?></h3><span class="text-muted small text-uppercase fw-bold" style="letter-spacing: 0.5px;">Flagged Comments</span>
                            <div class="kpi-subtext"><?= $bulletinCount ?> active bulletins</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-4">
                <div class="card admin-chart-card mb-4">
                    <div class="card-header pt-4 pb-3">
                        <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-pie-chart-fill text-warning me-2"></i>Post Likes Source</h6>
                    </div>
                    <div class="card-body d-flex justify-content-center p-4">
                        <div style="width: 100%; max-width: 250px;"><canvas id="analyticsChart"></canvas></div>
                    </div>
                </div>
                <div class="card admin-chart-card">
                    <div class="card-header pt-4 pb-3 d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <h6 class="fw-bold mb-1 text-dark"><i class="bi bi-emoji-smile-fill text-primary me-2"></i>Reaction Mix</h6>
                            <div class="small text-muted fw-semibold">Posts and comment reactions</div>
                        </div>
                        <div class="reaction-total-pill"><?= $totalReactions ?> total</div>
                    </div>
                    <div class="card-body p-4">
                        <div class="reaction-chart-shell">
                            <canvas id="reactionChart"></canvas>
                            <div class="reaction-chart-center">
                                <strong><?= $totalReactions ?></strong>
                                <span>reactions</span>
                            </div>
                        </div>
                        <div class="reaction-legend mt-3">
                            <?php foreach ($reactionOptions as $reactionKey => $reaction): ?>
                                <?php $count = $reactionCounts[$reactionKey] ?? 0; ?>
                                <div class="reaction-legend-item">
                                    <span class="reaction-legend-dot" style="background: <?= htmlspecialchars($reaction['color']) ?>"></span>
                                    <span><?= htmlspecialchars($reaction['label']) ?></span>
                                    <strong><?= $count ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card mb-4 border-info border-opacity-25 admin-table-card" id="studentsSection">
                    <div class="card-header pt-4 pb-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold mb-1 text-dark"><i class="bi bi-people-fill text-info me-2"></i>Student Accounts</h6>
                            <div class="small text-muted fw-semibold"><?= count($pendingStudents) ?> waiting for approval</div>
                        </div>
                        <button class="btn btn-sm btn-info text-white rounded-pill px-3 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#addStudentModal"><i class="bi bi-plus-lg me-1"></i>Add Student</button>
                    </div>
                    <div class="card-body p-4">
                        <div class="table-responsive">
                            <table id="studentsTable" class="table table-hover table-custom align-middle mb-0 w-100 border-top">
                                <thead>
                                    <tr>
                                        <th class="ps-4">Username (USN)</th>
                                        <th>Full Name</th>
                                        <th>Status</th>
                                        <th>Date Created</th>
                                        <th class="pe-4 text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($allStudents as $s): ?>
                                        <tr>
                                            <td class="ps-4 fw-bold text-dark"><i class="bi bi-person-circle text-secondary me-2"></i><?= htmlspecialchars($s['username']) ?></td>
                                            <td class="fw-semibold text-dark"><?= htmlspecialchars(trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? '')) ?: 'Not set') ?></td>
                                            <td>
                                                <?php if (isset($s['status']) && $s['status'] === 'pending'): ?>
                                                    <span class="badge bg-warning text-dark rounded-pill px-3 py-1">Pending</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-1 border border-success border-opacity-25">Approved</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-muted small fw-medium"><?= date('M d, Y', strtotime($s['created_at'])) ?></td>
                                            <td class="pe-4 text-end text-nowrap">
                                                <?php if (isset($s['status']) && $s['status'] === 'pending'): ?>
                                                    <button onclick="confirmApprove(<?= $s['id'] ?>, '<?= htmlspecialchars($s['username'], ENT_QUOTES) ?>')" class="admin-icon-btn text-success me-1" data-bs-toggle="tooltip" title="Approve Student"><i class="bi bi-check-lg"></i></button>
                                                <?php endif; ?>
                                                <button type="button" class="admin-icon-btn text-primary me-1"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editStudentModal"
                                                    data-id="<?= $s['id'] ?>"
                                                    data-username="<?= htmlspecialchars($s['username'], ENT_QUOTES) ?>"
                                                    data-firstname="<?= htmlspecialchars($s['first_name'] ?? '', ENT_QUOTES) ?>"
                                                    data-lastname="<?= htmlspecialchars($s['last_name'] ?? '', ENT_QUOTES) ?>"
                                                    data-email="<?= htmlspecialchars($s['email'] ?? '', ENT_QUOTES) ?>"
                                                    data-year="<?= htmlspecialchars($s['year_level'] ?? '', ENT_QUOTES) ?>"
                                                    data-section="<?= htmlspecialchars($s['section'] ?? '', ENT_QUOTES) ?>"
                                                    title="Edit User">
                                                    <i class="bi bi-pencil-fill"></i>
                                                </button>
                                                <button onclick="confirmDelete('api/students.php?id=<?= $s['id'] ?>', 'Student Account')" class="admin-icon-btn text-danger" data-bs-toggle="tooltip" title="Delete User"><i class="bi bi-trash3-fill"></i></button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card mb-4 border-danger border-opacity-25 bulletin-card" id="bulletinsSection">
                    <div class="card-header bg-danger text-white py-3 border-bottom-0">
                        <h6 class="fw-bold mb-0"><i class="bi bi-bell-fill me-2"></i>Urgent Bulletins</h6>
                    </div>
                    <div class="card-body bg-danger bg-opacity-10 p-4">
                        <form method="POST" id="bulletinForm" class="row g-3 align-items-end mb-4">
                            <div class="col-md-3"><label class="small fw-bold text-danger opacity-75">Category</label><input type="text" name="xml_category" class="form-control bg-white" placeholder="e.g. URGENT" required></div>
                            <div class="col-md-4"><label class="small fw-bold text-danger opacity-75">Title</label><input type="text" name="xml_title" class="form-control bg-white" placeholder="Alert Title" required></div>
                            <div class="col-md-5"><label class="small fw-bold text-danger opacity-75">Description</label>
                                <div class="input-group"><input type="text" name="xml_description" class="form-control bg-white" placeholder="Short description..." required><button type="submit" class="btn btn-danger fw-bold">Broadcast</button></div>
                            </div>
                        </form>
                        <div class="table-responsive bg-white rounded-4 shadow-sm p-3 border border-danger border-opacity-10">
                            <table id="bulletinsTable" class="table table-hover align-middle mb-0 text-sm w-100 table-custom">
                                <thead>
                                    <tr>
                                        <th class="ps-3">Category</th>
                                        <th>Title</th>
                                        <th>Description</th>
                                        <th class="text-end pe-3">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (file_exists('data/announcements.xml') && count(($xml = simplexml_load_file('data/announcements.xml'))->announcement) > 0):
                                        foreach ($xml->announcement as $item): ?>
                                            <tr>
                                                <td class='ps-3'><span class='badge bg-danger text-white rounded-pill px-3 py-2 shadow-sm'><?= strtoupper($item->category) ?></span></td>
                                                <td class='fw-bold text-dark'><?= $item->title ?></td>
                                                <td class='text-muted small'><?= $item->description ?></td>
                                                <td class='text-end pe-3 text-nowrap'>
                                                    <button type='button' class='btn btn-sm btn-outline-primary rounded-circle me-1' data-bs-toggle='modal' data-bs-target='#editBulletinModal' data-id='<?= $item->id ?>' data-category='<?= htmlspecialchars($item->category, ENT_QUOTES) ?>' data-title='<?= htmlspecialchars($item->title, ENT_QUOTES) ?>' data-description='<?= htmlspecialchars($item->description, ENT_QUOTES) ?>' title='Edit Bulletin' style='width:32px; height:32px; padding:0;'><i class='bi bi-pencil-fill'></i></button>
                                                    <button onclick="confirmDelete('api/bulletins.php?id=<?= $item->id ?>', 'Urgent Bulletin')" class='btn btn-sm btn-outline-danger rounded-circle' data-bs-toggle='tooltip' title='Delete Bulletin' style='width:32px; height:32px; padding:0;'><i class='bi bi-trash-fill'></i></button>
                                                </td>
                                            </tr>
                                    <?php endforeach;
                                    else:
                                    endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card mb-4 admin-table-card" id="publicationsSection">
                    <div class="card-header pt-4 pb-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold mb-1 text-dark"><i class="bi bi-card-list text-primary me-2"></i>Publications</h6>
                            <div class="small text-muted fw-semibold"><?= $newsCount ?> news / <?= $eventCount ?> events</div>
                        </div>
                        <button class="btn btn-sm btn-primary rounded-pill px-3 fw-bold" data-bs-toggle="modal" data-bs-target="#newPostModal"><i class="bi bi-plus-lg me-1"></i>New Post</button>
                    </div>
                    <div class="card-body p-4">
                        <div class="table-responsive">
                            <table id="publicationsTable" class="table table-hover table-custom align-middle mb-0 w-100 border-top">
                                <thead>
                                    <tr>
                                        <th class="ps-4">Title</th>
                                        <th>Category</th>
                                        <th>Visibility</th>
                                        <th>Date Posted</th>
                                        <th>Engagement</th>
                                        <th class="pe-4 text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($allPosts as $p): $isScheduled = strtotime($p['created_at']) > time(); ?>
                                        <tr>
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center py-2"><span class="fw-bold text-dark text-truncate" style="max-width: 220px;" title="<?= htmlspecialchars($p['title']) ?>"><?= htmlspecialchars($p['title']) ?></span><?= $isScheduled ? '<span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 ms-2 flex-shrink-0 rounded-pill px-2">Scheduled</span>' : '' ?></div>
                                            </td>
                                            <td><span class="badge <?= $p['type'] == 'event' ? 'bg-warning bg-opacity-25 text-dark border border-warning border-opacity-50' : 'bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25' ?> rounded-pill px-3 py-2 shadow-sm"><?= htmlspecialchars($postTypeOptions[$p['type']] ?? ucfirst($p['type'])) ?></span></td>
                                            <td><span class="badge <?= ($p['visibility'] ?? 'public') === 'private' ? 'bg-dark text-white' : 'bg-success bg-opacity-10 text-success border border-success border-opacity-25' ?> rounded-pill px-3 py-2 shadow-sm"><i class="bi <?= ($p['visibility'] ?? 'public') === 'private' ? 'bi-lock-fill' : 'bi-globe2' ?> me-1"></i><?= ucfirst($p['visibility'] ?? 'public') ?></span></td>
                                            <td class="text-muted small fw-medium"><?= date('M d, Y g:i A', strtotime($p['created_at'])) ?></td>
                                            <td>
                                                <div class="d-flex flex-column gap-1 align-items-start">
                                                    <div class="d-flex align-items-center text-secondary small fw-bold bg-light rounded-pill px-2 py-1 d-inline-flex border"><i class="bi bi-heart-fill text-danger me-2"></i> <?= (int)$p['likes'] ?> total</div>
                                                    <div class="d-flex flex-wrap gap-1">
                                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill"><i class="bi bi-mortarboard-fill me-1"></i><?= (int)$p['student_likes'] ?> student</span>
                                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill"><i class="bi bi-person me-1"></i><?= (int)$p['guest_likes'] ?> guest</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="pe-4 text-end text-nowrap">
                                                <button type="button" class="admin-icon-btn text-primary me-1" data-bs-toggle="modal" data-bs-target="#editPostModal" data-id="<?= $p['id'] ?>" data-title="<?= htmlspecialchars($p['title'], ENT_QUOTES) ?>" data-type="<?= $p['type'] ?>" data-visibility="<?= htmlspecialchars($p['visibility'] ?? 'public', ENT_QUOTES) ?>" data-sdg="<?= htmlspecialchars($p['sdg_indicator'] ?? '[4]', ENT_QUOTES) ?>" data-event-date="<?= $p['event_date'] ?? '' ?>" data-content="<?= htmlspecialchars($p['content'], ENT_QUOTES) ?>" title="Edit Post"><i class="bi bi-pencil-fill"></i></button>
                                                <button onclick="confirmDelete('api/posts.php?id=<?= $p['id'] ?>', 'Campus Post')" class="admin-icon-btn text-danger" data-bs-toggle="tooltip" title="Delete Post"><i class="bi bi-trash3-fill"></i></button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card mb-4 admin-table-card" id="commentsSection">
                    <div class="card-header pt-4 pb-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold mb-1 text-dark"><i class="bi bi-shield-shaded text-success me-2"></i>Comment Moderation</h6>
                            <div class="small text-muted fw-semibold"><?= count($allComments) ?> total comments</div>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div class="table-responsive">
                            <table id="commentsTable" class="table table-hover table-custom align-middle mb-0 w-100 border-top">
                                <thead>
                                    <tr>
                                        <th class="ps-4">Status</th>
                                        <th>Student</th>
                                        <th>Comment</th>
                                        <th>Posted On</th>
                                        <th>Date</th>
                                        <th class="pe-4 text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    foreach ($allComments as $c):
                                        $isFlagged = false;
                                        $commentLower = strtolower($c['comment_text']);
                                        foreach ($badWords as $word) {
                                            if (strpos($commentLower, $word) !== false) {
                                                $isFlagged = true;
                                                break;
                                            }
                                        }
                                    ?>
                                        <tr class="<?= $isFlagged ? 'bg-danger bg-opacity-10' : '' ?>">
                                            <td class="ps-4">
                                                <?php if ($isFlagged): ?> <span class="badge bg-danger rounded-pill shadow-sm px-2 py-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Flagged</span>
                                                <?php else: ?> <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-2 py-1 border border-success border-opacity-25">Clean</span> <?php endif; ?>
                                            </td>
                                            <td class="fw-bold text-dark text-nowrap"><?= htmlspecialchars($c['student_name']) ?></td>
                                            <td>
                                                <div class="text-truncate <?= $isFlagged ? 'fw-bold text-danger' : '' ?>" style="max-width: 200px;" title="<?= htmlspecialchars($c['comment_text']) ?>"><?= htmlspecialchars($c['comment_text']) ?></div>
                                            </td>
                                            <td class="text-muted small fst-italic"><span class="text-truncate d-inline-block" style="max-width: 150px; vertical-align: bottom;"><?= htmlspecialchars($c['post_title'] ?? 'Deleted Post') ?></span></td>
                                            <td class="text-muted small text-nowrap"><?= date('M d, Y', strtotime($c['created_at'])) ?></td>
                                            <td class="pe-4 text-end"><button onclick="confirmDelete('api/comments.php?id=<?= $c['id'] ?>', 'Comment')" class="admin-icon-btn text-danger" data-bs-toggle="tooltip" title="Delete Comment"><i class="bi bi-trash3-fill"></i></button></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
            </div>
        </div>
    </div>

    <?php require_once 'admin_modals.php'; ?>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="assets/js/main.js"></script>

    <script>
        // Populate User Edit Modal
        const editStudentModal = document.getElementById('editStudentModal');
        if (editStudentModal) {
            editStudentModal.addEventListener('show.bs.modal', event => {
                const button = event.relatedTarget;
                document.getElementById('editUserId').value = button.getAttribute('data-id');
                document.getElementById('editUsername').value = button.getAttribute('data-username');
                document.getElementById('editFirstName').value = button.getAttribute('data-firstname');
                document.getElementById('editLastName').value = button.getAttribute('data-lastname');
                document.getElementById('editEmail').value = button.getAttribute('data-email');
                document.getElementById('editYear').value = button.getAttribute('data-year');
                document.getElementById('editSection').value = button.getAttribute('data-section');
            });
        }

        // DataTables Initialization
        if (window.jQuery && $.fn.DataTable) {
            if ($('#commentsTable').length) {
                $('#commentsTable').DataTable({
                    "pageLength": 5,
                    "lengthChange": false,
                    "ordering": false,
                    "info": true,
                    "language": {
                        "search": "",
                        "searchPlaceholder": "Search comments...",
                        "emptyTable": "No comments to moderate."
                    }
                });
            }
            if ($('#studentsTable').length) {
                $('#studentsTable').DataTable({
                    "pageLength": 5,
                    "lengthChange": false,
                    "ordering": false,
                    "info": true,
                    "language": {
                        "search": "",
                        "searchPlaceholder": "Search students...",
                        "emptyTable": "No student accounts found."
                    }
                });
            }

        }

        const ctxEl = document.getElementById('analyticsChart');
        if (ctxEl) {
            new Chart(ctxEl.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['Student Likes', 'Guest Likes'],
                    datasets: [{
                        data: [<?= $studentPostLikes ?>, <?= $guestPostLikes ?>],
                        backgroundColor: ['#0d6efd', '#6c757d'],
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    cutout: '75%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                usePointStyle: true,
                                padding: 20,
                                font: {
                                    family: "'Inter', sans-serif"
                                }
                            }
                        }
                    }
                }
            });
        }

        const reactionCtxEl = document.getElementById('reactionChart');
        if (reactionCtxEl) {
            new Chart(reactionCtxEl.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode(array_column($reactionOptions, 'label')) ?>,
                    datasets: [{
                        label: 'Reactions',
                        data: <?= json_encode(array_values($reactionCounts)) ?>,
                        backgroundColor: <?= json_encode(array_column($reactionOptions, 'color')) ?>,
                        borderColor: '#ffffff',
                        borderWidth: 4,
                        hoverOffset: 8,
                        spacing: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 12,
                            titleFont: {
                                family: "'Inter', sans-serif",
                                size: 13,
                                weight: '700'
                            },
                            bodyFont: {
                                family: "'Inter', sans-serif",
                                size: 12,
                                weight: '600'
                            },
                            callbacks: {
                                label: context => {
                                    const total = context.dataset.data.reduce((sum, value) => sum + Number(value || 0), 0);
                                    const value = Number(context.raw || 0);
                                    const percent = total > 0 ? Math.round((value / total) * 100) : 0;
                                    return ` ${value} reactions (${percent}%)`;
                                }
                            }
                        }
                    }
                }
            });
        }

        // --- SweetAlert Notifications ---
        <?php if (isset($_GET['success']) || isset($_GET['xml_success']) || isset($_GET['approved'])): ?>
            Swal.fire({
                title: 'Success!',
                text: 'Action completed successfully!',
                icon: 'success',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 2500,
                timerProgressBar: true,
                customClass: {
                    popup: 'rounded-4 shadow-lg border'
                }
            });
        <?php endif; ?>

        <?php if (isset($_GET['deleted']) || isset($_GET['xml_deleted'])): ?>
            Swal.fire({
                title: 'Deleted!',
                text: 'Item deleted successfully.',
                icon: 'info',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 2500,
                timerProgressBar: true,
                customClass: {
                    popup: 'rounded-4 shadow-lg border'
                }
            });
        <?php endif; ?>

        <?php if (isset($_GET['error']) && $_GET['error'] == 'duplicate'): ?>
            Swal.fire({
                title: 'Error!',
                text: 'That username already exists. Please choose another.',
                icon: 'error',
                confirmButtonColor: '#0f172a',
                customClass: {
                    popup: 'rounded-4'
                }
            });
        <?php endif; ?>
    </script>
</body>

</html>
