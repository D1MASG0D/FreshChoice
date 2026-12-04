<?php
// FR-08: late / sick statistics (Niya's design)
$flashes    = take_flashes();
$activePage = 'statistics';
?>
<header class="page-header">
    <a href="<?= url('/overview') ?>" class="back-button" aria-label="Back to overview">&#8592;</a>
    <h1>STATISTICS</h1>
</header>

<div class="layout">
    <?php require BASE_PATH . '/app/views/partials/niya_sidebar.php'; ?>

    <main class="content">
        <?php foreach ($flashes as $f): ?>
            <div class="niya-flash niya-flash-<?= e($f['type'] ?? 'success') ?>"><?= e($f['message'] ?? '') ?></div>
        <?php endforeach; ?>

        <section class="filters" aria-labelledby="filtersTitle">
            <h2 class="filters-title" id="filtersTitle">Filters:</h2>

            <div class="filter-row">
                <div class="filter">
                    <span class="filter-label" id="storeLabel">Store:</span>
                    <div id="storeDropdown"></div>
                </div>

                <div class="filter">
                    <span class="filter-label" id="periodLabel">Period:</span>
                    <div id="periodDropdown"></div>
                </div>

                <div class="filter">
                    <span class="filter-label" id="employeeLabel">Employee:</span>
                    <div id="employeeDropdown"></div>
                </div>
            </div>
        </section>

        <div class="charts">
            <section class="chart-panel" aria-labelledby="lateTitle">
                <h2 class="chart-title" id="lateTitle">Days Late</h2>
                <div class="chart" id="lateChart"></div>
            </section>

            <section class="chart-panel" aria-labelledby="absentTitle">
                <h2 class="chart-title" id="absentTitle">Days Absent</h2>
                <div class="chart" id="absentChart"></div>
            </section>
        </div>

        <section class="record">
            <h2 class="filters-title">Record attendance</h2>

            <?php if ($staff === []): ?>
                <p>There are no employees in your store yet.</p>
            <?php else: ?>
                <form class="record-form" method="post" action="<?= url('/statistics/record') ?>">
                    <?= csrf_field() ?>
                    <label>Employee
                        <select name="user_id" required>
                            <?php foreach ($staff as $person): ?>
                                <option value="<?= (int) $person['id'] ?>"><?= e($person['first_name'] . ' ' . $person['last_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Date
                        <input type="date" name="date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
                    </label>
                    <label>What happened
                        <select name="type">
                            <option value="late">Late</option>
                            <option value="sick">Sick</option>
                            <option value="present">Present</option>
                        </select>
                    </label>
                    <label>Minutes late
                        <input type="number" name="minutes_late" min="1" max="600" value="10">
                    </label>
                    <button type="submit">Save</button>
                </form>
            <?php endif; ?>

            <?php if ($recent !== []): ?>
                <table class="record-table">
                    <caption>Latest in your store</caption>
                    <?php foreach ($recent as $row): ?>
                        <tr>
                            <td><?= e(day_label($row['attendance_date'])) ?></td>
                            <td><?= e($row['first_name'] . ' ' . $row['last_name']) ?></td>
                            <td><?= e(ucfirst($row['type'])) ?><?= $row['type'] === 'late' ? ' (' . (int) $row['minutes_late'] . ' min)' : '' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </section>
    </main>
</div>

<style>
.record { padding: 1.5rem 2rem 2rem 1.8rem; border-top: 2px solid var(--green-700); }
.record-form { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 1rem 1.5rem; }
.record-form label { display: flex; flex-direction: column; gap: .35rem; font-size: 1.05rem; font-weight: 500; }
.record-form select, .record-form input {
    min-width: 11rem; height: 2.6rem; padding: 0 1rem; font: inherit; font-size: 1rem;
    color: var(--green-700); background: var(--pill-bg); border: 2px solid var(--green-700); border-radius: 999px;
}
.record-form button {
    height: 2.6rem; padding: 0 2rem; font: inherit; font-weight: 700; color: #fff;
    background: var(--green-700); border: none; border-radius: 999px; cursor: pointer;
}
.record-form button:hover { background: var(--green-900); }
.record-table { margin-top: 1.5rem; border-collapse: collapse; min-width: 28rem; }
.record-table caption { text-align: left; font-weight: 700; color: var(--green-900); padding-bottom: .5rem; }
.record-table td { padding: .45rem 1rem .45rem 0; border-bottom: 1px solid var(--pill-border); }
</style>

<script type="application/json" id="statsData"><?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="<?= BASE_URL ?>/js/statistics.js"></script>