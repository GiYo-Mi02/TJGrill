<?php
/**
 * TJ Grill Admin — Catering Calendar View
 */
$pageTitle = 'Catering Calendar';
require_once dirname(__DIR__) . '/includes/auth-check.php';

// Get month/year from query string
$month = (int)($_GET['month'] ?? date('n'));
$year = (int)($_GET['year'] ?? date('Y'));
if ($month < 1) { $month = 12; $year--; }
if ($month > 12) { $month = 1; $year++; }

$firstDay = mktime(0, 0, 0, $month, 1, $year);
$daysInMonth = (int)date('t', $firstDay);
$startDow = (int)date('w', $firstDay); // 0=Sun
$monthName = date('F Y', $firstDay);

// Get events for the month
$startDate = date('Y-m-01', $firstDay);
$endDate = date('Y-m-t', $firstDay);

$events = $db->selectAll(
    "SELECT inquiry_id, full_name, event_type, event_date, guest_count, status 
     FROM catering_inquiries 
     WHERE event_date BETWEEN ? AND ?
     ORDER BY event_date ASC",
    [$startDate, $endDate]
);

// Group by date
$eventsByDate = [];
foreach ($events as $ev) {
    $d = $ev['event_date'];
    if (!isset($eventsByDate[$d])) $eventsByDate[$d] = [];
    $eventsByDate[$d][] = $ev;
}

$prevMonth = $month - 1;
$prevYear = $year;
if ($prevMonth < 1) { $prevMonth = 12; $prevYear--; }
$nextMonth = $month + 1;
$nextYear = $year;
if ($nextMonth > 12) { $nextMonth = 1; $nextYear++; }

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<ul class="breadcrumb">
    <li><a href="<?= getAdminUrl() ?>">Dashboard</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li><a href="<?= getAdminUrl('catering/') ?>">Catering</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li class="current">Calendar</li>
</ul>

<div class="page-header">
    <div>
        <h1><i class="fas fa-calendar-alt"></i> Catering Calendar</h1>
        <p class="page-subtitle">Upcoming catering events</p>
    </div>
    <div class="page-actions">
        <a href="?month=<?= $prevMonth ?>&year=<?= $prevYear ?>" class="btn btn-outline btn-sm">
            <i class="fas fa-chevron-left"></i>
        </a>
        <span style="font-weight:600;font-size:1.1rem;padding:0 12px;"><?= $monthName ?></span>
        <a href="?month=<?= $nextMonth ?>&year=<?= $nextYear ?>" class="btn btn-outline btn-sm">
            <i class="fas fa-chevron-right"></i>
        </a>
        <a href="?month=<?= date('n') ?>&year=<?= date('Y') ?>" class="btn btn-sm btn-primary ml-2">Today</a>
    </div>
</div>

<div class="card">
    <div class="card-body" style="padding:0;">
        <div class="calendar-grid">
            <div class="calendar-header-cell">Sun</div>
            <div class="calendar-header-cell">Mon</div>
            <div class="calendar-header-cell">Tue</div>
            <div class="calendar-header-cell">Wed</div>
            <div class="calendar-header-cell">Thu</div>
            <div class="calendar-header-cell">Fri</div>
            <div class="calendar-header-cell">Sat</div>

            <?php
            // Empty cells before first day
            for ($i = 0; $i < $startDow; $i++):
            ?>
            <div class="calendar-cell empty"></div>
            <?php endfor; ?>

            <?php for ($day = 1; $day <= $daysInMonth; $day++):
                $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
                $isToday = $dateStr === date('Y-m-d');
                $hasEvents = isset($eventsByDate[$dateStr]);
            ?>
            <div class="calendar-cell <?= $isToday ? 'today' : '' ?> <?= $hasEvents ? 'has-events' : '' ?>">
                <div class="calendar-day"><?= $day ?></div>
                <?php if ($hasEvents): ?>
                    <?php foreach ($eventsByDate[$dateStr] as $ev): ?>
                    <a href="<?= getAdminUrl('catering/view.php?id=' . $ev['inquiry_id']) ?>" 
                       class="calendar-event calendar-event-<?= $ev['status'] ?>">
                        <i class="fas fa-<?= $ev['event_type'] === 'wedding' ? 'ring' : ($ev['event_type'] === 'birthday' ? 'birthday-cake' : ($ev['event_type'] === 'corporate' ? 'building' : 'utensils')) ?>"></i>
                        <?= e($ev['full_name']) ?>
                        <small>(<?= $ev['guest_count'] ?>)</small>
                    </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php endfor; ?>

            <?php
            // Empty cells after last day
            $totalCells = $startDow + $daysInMonth;
            $remaining = $totalCells % 7 ? 7 - ($totalCells % 7) : 0;
            for ($i = 0; $i < $remaining; $i++):
            ?>
            <div class="calendar-cell empty"></div>
            <?php endfor; ?>
        </div>
    </div>
</div>

<!-- Legend -->
<div class="card mt-3">
    <div class="card-body" style="display:flex;gap:20px;flex-wrap:wrap;align-items:center;">
        <strong style="margin-right:8px;">Legend:</strong>
        <span><span class="badge badge-warning">New</span></span>
        <span><span class="badge badge-info">Reviewed</span></span>
        <span><span class="badge badge-primary">Quoted</span></span>
        <span><span class="badge badge-success">Confirmed</span></span>
        <span><span class="badge badge-danger">Declined</span></span>
    </div>
</div>

<?php
$extraScripts = <<<'STYLES'
<style>
.calendar-grid{display:grid;grid-template-columns:repeat(7,1fr);border-top:1px solid #e2e8f0;border-left:1px solid #e2e8f0;}
.calendar-header-cell{padding:10px;text-align:center;font-weight:600;font-size:.8rem;text-transform:uppercase;color:#64748b;background:#f8fafc;border-right:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;}
.calendar-cell{min-height:100px;padding:6px;border-right:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;background:#fff;position:relative;}
.calendar-cell.empty{background:#f8fafc;}
.calendar-cell.today{background:#fff9e6;}
.calendar-day{font-size:.85rem;font-weight:600;color:#334155;margin-bottom:4px;}
.calendar-cell.today .calendar-day{color:#d93025;font-weight:700;}
.calendar-event{display:block;padding:3px 6px;border-radius:4px;font-size:.72rem;margin-bottom:3px;text-decoration:none;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.calendar-event i{margin-right:3px;}
.calendar-event small{opacity:.8;}
.calendar-event-new{background:#f59e0b;}
.calendar-event-reviewed{background:#3b82f6;}
.calendar-event-quoted{background:#6366f1;}
.calendar-event-confirmed{background:#10b981;}
.calendar-event-declined{background:#ef4444;opacity:.6;}
@media(max-width:768px){
    .calendar-cell{min-height:60px;padding:3px;}
    .calendar-day{font-size:.75rem;}
    .calendar-event{font-size:.65rem;padding:2px 4px;}
}
</style>
STYLES;
require_once dirname(__DIR__) . '/includes/footer.php';
?>
