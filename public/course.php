<?php
/**
 * Course page
 * Theory/practice chooser, search, filter chips, item list
 */
require_once __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/layout/partials.php';

$user = auth_require();
$courseId = (int)($_GET['id'] ?? 0);

$course = db_select_one(
    'SELECT c.*, t.name AS term_name, t.is_current
     FROM courses c
     JOIN terms t ON t.id = c.term_id
     WHERE c.id = ?',
    [$courseId]
);

if (!$course) {
    http_response_code(404);
    require __DIR__ . '/../src/layout/header.php';
    echo '<div class="lc-card my-4">';
    lc_empty_state(t('errors.404.title'), t('errors.404.message'), 'bi-compass', base_url('index.php'), t('common.back_home'));
    echo '</div>';
    require __DIR__ . '/../src/layout/footer.php';
    exit;
}

$hasPractical = course_has_practical($course);
$courseTracks = course_tracks($course);

// Theory-only courses open their materials directly; practical courses show
// the Theory/Practice chooser first.
$requestedTrack = $_GET['track'] ?? null;
if (!$hasPractical) {
    $track = 'theory';
} elseif (is_valid_item_track($requestedTrack) && in_array($requestedTrack, $courseTracks, true)) {
    $track = $requestedTrack;
} else {
    $track = null;
}

$uploadTracks = $user ? get_course_upload_tracks($user, $course) : [];
$canUploadHere = $track !== null
    ? can('upload', $courseId, $track)
    : (bool)$uploadTracks;

// Material counts per track (used by the chooser and the switch).
$trackCounts = array_fill_keys($courseTracks, 0);
$trackRows = db_select(
    'SELECT track, COUNT(*) AS total FROM items WHERE course_id = ? GROUP BY track',
    [$courseId]
);
foreach ($trackRows as $row) {
    if (isset($trackCounts[$row['track']])) {
        $trackCounts[$row['track']] = (int)$row['total'];
    }
}
$totalItems = array_sum($trackCounts);

// Load materials only after the user has selected a track.
$items = [];
$counts = ['lecture' => 0, 'assignment' => 0, 'summary' => 0, 'exam' => 0, 'other' => 0];
$filesByItem = [];

