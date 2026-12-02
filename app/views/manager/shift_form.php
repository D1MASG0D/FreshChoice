<?php
/** FR-04 (new shift) and FR-13 (change or remove a shift). */
$isEdit = $shiftId > 0;
$label  = $isEdit ? 'Change this shift' : 'Assign a shift';
?>

<div class="row">
    <div class="col-lg-6">
        <h1 class="h3 mb-3"><?= e($label) ?></h1>

        <?php if ($errors !== []): ?>
            <div class="alert alert-danger">
                <div class="fw-semibold mb-1">This shift was not saved:</div>
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="post" action="<?= url('/shift/save') ?>">
                    <?= csrf_field() ?>
                    <?php if ($isEdit): ?>
                        <input type="hidden" name="shift_id" value="<?= (int) $shiftId ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label" for="store_id">Store</label>
                        <select class="form-select" id="store_id" name="store_id" required>
                            <option value="">Choose a store</option>
                            <?php foreach ($stores as $store): ?>
                                <option value="<?= (int) $store['id'] ?>"
                                    <?= (int) $values['store_id'] === (int) $store['id'] ? 'selected' : '' ?>>
                                    <?= e($store['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="user_id">Employee</label>
                        <select class="form-select" id="user_id" name="user_id" required>
                            <option value="">Choose an employee</option>
                            <?php foreach ($employees as $employee): ?>
                                <option value="<?= (int) $employee['id'] ?>"
                                    <?= (int) $values['user_id'] === (int) $employee['id'] ? 'selected' : '' ?>>
                                    <?= e($employee['first_name'] . ' ' . $employee['last_name']) ?>
                                    (<?= e($employee['store_name'] ?? 'no store') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">The home store is shown, but an employee may work in any store.</div>
                    </div>

                    <div id="live-suggestions" class="mb-3 p-3 rounded border border-success-subtle bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold text-success small">Available Employees (Auto-Suggest)</span>
                            <button type="button" id="auto-pick-btn" class="btn btn-sm btn-success py-0 px-2" style="display:none;">
                                Auto-select #1
                            </button>
                        </div>
                        <div id="live-suggestions-body" class="small text-muted">
                            Checking availability...
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="work_date">Date</label>
                        <input class="form-control" type="date" id="work_date" name="work_date"
                               min="<?= e($minDate) ?>" max="<?= e($maxDate) ?>"
                               value="<?= e($values['work_date']) ?>" required>
                    </div>

                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label" for="start_time">Start</label>
                            <input class="form-control" type="time" id="start_time" name="start_time"
                                   value="<?= e($values['start_time']) ?>" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label" for="end_time">End</label>
                            <input class="form-control" type="time" id="end_time" name="end_time"
                                   value="<?= e($values['end_time']) ?>" required>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-success" type="submit"><?= e($label) ?></button>
                        <button class="btn btn-outline-success" type="submit"
                                formaction="<?= url('/shift/suggest') ?>" formnovalidate>
                            Auto-suggest by availability
                        </button>
                        <a class="btn btn-outline-secondary" href="<?= url('/calendar?week=' . monday_of($values['work_date'])) ?>">Cancel</a>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($isEdit): ?>
            <div class="card border-success-subtle mt-3">
                <div class="card-body">
                    <h2 class="h6 text-success">Ask for cover</h2>
                    <p class="small text-muted mb-2">
                        Broadcast this shift to Open Shifts so another employee in the same store can take it over.
                    </p>
                    <form method="post" action="<?= url('/shift/cover') ?>"
                          onsubmit="return confirm('Post this shift to Open Shifts so another employee can claim it?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="shift_id" value="<?= (int) $shiftId ?>">
                        <button class="btn btn-outline-success btn-sm" type="submit">Post for cover</button>
                    </form>
                </div>
            </div>

            <div class="card border-danger-subtle mt-3">
                <div class="card-body">
                    <h2 class="h6 text-danger">Remove this shift</h2>
                    <form method="post" action="<?= url('/shift/delete') ?>"
                          onsubmit="return confirm('Remove this shift from the schedule?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="shift_id" value="<?= (int) $shiftId ?>">

                        <div class="mb-2">
                            <label class="form-label small" for="delete_reason">Reason (optional)</label>
                            <input class="form-control form-control-sm" type="text" id="delete_reason"
                                   name="reason" maxlength="255" placeholder="For example: employee is sick">
                        </div>

                        <button class="btn btn-outline-danger btn-sm" type="submit">Remove shift</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    const storeEl  = document.getElementById('store_id');
    const dateEl   = document.getElementById('work_date');
    const startEl  = document.getElementById('start_time');
    const endEl    = document.getElementById('end_time');
    const userEl   = document.getElementById('user_id');
    const bodyEl   = document.getElementById('live-suggestions-body');
    const pickBtn  = document.getElementById('auto-pick-btn');
    const shiftId  = <?= (int) $shiftId ?>;
    const endpoint = <?= json_encode(url('/shift/suggest-json')) ?>;
    let bestId     = null;

    function esc(str) {
        const d = document.createElement('div');
        d.textContent = String(str);
        return d.innerHTML;
    }

    async function loadSuggestions() {
        const storeId = storeEl.value;
        const date    = dateEl.value;
        const start   = startEl.value;
        const end     = endEl.value;

        if (!storeId || !date || !start || !end) {
            pickBtn.style.display = 'none';
            bodyEl.innerHTML = 'Pick a store, date, and start/end time to see available employees.';
            return;
        }

        bodyEl.textContent = 'Checking availability...';
        try {
            const q = new URLSearchParams({ store_id: storeId, work_date: date, start_time: start, end_time: end, shift_id: shiftId });
            const res = await fetch(endpoint + '?' + q.toString(), { credentials: 'same-origin' });
            const data = await res.json();

            if (!data.candidates || data.candidates.length === 0) {
                bestId = null;
                pickBtn.style.display = 'none';
                bodyEl.innerHTML = '<span class="text-warning-emphasis">No employee has approved availability without conflicts for this slot. Try another day/time (e.g. Wed 2026-12-02 12:00–18:00) or select manually.</span>';
                return;
            }

            bestId = String(data.candidates[0].id);
            pickBtn.style.display = 'inline-block';

            let html = '<div class="list-group list-group-flush">';
            data.candidates.forEach((c, i) => {
                const badge = i === 0 ? ' <span class="badge text-bg-success">Best match</span>' : '';
                const home  = c.is_home_store ? ' · <span class="text-success fw-semibold">Home store</span>' : '';
                html += `<div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center bg-transparent">
                    <div>
                        <div class="fw-semibold">#${i + 1} ${esc(c.name)}${badge}</div>
                        <div class="text-muted">${esc(c.store_name)}${home} · ${Number(c.weekly_hours).toFixed(1)} / ${c.contract_hours} h</div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-success" data-emp-id="${c.id}">Select</button>
                </div>`;
            });
            html += '</div>';
            bodyEl.innerHTML = html;

            bodyEl.querySelectorAll('button[data-emp-id]').forEach(btn => {
                btn.addEventListener('click', () => {
                    userEl.value = btn.getAttribute('data-emp-id');
                });
            });
        } catch (err) {
            pickBtn.style.display = 'none';
            bodyEl.textContent = 'Could not load suggestions automatically. Use the Auto-suggest button below.';
        }
    }

    pickBtn.addEventListener('click', () => {
        if (bestId) userEl.value = bestId;
    });

    [storeEl, dateEl, startEl, endEl].forEach(el => el.addEventListener('change', loadSuggestions));
    loadSuggestions();
})();
</script>
