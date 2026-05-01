<?php
session_start();
date_default_timezone_set('Asia/Manila');

require_once 'config/db.php';

$isLoggedIn = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
$isAdmin = $isLoggedIn && ($_SESSION['role'] ?? '') === 'admin';

function guestReactionUserId(): int
{
    if (empty($_SESSION['guest_reaction_user_id'])) {
        $_SESSION['guest_reaction_user_id'] = -random_int(100000000, 999999999);
    }

    return (int)$_SESSION['guest_reaction_user_id'];
}

$postTypeOptions = [
    'news' => ['label' => 'News', 'icon' => 'bi-megaphone'],
    'event' => ['label' => 'Events', 'icon' => 'bi-calendar-event'],
    'announcement' => ['label' => 'Announcements', 'icon' => 'bi-bell'],
    'advisory' => ['label' => 'Advisories', 'icon' => 'bi-exclamation-circle'],
    'achievement' => ['label' => 'Achievements', 'icon' => 'bi-trophy'],
    'activity' => ['label' => 'Activities', 'icon' => 'bi-people'],
];

function ensureReactionColumn(PDO $pdo, string $table): void
{
    $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}` LIKE 'reaction'");
    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        $pdo->exec("ALTER TABLE `{$table}` ADD `reaction` varchar(20) NOT NULL DEFAULT 'love'");
    }
}

ensureReactionColumn($pdo, 'post_likes');
ensureReactionColumn($pdo, 'comment_likes');
$pdo->exec("ALTER TABLE `posts` MODIFY `type` enum('news','event','announcement','advisory','achievement','activity') NOT NULL DEFAULT 'news'");

function parsePostImagePaths(?string $imagePath): array
{
    if (empty($imagePath)) {
        return [];
    }

    $decoded = json_decode($imagePath, true);
    if (is_array($decoded)) {
        return array_values(array_filter($decoded, 'is_string'));
    }

    return [$imagePath];
}

function parseSdgIndicators($value): array
{
    if (empty($value)) {
        return [4];
    }

    $decoded = json_decode((string)$value, true);
    $values = is_array($decoded) ? $decoded : [$value];
    $sdgs = [];

    foreach ($values as $item) {
        $sdg = (int)$item;
        if ($sdg >= 1 && $sdg <= 17) {
            $sdgs[] = $sdg;
        }
    }

    $sdgs = array_values(array_unique($sdgs));
    if (empty($sdgs)) {
        $sdgs = [4];
    }

    sort($sdgs);
    return $sdgs;
}

$columnCheck = $pdo->query("SHOW COLUMNS FROM `posts` LIKE 'sdg_indicator'");
if (!$columnCheck->fetch(PDO::FETCH_ASSOC)) {
    $pdo->exec("ALTER TABLE `posts` ADD `sdg_indicator` varchar(100) NOT NULL DEFAULT '[4]' AFTER `event_date`");
} else {
    $pdo->exec("ALTER TABLE `posts` MODIFY `sdg_indicator` varchar(100) NOT NULL DEFAULT '[4]'");
}

$visibilityCheck = $pdo->query("SHOW COLUMNS FROM `posts` LIKE 'visibility'");
if (!$visibilityCheck->fetch(PDO::FETCH_ASSOC)) {
    $pdo->exec("ALTER TABLE `posts` ADD `visibility` enum('public','private') NOT NULL DEFAULT 'public' AFTER `sdg_indicator`");
}

$reactionOptions = [
    'love' => ['label' => 'Love', 'icon' => 'bi-heart-fill'],
    'like' => ['label' => 'Like', 'icon' => 'bi-hand-thumbs-up-fill'],
    'dislike' => ['label' => 'Dislike', 'icon' => 'bi-hand-thumbs-down-fill'],
    'insightful' => ['label' => 'Insightful', 'icon' => 'bi-lightbulb-fill'],
    'wow' => ['label' => 'Wow', 'icon' => 'bi-emoji-surprise-fill'],
];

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

// Guests see public posts only. Logged-in users see public and private posts.
$stmt = $isLoggedIn
    ? $pdo->query("SELECT * FROM posts WHERE created_at <= NOW() ORDER BY created_at DESC")
    : $pdo->query("SELECT * FROM posts WHERE created_at <= NOW() AND visibility = 'public' ORDER BY created_at DESC");
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
$totalPosts = count($posts);
$newsCount = 0;
$eventCount = 0;
$nextEvent = null;

foreach ($posts as $post) {
    if ($post['type'] === 'news') {
        $newsCount++;
    } elseif ($post['type'] === 'event') {
        $eventCount++;
    }

    if ($post['type'] === 'event' && !empty($post['event_date']) && strtotime($post['event_date']) >= strtotime(date('Y-m-d'))) {
        if (!$nextEvent || strtotime($post['event_date']) < strtotime($nextEvent['event_date'])) {
            $nextEvent = $post;
        }
    }
}

$commentCounts = [];
if (!empty($posts)) {
    $postIds = array_column($posts, 'id');
    $placeholders = implode(',', array_fill(0, count($postIds), '?'));
    $commentCountStmt = $pdo->prepare("SELECT post_id, COUNT(*) AS total FROM comments WHERE post_id IN ($placeholders) GROUP BY post_id");
    $commentCountStmt->execute($postIds);
    $commentCounts = $commentCountStmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

$userId = $isLoggedIn ? (int)$_SESSION['user_id'] : guestReactionUserId();
$displayName = $isLoggedIn
    ? ((($_SESSION['role'] ?? '') === 'student' && !empty($_SESSION['first_name']) && !empty($_SESSION['last_name']))
        ? $_SESSION['first_name'] . ' ' . $_SESSION['last_name']
        : $_SESSION['username'])
    : 'Guest';

// 1. Get all Post IDs this user has reacted to
$userPostReactions = [];
if ($userId !== 0) {
    $likedPostsStmt = $pdo->prepare("SELECT post_id, reaction FROM post_likes WHERE user_id = ?");
    $likedPostsStmt->execute([$userId]);
    $userPostReactions = $likedPostsStmt->fetchAll(PDO::FETCH_KEY_PAIR);
}
$userLikedPosts = array_keys($userPostReactions);

// 2. Get all Comment IDs this user has reacted to
$userCommentReactions = [];
if ($isLoggedIn) {
    $likedCommentsStmt = $pdo->prepare("SELECT comment_id, reaction FROM comment_likes WHERE user_id = ?");
    $likedCommentsStmt->execute([$userId]);
    $userCommentReactions = $likedCommentsStmt->fetchAll(PDO::FETCH_KEY_PAIR);
}
$userLikedComments = array_keys($userCommentReactions);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <link rel="icon" type="image/*" href="assets/img/logo2.ico">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ACLC Portal | Student Hub</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="index-page">

    <nav class="navbar navbar-expand-lg navbar-elegant sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <span class="brand-text fs-3 fw-bold">aclc<span class="text-info">.</span>hub</span>
            </a>

            <div class="ms-auto d-flex align-items-center gap-2 gap-md-3 justify-content-end">
                <?php if ($isLoggedIn): ?>
                    <span class="text-muted small d-none d-md-block">Welcome back, <strong><?= htmlspecialchars($displayName) ?></strong></span>
                    <?= $isAdmin ? '<a href="admin.php" class="btn btn-sm btn-elegant border-0" data-bs-toggle="tooltip" title="Admin dashboard"><i class="bi bi-grid-1x2"></i></a>' : '' ?>
                    <button onclick="confirmLogout(event)" class="btn btn-sm btn-dark rounded-pill px-3 px-md-4 fw-bold"><i class="bi bi-box-arrow-right me-1"></i>Logout</button>
                <?php else: ?>
                    <span class="text-muted small d-none d-md-block">Viewing public updates</span>
                    <a href="login.php" class="btn btn-sm btn-dark rounded-pill px-3 px-md-4 fw-bold"><i class="bi bi-box-arrow-in-right me-1"></i>Login</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="hero-elegant campus-hero">
        <div class="hero-bg-container">
            <div class="container">
                <div class="student-hero-content">
                    <div class="hero-chip mb-3"><i class="bi bi-mortarboard-fill"></i><span><?= $isLoggedIn ? 'Student Hub' : 'Public News & Events' ?></span></div>
                    <h1 class="display-4 fw-bold mb-3">Campus Updates</h1>
                    <p class="lead mb-0"><?= $isLoggedIn ? 'Stay close to the pulse of campus life, from important announcements to moments that shape the ACLC community.' : 'Discover the stories, milestones, and events shaping ACLC College of Manila, with more student updates waiting behind the portal.' ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid px-0 mb-3">
        <div class="ticker-container mx-auto" style="max-width: 96%; border-bottom-left-radius: 15px; border-bottom-right-radius: 15px;">
            <div class="ticker-label text-uppercase">
                <span class="alert-dot bg-danger me-2"></span> ACLC News
            </div>
            <div class="ticker-wrapper">
                <div class="ticker-content">
                    <?php
                    $bulletins = [];
                    if (file_exists('data/announcements.xml')) {
                        $xml = simplexml_load_file('data/announcements.xml');
                        foreach ($xml->announcement as $item) {
                            $bulletins[] = "<span class='badge bg-white text-danger me-2 text-uppercase'>" . htmlspecialchars($item->category) . "</span> <span class='fw-bold me-1'>" . htmlspecialchars($item->title) . ":</span> <span class='me-5 opacity-75'>" . htmlspecialchars($item->description) . "</span>";
                        }
                    }

                    if (empty($bulletins)) {
                        echo "<span class='fst-italic opacity-75'>No active urgent bulletins at this time.</span>";
                    } else {
                        $bulletinString = implode("", $bulletins);
                        echo $bulletinString . $bulletinString;
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>

    <div class="container py-2">
        <div class="row g-4">

            <div class="col-lg-8">
                <div class="feed-toolbar mb-3">
                    <div class="feed-filter-group">
                        <div class="feed-toolbar-heading">
                            <div>
                                <div class="feed-section-label">Browse Feed</div>
                                <div class="feed-toolbar-title">Filter campus updates</div>
                            </div>
                            <div class="feed-toolbar-status">
                                <span id="feedResultCount"><?= count($posts) ?> showing</span>
                                <button type="button" id="resetFeedFilters" class="feed-reset-button" title="Reset filters"><i class="bi bi-arrow-counterclockwise"></i></button>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2 overflow-auto feed-filters">
                            <button class="filter-pill active" data-filter="all">All Updates</button>
                            <?php foreach ($postTypeOptions as $typeValue => $typeData): ?>
                                <button class="filter-pill" data-filter="<?= htmlspecialchars($typeValue) ?>"><i class="bi <?= htmlspecialchars($typeData['icon']) ?> me-1"></i> <?= htmlspecialchars($typeData['label']) ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="feed-tools">
                        <div class="feed-sdg-filter">
                            <span class="feed-control-label">SDG</span>
                            <i class="bi bi-globe-asia-australia"></i>
                            <select id="sdgFilter" class="form-select">
                                <option value="all">All SDGs</option>
                                <?php foreach ($sdgOptions as $sdgNumber => $sdgTitle): ?>
                                    <option value="<?= $sdgNumber ?>">SDG <?= $sdgNumber ?> - <?= htmlspecialchars($sdgTitle) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="feed-search">
                            <span class="feed-control-label">Search</span>
                            <i class="bi bi-search"></i>
                            <input type="search" id="feedSearch" class="form-control" placeholder="Search updates...">
                        </div>
                    </div>
                </div>

                <?php if (empty($posts)): ?>
                    <div class="text-center py-5">
                        <p class="text-muted italic">No current post to display.</p>
                    </div>
                <?php endif; ?>

                <div id="feedContainer">
                    <?php foreach ($posts as $post): ?>
                        <?php $postCommentCount = (int)($commentCounts[$post['id']] ?? 0); ?>
                        <?php
                        $postSdgs = parseSdgIndicators($post['sdg_indicator'] ?? '[4]');
                        ?>
                        <div class="card elegant-card post-card <?= htmlspecialchars($post['type']) ?>-post" data-post-id="<?= (int)$post['id'] ?>" data-post-title="<?= htmlspecialchars($post['title'], ENT_QUOTES) ?>" data-category="<?= htmlspecialchars($post['type']) ?>" data-sdgs="<?= htmlspecialchars(implode(',', $postSdgs), ENT_QUOTES) ?>" data-search="<?= htmlspecialchars(strtolower($post['title'] . ' ' . $post['content'] . ' ' . $post['type'] . ' sdg ' . implode(' sdg ', $postSdgs)), ENT_QUOTES) ?>">
                            <div class="p-3 d-flex justify-content-between align-items-start gap-3">
                                <div>
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                        <span class="post-type-badge is-<?= htmlspecialchars($post['type']) ?>"><?= htmlspecialchars($postTypeOptions[$post['type']]['label'] ?? ucfirst($post['type'])) ?></span>
                                        <?php foreach ($postSdgs as $sdgNumber): ?>
                                            <span class="sdg-badge"><i class="bi bi-globe-asia-australia me-1"></i>SDG <?= $sdgNumber ?>: <?= htmlspecialchars($sdgOptions[$sdgNumber]) ?></span>
                                        <?php endforeach; ?>
                                        <span class="badge <?= ($post['visibility'] ?? 'public') === 'private' ? 'bg-dark text-white' : 'bg-success bg-opacity-10 text-success border border-success border-opacity-25' ?> rounded-pill px-3 py-2"><i class="bi <?= ($post['visibility'] ?? 'public') === 'private' ? 'bi-lock-fill' : 'bi-globe2' ?> me-1"></i><?= ucfirst($post['visibility'] ?? 'public') ?></span>
                                        <span class="post-date"><i class="bi bi-clock me-1"></i><?= date('M d, Y', strtotime($post['created_at'])) ?></span>
                                    </div>
                                    <h2 class="h4 fw-bold mb-0"><?= htmlspecialchars($post['title']) ?></h2>
                                </div>
                                <?php if ($post['type'] == 'event'): ?>
                                    <?php $displayDate = !empty($post['event_date']) ? $post['event_date'] : $post['created_at']; ?>
                                    <div class="date-badge-elegant">
                                        <div class="small fw-bold text-uppercase text-muted"><?= date('M', strtotime($displayDate)) ?></div>
                                        <div class="h3 fw-bold mb-0 text-dark"><?= date('d', strtotime($displayDate)) ?></div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php $postImages = parsePostImagePaths($post['image_path'] ?? null); ?>
                            <?php if (!empty($postImages)): ?>
                                <div class="post-image-grid px-3 <?= count($postImages) > 1 ? 'is-multiple' : '' ?>">
                                    <?php foreach ($postImages as $imageIndex => $imagePath): ?>
                                        <button type="button" class="post-image-button" onclick='openPostImageViewer(<?= json_encode($postImages) ?>, <?= $imageIndex ?>, <?= (int)$post['id'] ?>)'>
                                            <img src="<?= htmlspecialchars($imagePath) ?>" class="post-image img-fluid rounded-4 w-100" alt="Post image <?= $imageIndex + 1 ?>">
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div class="card-body p-3">
                                <p class="post-content text-muted" style="line-height: 1.8; font-size: 1.05rem;">
                                    <?= nl2br(htmlspecialchars($post['content'])) ?>
                                </p>
                                <div class="post-engagement-strip">
                                    <button type="button" class="reaction-summary-button" onclick="openReactionBreakdown(<?= (int)$post['id'] ?>, '<?= htmlspecialchars($post['title'], ENT_QUOTES) ?>')"><i class="bi bi-emoji-smile text-primary me-1"></i><span id="reactionSummaryCount_<?= (int)$post['id'] ?>"><?= (int)$post['likes'] ?></span> reactions</button>
                                    <span data-comment-count="<?= (int)$post['id'] ?>"><i class="bi bi-chat-right-text text-primary me-1"></i><?= $postCommentCount ?> comments</span>
                                </div>

                                <div class="d-flex gap-3 mt-2">
                                    <?php
                                    $isPostLiked = in_array($post['id'], $userLikedPosts);
                                    $postReaction = $userPostReactions[$post['id']] ?? 'love';
                                    $postReaction = isset($reactionOptions[$postReaction]) ? $postReaction : 'love';
                                    $postReactionData = $reactionOptions[$postReaction];
                                    $btnClass = $isPostLiked ? 'btn-primary text-white bg-primary' : 'btn-elegant';
                                    ?>
                                    <div class="dropup reaction-picker flex-grow-1">
                                        <button class="btn <?= $btnClass ?> w-100 reaction-toggle <?= $isPostLiked ? 'is-reacted' : '' ?>" data-reaction="<?= htmlspecialchars($postReaction) ?>" data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="bi <?= $isPostLiked ? $postReactionData['icon'] : 'bi-heart' ?> me-2"></i>
                                            <span class="reaction-label"><?= $isPostLiked ? htmlspecialchars($postReactionData['label']) : 'React' ?></span>
                                            <span id="likeCount_<?= $post['id'] ?>" data-like-count="<?= (int)$post['id'] ?>"><?= $post['likes'] ?></span>
                                        </button>
                                        <div class="dropdown-menu reaction-menu shadow-sm">
                                            <?php foreach ($reactionOptions as $reactionKey => $reaction): ?>
                                                <button class="dropdown-item reaction-option <?= $isPostLiked && $postReaction === $reactionKey ? 'active' : '' ?>" type="button" onclick="reactToPost(<?= $post['id'] ?>, this, '<?= $reactionKey ?>')">
                                                    <i class="bi <?= $reaction['icon'] ?>"></i>
                                                    <span><?= htmlspecialchars($reaction['label']) ?></span>
                                                </button>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <button class="btn btn-elegant flex-grow-1 comment-toggle" data-bs-toggle="collapse" data-bs-target="#comments_<?= $post['id'] ?>">
                                        <i class="bi bi-chat-right-text me-2"></i> Comments <span class="ms-1" data-comment-button-count="<?= (int)$post['id'] ?>">(<?= $postCommentCount ?>)</span>
                                    </button>
                                </div>
                                <?php if (!$isLoggedIn): ?>
                                    <div class="mt-3 p-3 bg-light rounded-4 border d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                                        <span class="small text-muted"><i class="bi bi-lock-fill me-1"></i>Login to comment and view private student updates.</span>
                                        <a href="login.php" class="btn btn-sm btn-primary rounded-pill px-3 fw-bold">Login</a>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="collapse" id="comments_<?= $post['id'] ?>">
                                <div class="p-3 bg-light border-top border-light comment-panel">
                                    <div class="d-flex align-items-center justify-content-between mb-3">
                                        <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-chat-right-text text-primary me-2"></i>Comments</h6>
                                        <span class="small text-muted"><?= $postCommentCount ?> total</span>
                                    </div>
                                    <div id="commentList_<?= $post['id'] ?>" class="mb-3">
                                        <?php
                                        $c_stmt = $pdo->prepare("SELECT * FROM comments WHERE post_id = ? ORDER BY created_at ASC");
                                        $c_stmt->execute([$post['id']]);
                                        $all_comments = $c_stmt->fetchAll(PDO::FETCH_ASSOC);

                                        $comments_by_parent = [];
                                        foreach ($all_comments as $c) {
                                            $parentId = $c['parent_id'] ?? 0;
                                            $comments_by_parent[$parentId][] = $c;
                                        }

                                        if (!empty($comments_by_parent[0])) {
                                            foreach ($comments_by_parent[0] as $comment) {
                                                $likes = $comment['likes'] ?? 0;

                                                // DYNAMIC COMMENT LIKES
                                                $isCommentLiked = in_array($comment['id'], $userLikedComments);
                                                $commentReaction = $userCommentReactions[$comment['id']] ?? 'like';
                                                $commentReaction = isset($reactionOptions[$commentReaction]) ? $commentReaction : 'like';
                                                $commentReactionData = $reactionOptions[$commentReaction];
                                                $cTextClass = $isCommentLiked ? 'text-primary' : 'text-muted';
                                                $cIconClass = $isCommentLiked ? $commentReactionData['icon'] : 'bi-hand-thumbs-up';

                                                echo "<div class='mb-3'>";
                                                echo "  <div class='bg-white rounded-4 border px-3 py-2 shadow-sm'>";
                                                echo "      <span class='fw-bold small text-dark'>" . htmlspecialchars($comment['student_name']) . "</span>";
                                                echo "      <p class='small text-muted mb-0'>" . htmlspecialchars($comment['comment_text']) . "</p>";
                                                echo "  </div>";

                                                if ($isLoggedIn) {
                                                    echo "  <div class='d-flex gap-3 align-items-center mb-2 mt-1 ps-2'>";
                                                    echo "      <div class='dropup reaction-picker comment-reaction-picker'>";
                                                    echo "          <button class='btn btn-link p-0 {$cTextClass} small text-decoration-none reaction-toggle " . ($isCommentLiked ? "is-reacted" : "") . "' data-reaction='{$commentReaction}' data-bs-toggle='dropdown' aria-expanded='false' style='font-size: 0.8rem;'><i class='bi {$cIconClass}'></i> <span class='reaction-label'>" . ($isCommentLiked ? htmlspecialchars($commentReactionData['label']) : "React") . "</span> <span id='commentLike_{$comment['id']}'>{$likes}</span></button>";
                                                    echo "          <div class='dropdown-menu reaction-menu shadow-sm'>";
                                                    foreach ($reactionOptions as $reactionKey => $reaction) {
                                                        $activeClass = $isCommentLiked && $commentReaction === $reactionKey ? " active" : "";
                                                        echo "              <button class='dropdown-item reaction-option{$activeClass}' type='button' onclick=\"reactToComment({$comment['id']}, this, '{$reactionKey}')\"><i class='bi {$reaction['icon']}'></i><span>" . htmlspecialchars($reaction['label']) . "</span></button>";
                                                    }
                                                    echo "          </div>";
                                                    echo "      </div>";
                                                    echo "      <button class='btn btn-link p-0 text-muted small text-decoration-none' style='font-size: 0.8rem;' onclick='toggleReplyBox({$comment['id']})'>Reply</button>";
                                                    echo "  </div>";

                                                    echo "  <div id='replyBox_{$comment['id']}' class='d-none mb-3'>";
                                                    echo "      <div class='input-group rounded-pill overflow-hidden border shadow-sm input-group-sm'>";
                                                    echo "          <input type='text' id='replyInput_{$comment['id']}' class='form-control border-0 ps-3' placeholder='Write a reply...'>";
                                                    echo "          <button class='btn btn-primary px-3' onclick='submitReply({$post['id']}, {$comment['id']})'>Post</button>";
                                                    echo "      </div>";
                                                    echo "  </div>";
                                                }

                                                if (!empty($comments_by_parent[$comment['id']])) {
                                                    echo "<div class='ms-4 ps-3 border-start border-2 border-primary border-opacity-25' id='replyList_{$comment['id']}'>";
                                                    foreach ($comments_by_parent[$comment['id']] as $reply) {
                                                        $replyLikes = $reply['likes'] ?? 0;

                                                        $isReplyLiked = in_array($reply['id'], $userLikedComments);
                                                        $replyReaction = $userCommentReactions[$reply['id']] ?? 'like';
                                                        $replyReaction = isset($reactionOptions[$replyReaction]) ? $replyReaction : 'like';
                                                        $replyReactionData = $reactionOptions[$replyReaction];
                                                        $rTextClass = $isReplyLiked ? 'text-primary' : 'text-muted';
                                                        $rIconClass = $isReplyLiked ? $replyReactionData['icon'] : 'bi-hand-thumbs-up';

                                                        echo "<div class='mb-2'>";
                                                        echo "  <div class='bg-white rounded-4 border px-3 py-2 shadow-sm'>";
                                                        echo "      <span class='fw-bold small text-dark'>" . htmlspecialchars($reply['student_name']) . "</span>";
                                                        echo "      <p class='small text-muted mb-0'>" . htmlspecialchars($reply['comment_text']) . "</p>";
                                                        echo "  </div>";
                                                        if ($isLoggedIn) {
                                                            echo "  <div class='dropup reaction-picker comment-reaction-picker'>";
                                                            echo "      <button class='btn btn-link p-0 {$rTextClass} small text-decoration-none reaction-toggle " . ($isReplyLiked ? "is-reacted" : "") . "' data-reaction='{$replyReaction}' data-bs-toggle='dropdown' aria-expanded='false' style='font-size: 0.75rem;'><i class='bi {$rIconClass}'></i> <span class='reaction-label'>" . ($isReplyLiked ? htmlspecialchars($replyReactionData['label']) : "React") . "</span> <span id='commentLike_{$reply['id']}'>{$replyLikes}</span></button>";
                                                            echo "      <div class='dropdown-menu reaction-menu shadow-sm'>";
                                                            foreach ($reactionOptions as $reactionKey => $reaction) {
                                                                $activeClass = $isReplyLiked && $replyReaction === $reactionKey ? " active" : "";
                                                                echo "          <button class='dropdown-item reaction-option{$activeClass}' type='button' onclick=\"reactToComment({$reply['id']}, this, '{$reactionKey}')\"><i class='bi {$reaction['icon']}'></i><span>" . htmlspecialchars($reaction['label']) . "</span></button>";
                                                            }
                                                            echo "      </div>";
                                                            echo "  </div>";
                                                        }
                                                        echo "</div>";
                                                    }
                                                    echo "</div>";
                                                } else {
                                                    echo "<div class='ms-4 ps-3 border-start border-2 border-primary border-opacity-25' id='replyList_{$comment['id']}'></div>";
                                                }
                                                echo "</div>";
                                            }
                                        } else {
                                            $emptyMessage = $isLoggedIn ? 'Be the first to start the conversation.' : 'No comments yet.';
                                            echo "<p class='text-muted small italic text-center py-2' id='noCommentMsg_{$post['id']}'>" . htmlspecialchars($emptyMessage) . "</p>";
                                        }
                                        ?>
                                    </div>
                                    <?php if ($isLoggedIn): ?>
                                    <div class="comment-composer input-group rounded-pill overflow-hidden border shadow-sm">
                                        <input type="text" id="commentInput_<?= $post['id'] ?>" class="form-control border-0 ps-4" placeholder="Write a comment...">
                                        <button class="btn btn-primary px-4" onclick="submitComment(<?= $post['id'] ?>)"><i class="bi bi-send-fill me-1"></i>Post</button>
                                    </div>
                                    <?php else: ?>
                                        <div class="small text-muted text-center py-2"><i class="bi bi-lock-fill me-1"></i>Login to join the conversation.</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div id="noResultsMsg" class="text-center py-5 d-none">
                    <p class="text-muted italic">No updates found for this category.</p>
                </div>

            </div>

            <div class="col-lg-4">
                <div class="sidebar-sticky">
                    <?php if ($nextEvent): ?>
                        <div class="side-panel next-event-panel mb-3">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span class="side-icon"><i class="bi bi-calendar2-event"></i></span>
                                <h6 class="fw-bold mb-0">Next Event</h6>
                            </div>
                            <div class="small text-muted mb-1"><?= date('F d, Y', strtotime($nextEvent['event_date'])) ?></div>
                            <div class="fw-bold text-dark"><?= htmlspecialchars($nextEvent['title']) ?></div>
                        </div>
                    <?php endif; ?>

                    <div class="side-panel mt-2">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="side-icon"><i class="bi bi-link-45deg"></i></span>
                            <h6 class="fw-bold mb-0">Quick Links</h6>
                        </div>
                        <ul class="list-unstyled">
                            <li class="mb-2"><a href="http://www.aclc.edu.ph/" class="quick-link" target="_blank"><i class="bi bi-globe2"></i><span>Main ACLC Website</span></a></li>
                            <li class="mb-2"><a href="http://www.amaesonline.com/index_pscs.php" class="quick-link" target="_blank"><i class="bi bi-box-arrow-up-right"></i><span>Student Portal Login</span></a></li>
                        </ul>
                    </div>

                    <div class="side-panel contact-panel mt-3">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="side-icon"><i class="bi bi-info-circle"></i></span>
                            <h6 class="fw-bold mb-0">Contact</h6>
                        </div>
                        <div class="contact-list">
                            <div><i class="bi bi-instagram"></i><span>aclccollegemanila</span></div>
                            <div><i class="bi bi-tiktok"></i><span>aclccollegemanila</span></div>
                            <div><i class="bi bi-twitter-x"></i><span>ACLCCollegeMNL</span></div>
                            <div><i class="bi bi-telephone-fill"></i><span>0917 118 6608</span></div>
                            <div><i class="bi bi-envelope-fill"></i><span>admission_manila@ama.edu.ph</span></div>
                            <div><i class="bi bi-messenger"></i><span>ACLC College of Manila</span></div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>

    <div class="modal fade post-image-viewer" id="postImageViewerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered post-image-viewer-dialog">
            <div class="modal-content bg-dark border-0">
                <button type="button" class="image-viewer-back" data-bs-dismiss="modal" aria-label="Back to feed"><i class="bi bi-arrow-left"></i><span>Back</span></button>
                <button type="button" class="btn-close btn-close-white image-viewer-close" data-bs-dismiss="modal" aria-label="Close"></button>
                <button type="button" class="image-viewer-nav image-viewer-prev d-none" onclick="showPreviousPostImage()" aria-label="Previous image"><i class="bi bi-chevron-left"></i></button>
                <div class="modal-body image-viewer-body">
                    <div class="image-viewer-stage">
                        <img id="postImageViewerImg" src="" alt="Post image preview">
                        <div id="postImageViewerCount" class="image-viewer-count d-none"></div>
                    </div>
                    <aside class="image-viewer-panel">
                        <div class="image-viewer-panel-header">
                            <div>
                                <div class="small text-muted fw-bold text-uppercase">Photo</div>
                                <h5 class="fw-bold mb-0" id="viewerPostTitle">Campus update</h5>
                            </div>
                        </div>
                        <div class="image-viewer-panel-body">
                            <div class="viewer-engagement-row">
                                <button type="button" class="reaction-summary-button" id="viewerReactionSummary"><i class="bi bi-emoji-smile text-primary me-1"></i><span id="viewerReactionCount">0</span> reactions</button>
                                <span><i class="bi bi-chat-right-text text-primary me-1"></i><span id="viewerCommentCount">0</span> comments</span>
                            </div>
                            <div id="viewerReactionSlot" class="viewer-reaction-slot"></div>
                            <div class="viewer-comments-header">
                                <h6 class="fw-bold mb-0"><i class="bi bi-chat-right-text text-primary me-2"></i>Comments</h6>
                            </div>
                            <div id="viewerComments" class="viewer-comments-list">
                                <p class="text-muted small text-center py-3 mb-0">No comments yet.</p>
                            </div>
                        </div>
                        <div class="image-viewer-comment-box">
                            <?php if ($isLoggedIn): ?>
                                <div class="comment-composer input-group rounded-pill overflow-hidden border shadow-sm">
                                    <input type="text" id="viewerCommentInput" class="form-control border-0 ps-4" placeholder="Write a comment...">
                                    <button class="btn btn-primary px-4" onclick="submitViewerComment()"><i class="bi bi-send-fill me-1"></i>Post</button>
                                </div>
                            <?php else: ?>
                                <div class="small text-muted text-center py-2"><i class="bi bi-lock-fill me-1"></i>Login to join the conversation.</div>
                            <?php endif; ?>
                        </div>
                    </aside>
                </div>
                <button type="button" class="image-viewer-nav image-viewer-next d-none" onclick="showNextPostImage()" aria-label="Next image"><i class="bi bi-chevron-right"></i></button>
            </div>
        </div>
    </div>

    <div class="modal fade" id="reactionBreakdownModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-bottom-0 pb-0">
                    <div>
                        <h5 class="modal-title fw-bold">Post Reactions</h5>
                        <div class="small text-muted" id="reactionBreakdownTitle">Reaction summary</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div id="reactionBreakdownList" class="reaction-breakdown-list">
                        <div class="text-center text-muted small py-3">Loading reactions...</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>

</html>
