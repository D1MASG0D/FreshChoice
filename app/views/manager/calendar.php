<?php
/** FR-05: Manager Weekly Calendar styled in Niya's NEW Manager Design (sidebar + green theme). */
$flashes    = take_flashes();
$activePage = 'calendar';
?>
<header class="page-header">
    <a href="<?= url('/overview') ?>" class="back-button" aria-label="Back to overview">&#8592;</a>
    <h1>CALENDAR</h1>
</header>

<div class="layout">
    <?php require BASE_PATH . '/app/views/partials/niya_sidebar.php'; ?>

    <main class="content" style="flex-direction:column; align-items:stretch; padding:22px 26px; gap:16px;">
        <?php foreach ($flashes as $f): ?>
            <div class="niya-flash niya-flash-<?= e($f['type'] ?? 'success') ?>" style="margin:0; max-width:none;"><?= e($f['message'] ?? '') ?></div>
        <?php endforeach; ?>

        <!-- Top controls: Store filter pills + Week navigation -->
        <div class="cal-toolbar">
            <div class="cal-filters">
                <span class="cal-filter-label">Filter:</span>
                <a class="cal-pill <?= $storeId === 0 ? 'active' : '' ?>"
                   href="<?= url('/calendar?week=' . $monday . '&store=0') ?>">All stores</a>
                <?php foreach ($stores as $store): ?>
                    <a class="cal-pill <?= $storeId === (int) $store['id'] ? 'active' : '' ?>"
                       href="<?= url('/calendar?week=' . $monday . '&store=' . (int) $store['id']) ?>">
                        <?= e($store['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="cal-week-nav">
                <a class="cal-pill" href="<?= url('/calendar?week=' . $previous . '&store=' . $storeId) ?>">&larr; Previous</a>
                <span class="cal-week-label"><?= e(day_label($days[0])) ?> &ndash; <?= e(day_label($days[6])) ?></span>
                <a class="cal-pill" href="<?= url('/calendar?week=' . $next . '&store=' . $storeId) ?>">Next &rarr;</a>
            </div>
        </div>

        <!-- 7-day calendar grid -->
        <div class="cal-grid-wrap">
            <table class="cal-table">
                <thead>
                    <tr>
                        <?php foreach ($days as $day): ?>
                            <th>
                                <div class="cal-day-name"><?= e(strtoupper(date('D', strtotime($day)))) ?></div>
                                <div class="cal-day-date"><?= e(date('j M', strtotime($day))) ?></div>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <?php foreach ($days as $day): ?>
                            <td>
                                <?php if ($grid[$day] === []): ?>
                                    <div class="cal-empty">No shifts</div>
                                <?php else: ?>
                                    <?php foreach ($grid[$day] as $shift): ?>
                                        <a class="cal-shift" href="<?= url('/shift/edit?id=' . (int) $shift['id']) ?>">
                                            <div class="cal-shift-time"><?= e(hhmm($shift['start_time'])) ?>–<?= e(hhmm($shift['end_time'])) ?></div>
                                            <div class="cal-shift-name"><?= e($shift['first_name'] . ' ' . $shift['last_name']) ?></div>
                                            <div class="cal-shift-store"><?= e($shift['store_name']) ?></div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>

                                <div class="cal-coverage">
                                    <?php foreach ($stores as $store): ?>
                                        <?php
                                        if ($storeId > 0 && $storeId !== (int) $store['id']) {
                                            continue;
                                        }
                                        $scheduled = $coverage[$day][(int) $store['id']] ?? 0;
                                        $wanted    = (int) $store['min_staff'];
                                        $short     = $scheduled < $wanted;
                                        ?>
                                        <span class="cal-cov-badge <?= $short ? 'short' : 'ok' ?>">
                                            <?= e(str_replace('FreshChoice ', '', $store['name'])) ?>: <?= $scheduled ?>/<?= $wanted ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Bottom action bar (matching Niya's mockup: Shift posts + Auto-fill + Assign +) -->
        <div class="cal-actions">
            <div style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
                <a class="cal-cta" href="<?= url('/posts') ?>">Shift posts</a>
                <a class="cal-cta cal-cta-outline" href="<?= url('/changes') ?>">Shift changes</a>
                <form method="post" action="<?= url('/calendar/auto-fill') ?>" style="margin:0;"
                      onsubmit="return confirm('Auto-fill understaffed days this week using approved employee availabilities?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="week" value="<?= e($monday) ?>">
                    <input type="hidden" name="store" value="<?= (int) $storeId ?>">
                    <button type="submit" class="cal-cta">Auto-fill week</button>
                </form>
            </div>

            <a class="cal-assign" href="<?= url('/shift/new') ?>">
                <span>ASSIGN</span>
                <span class="cal-plus"><i class="bi bi-plus-lg"></i></span>
            </a>
        </div>

        <p style="margin:0; font-size:13px; color:#5a6b60;">
            Click any shift card to edit, ask for cover, or remove it. Yellow badges mark days below minimum store staffing.
        </p>
    </main>
</div>

<style>
.cal-toolbar {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}
.cal-filters, .cal-week-nav {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}
.cal-filter-label {
    font-weight: 700;
    color: var(--green-900);
    font-size: 14px;
}
.cal-pill {
    display: inline-block;
    padding: 7px 14px;
    border-radius: 999px;
    border: 1.5px solid var(--green-700);
    background: var(--green-100);
    color: var(--green-900);
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    transition: background .15s, color .15s;
}
.cal-pill:hover, .cal-pill.active {
    background: var(--green-700);
    color: #fff;
}
.cal-week-label {
    font-weight: 700;
    color: var(--green-900);
    font-size: 15px;
    padding: 0 6px;
}
.cal-grid-wrap {
    width: 100%;
    overflow-x: auto;
    border: 2px solid var(--green-700);
    border-radius: 14px;
    background: #fff;
}
.cal-table {
    width: 100%;
    min-width: 780px;
    border-collapse: collapse;
    table-layout: fixed;
}
.cal-table th {
    background: var(--pill-bg);
    color: var(--green-900);
    padding: 12px 6px;
    border-bottom: 2px solid var(--green-700);
    border-right: 1px solid var(--grid-line);
    text-align: center;
}
.cal-table th:last-child, .cal-table td:last-child { border-right: none; }
.cal-day-name { font-size: 14px; font-weight: 700; letter-spacing: .04em; }
.cal-day-date { font-size: 12px; color: var(--green-700); margin-top: 2px; }
.cal-table td {
    vertical-align: top;
    padding: 10px 8px;
    background: #f7fbf5;
    border-right: 1px solid var(--grid-line);
    min-height: 220px;
}
.cal-empty {
    text-align: center;
    font-size: 12px;
    color: #7c9082;
    padding: 14px 4px;
}
.cal-shift {
    display: block;
    text-decoration: none;
    background: #fff;
    border: 1.5px solid var(--grid-line);
    border-left: 4px solid var(--green-700);
    border-radius: 10px;
    padding: 7px 8px;
    margin-bottom: 8px;
    color: var(--green-900);
    transition: transform .1s, box-shadow .1s;
}
.cal-shift:hover {
    transform: translateY(-1px);
    box-shadow: 0 3px 8px rgba(23, 64, 45, 0.12);
    border-color: var(--green-700);
}
.cal-shift-time { font-size: 12px; font-weight: 700; color: var(--green-700); }
.cal-shift-name { font-size: 13px; font-weight: 600; margin-top: 2px; }
.cal-shift-store { font-size: 11px; color: #5a6b60; margin-top: 1px; }
.cal-coverage {
    margin-top: 8px;
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.cal-cov-badge {
    display: block;
    text-align: center;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 6px;
    border-radius: 999px;
}
.cal-cov-badge.ok { background: #d6eed8; color: #17402d; }
.cal-cov-badge.short { background: #fff3cd; color: #7a5800; }
.cal-actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-top: 4px;
}
.cal-cta {
    display: inline-block;
    padding: 11px 24px;
    border-radius: 999px;
    border: 2px solid var(--green-700);
    background: var(--green-700);
    color: #fff;
    text-decoration: none;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
}
.cal-cta:hover { background: var(--green-900); border-color: var(--green-900); }
.cal-cta-outline { background: var(--green-100); color: var(--green-900); }
.cal-cta-outline:hover { background: var(--green-700); color: #fff; }
.cal-assign {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    color: var(--green-900);
    font-weight: 700;
    font-size: 15px;
    letter-spacing: .04em;
}
.cal-plus {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: var(--green-700);
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}
.cal-assign:hover .cal-plus { background: var(--green-900); }
</style>