if ($track !== null) {
    $items = db_select(
        'SELECT i.*, u.name AS uploader_name
         FROM items i
         JOIN users u ON u.id = i.uploaded_by
         WHERE i.course_id = ? AND i.track = ?
         ORDER BY i.created_at DESC',
        [$courseId, $track]
    );

    foreach ($items as $it) {
        $counts[$it['type']] = ($counts[$it['type']] ?? 0) + 1;
    }
    foreach ($items as &$it) {
        $it['has_practical'] = $course['has_practical'];
    }
    unset($it);

    if ($items) {
        $ids = array_column($items, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $allFiles = db_select(
            "SELECT * FROM files WHERE item_id IN ($placeholders) ORDER BY created_at",
            $ids
        );
        foreach ($allFiles as $f) {
            $filesByItem[(int)$f['item_id']][] = $f;
        }
    }
}

$color = $course['color'] ?: '#1F6AA5';
$pageTitle = $course['name']
    . ($hasPractical && $track !== null ? ' — ' . item_track_label($track) : '')
    . ' — ' . t('app.name');
$livePage = 'course';

$uploadTrack = $track !== null ? $track : ($uploadTracks[0] ?? null);
$uploadUrl = base_url('admin/upload.php?course_id=' . (int)$course['id']
    . ($uploadTrack !== null ? '&track=' . eu($uploadTrack) : ''));

$crumbs = [
    ['label' => t('nav.home'), 'url' => base_url('index.php')],
    ['label' => $course['term_name'], 'url' => $course['is_current'] ? base_url('index.php') : base_url('archive.php')],
];
if ($hasPractical && $track !== null) {
    $crumbs[] = ['label' => $course['name'], 'url' => base_url('course.php?id=' . (int)$course['id'])];
    $crumbs[] = ['label' => item_track_label($track)];
} else {
    $crumbs[] = ['label' => $course['name']];
}

require __DIR__ . '/../src/layout/header.php';
?>

<div style="--course-color: <?= ea($color) ?>">
    <?php lc_breadcrumb($crumbs); ?>

    <!-- Course header -->
    <section class="lc-card mb-4" aria-labelledby="course-title">
        <div class="course-card-accent"></div>
        <div class="lc-card-body">
            <div class="d-flex flex-wrap align-items-start gap-3">
                <span class="course-card-icon" style="width:56px;height:56px;font-size:26px" aria-hidden="true">
                    <i class="bi bi-journal-bookmark-fill"></i>
                </span>
                <div class="min-w-0 flex-grow-1">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h1 id="course-title" class="h3 mb-0 lc-wrap"><?= e($course['name']) ?></h1>
                        <?php if (!empty($course['code'])): ?>
                            <span class="course-card-code"><?= e($course['code']) ?></span>
                        <?php endif; ?>
                        <?php if ($course['is_current']): ?>
                            <span class="badge-soft-success badge-type"><?= e(t('term.current_badge')) ?></span>
                        <?php endif; ?>
                        <?php if ($hasPractical): ?>
                            <span class="badge-type badge-practice">
                                <i class="bi bi-laptop" aria-hidden="true"></i>
                                <?= e(t('course.practical_badge')) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-3 course-card-meta">
                        <?php if (!empty($course['instructor'])): ?>
                            <span><i class="bi bi-person-badge" aria-hidden="true"></i> <?= e($course['instructor']) ?></span>
                        <?php endif; ?>
                        <span><i class="bi bi-collection" aria-hidden="true"></i> <?= (int)$totalItems ?> <?= e(t('admin.stats.items')) ?></span>
                    </div>
                </div>
                <?php if ($canUploadHere): ?>
                    <a href="<?= ea($uploadUrl) ?>" class="btn btn-primary">
                        <i class="bi bi-upload" aria-hidden="true"></i> <?= e(t('nav.upload')) ?>
                    </a>
                <?php endif; ?>
            </div>

            <?php if ($track !== null): ?>
                <?php if (array_sum($counts) > 0): ?>
                    <!-- Type summary for the selected track -->
                    <div class="d-flex flex-wrap gap-3 mt-3 pt-3 border-top course-card-counts">
                        <?php foreach (['lecture', 'assignment', 'summary', 'exam', 'other'] as $type): ?>
                            <?php if ($counts[$type] > 0): ?>
                                <span class="d-inline-flex align-items-center gap-1">
                                    <span class="badge-type <?= e(item_type_badge($type)) ?>">
                                        <i class="bi <?= e(item_type_icon($type)) ?>" aria-hidden="true"></i>
                                        <?= (int)$counts[$type] ?>
                                    </span>
                                    <?= e(t("item.filter.{$type}")) ?>
                                </span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <!-- Track summary before choosing -->
                <div class="d-flex flex-wrap gap-3 mt-3 pt-3 border-top course-card-counts">
                    <?php foreach ($courseTracks as $t): ?>
                        <span class="d-inline-flex align-items-center gap-1">
                            <span class="badge-type <?= e(item_track_badge($t)) ?>">
                                <i class="bi <?= e(item_track_icon($t)) ?>" aria-hidden="true"></i>
                                <?= (int)$trackCounts[$t] ?>
                            </span>
                            <?= e(item_track_label($t)) ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($track === null): ?>
        <!-- Theory / practice chooser -->
        <section aria-labelledby="track-chooser-heading">
            <div class="mb-3">
                <h2 id="track-chooser-heading" class="h4 mb-1"><?= e(t('course.choose_track')) ?></h2>
                <p class="text-muted mb-0"><?= e(t('course.choose_track_hint')) ?></p>
            </div>

            <div class="row g-3">
                <?php foreach ($courseTracks as $t): ?>
                    <div class="col-12 col-md-6">
                        <a href="<?= ea(base_url('course.php?id=' . (int)$course['id'] . '&track=' . eu($t))) ?>"
                           class="lc-card track-choice-card text-decoration-none">
                            <div class="lc-card-body d-flex flex-column h-100 gap-3">
                                <div class="d-flex align-items-start gap-3">
                                    <span class="track-choice-icon <?= e(item_track_badge($t)) ?>" aria-hidden="true">
                                        <i class="bi <?= e(item_track_icon($t)) ?>"></i>
                                    </span>
                                    <div class="min-w-0 flex-grow-1">
                                        <h3 class="track-choice-title lc-wrap mb-1">
                                            <?= e(t("course.track.{$t}.title")) ?>
                                        </h3>
                                        <p class="track-choice-desc mb-0">
                                            <?= e(t("course.track.{$t}.description")) ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-auto">
                                    <span class="badge-type <?= e(item_track_badge($t)) ?>">
                                        <i class="bi bi-collection" aria-hidden="true"></i>
                                        <?= (int)$trackCounts[$t] ?> <?= e(t('admin.stats.items')) ?>
                                    </span>
                                    <span class="track-choice-action">
                                        <?= e(t('course.open_track')) ?>
                                        <i class="bi bi-chevron-<?= is_rtl() ? 'left' : 'right' ?>" aria-hidden="true"></i>
                                    </span>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php else: ?>
        <?php if ($hasPractical): ?>
            <!-- Track switch -->
            <nav class="track-switch mb-3" aria-label="<?= ea(t('course.switch_track')) ?>">
                <?php foreach ($courseTracks as $t): ?>
                    <a href="<?= ea(base_url('course.php?id=' . (int)$course['id'] . '&track=' . eu($t))) ?>"
                       class="track-switch-link<?= $track === $t ? ' active' : '' ?>"
                       <?= $track === $t ? 'aria-current="page"' : '' ?>>
                        <i class="bi <?= e(item_track_icon($t)) ?>" aria-hidden="true"></i>
                        <span><?= e(item_track_label($t)) ?></span>
                        <span class="track-switch-count"><?= (int)$trackCounts[$t] ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>

        <?php if ($items): ?>
            <!-- Search + filters -->
            <section aria-label="<?= ea(t('common.filter')) ?>">
                <div class="row g-2 align-items-center mb-3">
                    <div class="col-12 col-md-6 col-lg-4">
                        <label for="itemSearch" class="visually-hidden"><?= e(t('common.search')) ?></label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="search" class="form-control" id="itemSearch"
                                   placeholder="<?= ea(t('item.search_placeholder')) ?>" autocomplete="off">
                        </div>
                    </div>
                </div>

                <div class="chip-row mb-3" role="group" aria-label="<?= ea(t('common.filter')) ?>">
                    <button type="button" class="chip active" data-filter-type="all" aria-pressed="true">
                        <i class="bi bi-grid" aria-hidden="true"></i> <?= e(t('item.filter_all')) ?>
                        <span class="chip-count"><?= count($items) ?></span>
                    </button>
                    <?php foreach (['lecture', 'assignment', 'summary', 'exam', 'other'] as $type): ?>
                        <button type="button" class="chip" data-filter-type="<?= e($type) ?>" aria-pressed="false">
                            <i class="bi <?= e(item_type_icon($type)) ?>" aria-hidden="true"></i> <?= e(t("item.filter.{$type}")) ?>
                            <span class="chip-count"><?= (int)$counts[$type] ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Items list -->
            <div class="d-flex flex-column gap-3" id="itemsList">
                <?php foreach ($items as $item): ?>
                    <?php lc_item_card($item, $filesByItem[(int)$item['id']] ?? []); ?>
                <?php endforeach; ?>
            </div>

            <div id="filterEmpty" class="lc-card d-none mt-3">
                <?php lc_empty_state(t('common.no_results'), t('item.search_placeholder'), 'bi-search'); ?>
            </div>
        <?php else: ?>
            <div class="lc-card">
                <?php lc_empty_state(
                    t("course.track.empty.{$track}"),
                    $canUploadHere ? t('upload.title') : '',
                    'bi-journal-x',
                    $canUploadHere ? $uploadUrl : null,
                    $canUploadHere ? t('nav.upload') : null
                ); ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php
$extraJs = '<script src="' . e(asset_url('js/countdown.js')) . '"></script>';
require __DIR__ . '/../src/layout/footer.php';
