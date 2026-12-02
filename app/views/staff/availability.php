<?php
/** FR-09: Employee Weekly Availability (Alya's availability.html wired live to freshchoice_db.availability). */
$flashes  = $_SESSION['flashes'] ?? [];
unset($_SESSION['flashes']);
$dayNames = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
?>
<div class="phone">

    <header class="page-heading">
        <a href="<?= url('/overview') ?>" aria-label="Back to dashboard">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h1>My Availability</h1>
    </header>

    <?php foreach ($flashes as $f): ?>
        <div class="emp-flash emp-flash-<?= e($f['type'] ?? 'success') ?>"><?= e($f['message'] ?? '') ?></div>
    <?php endforeach; ?>

    <main class="page-content">
        <?php if ($errors !== []): ?>
            <div class="emp-flash emp-flash-danger" style="margin:0 0 14px;">
                <?php foreach ($errors as $err): ?>
                    <div><?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h2>Add Weekly Slot</h2>
        <p>Let your manager know when you can work each week.</p>

        <form method="post" action="<?= url('/availability/save') ?>" style="margin:14px 0 24px;">
            <?= csrf_field() ?>

            <div class="emp-form-field">
                <label for="weekday">Day of Week</label>
                <select id="weekday" name="weekday" required>
                    <?php foreach ($dayNames as $num => $name): ?>
                        <option value="<?= $num ?>" <?= (int) $values['weekday'] === $num ? 'selected' : '' ?>>
                            <?= e($name) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="emp-form-field">
                <label for="start_time">Start Time</label>
                <input type="time" id="start_time" name="start_time" value="<?= e($values['start_time']) ?>" required>
            </div>

            <div class="emp-form-field">
                <label for="end_time">End Time</label>
                <input type="time" id="end_time" name="end_time" value="<?= e($values['end_time']) ?>" required>
            </div>

            <button class="green-button" type="submit">Save Availability</button>
        </form>

        <h2 class="history-title">Submitted Availability</h2>

        <?php if ($slots === []): ?>
            <div class="notification">
                <i class="bi bi-clock"></i>
                <div>
                    <h3>No slots submitted yet</h3>
                    <p>Add your weekly working hours above.</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($slots as $slot): ?>
                <?php $st = $slot['status'] ?? 'pending'; ?>
                <div class="notification completed">
                    <i class="bi bi-clock"></i>
                    <div>
                        <h3><?= e($dayNames[(int) $slot['weekday']] ?? ('Day ' . (int) $slot['weekday'])) ?></h3>
                        <p><strong><?= e(hhmm($slot['start_time'])) ?>–<?= e(hhmm($slot['end_time'])) ?></strong></p>
                        <p><span class="emp-badge emp-badge-<?= e($st) ?>"><?= e($st) ?></span></p>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

</div>
