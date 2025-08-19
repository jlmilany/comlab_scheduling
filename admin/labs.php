<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
requireAuth();

// CSRF token (ensure exists for both GET and POST)
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// Helpers
function verify_csrf() {
    if (!isset($_POST['csrf_token'], $_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        header("Location: labs.php?error=Invalid session token");
        exit();
    }
}
function require_str($value, $maxLen = 150) {
    $v = trim((string)$value);
    if ($v === '' || mb_strlen($v) > $maxLen) return false;
    return $v;
}
function require_int_min($value, $min = 1, $max = 1000000000) {
    $n = filter_var($value, FILTER_VALIDATE_INT);
    if ($n === false || $n < $min || $n > $max) return false;
    return $n;
}
function valid_day($d) {
    static $days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
    return in_array($d, $days, true) ? $d : false;
}
function has_overlap($pdo, $labId, $day, $open, $close, $excludeId = null) {
    $sql = "SELECT 1 FROM lab_schedules
            WHERE lab_id = ? AND day_of_week = ?
              AND NOT (close_time <= ? OR open_time >= ?)";
    $params = [$labId, $day, $open, $close];
    if ($excludeId) { $sql .= " AND id <> ?"; $params[] = $excludeId; }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (bool)$stmt->fetchColumn();
}

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (isset($_POST['add_lab']) || isset($_POST['update_lab'])) {
        $lab_name = require_str($_POST['lab_name']);
        $location = isset($_POST['location']) ? trim($_POST['location']) : '';
        $capacity = require_int_min($_POST['capacity']);
        $description = isset($_POST['description']) ? trim($_POST['description']) : '';

        if ($lab_name === false || $capacity === false) {
            header("Location: labs.php?error=Invalid lab data");
            exit();
        }

        if (isset($_POST['add_lab'])) {
            // Optional uniqueness
            $exists = $pdo->prepare("SELECT lab_id FROM labs WHERE lab_name = ?");
            $exists->execute([$lab_name]);
            if ($exists->fetch()) {
                header("Location: labs.php?error=Lab name already exists");
                exit();
            }
            $stmt = $pdo->prepare("INSERT INTO labs (lab_name, location, capacity, description) VALUES (?, ?, ?, ?)");
            $stmt->execute([$lab_name, $location, $capacity, $description]);
            header("Location: labs.php?success=Lab added successfully");
            exit();
        } else {
            $lab_id = require_int_min($_POST['lab_id'], 1);
            if ($lab_id === false) { header("Location: labs.php?error=Invalid lab"); exit(); }

            $exists = $pdo->prepare("SELECT lab_id FROM labs WHERE lab_name = ? AND lab_id <> ?");
            $exists->execute([$lab_name, $lab_id]);
            if ($exists->fetch()) {
                header("Location: labs.php?error=Lab name already exists");
                exit();
            }

            $stmt = $pdo->prepare("UPDATE labs SET lab_name = ?, location = ?, capacity = ?, description = ? WHERE lab_id = ?");
            $stmt->execute([$lab_name, $location, $capacity, $description, $lab_id]);
            header("Location: labs.php?success=Lab updated successfully");
            exit();
        }
    }

    if (isset($_POST['delete_lab'])) {
        $lab_id = require_int_min($_POST['lab_id'], 1);
        if ($lab_id === false) { header("Location: labs.php?error=Invalid lab"); exit(); }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("DELETE FROM lab_schedules WHERE lab_id = ?");
            $stmt->execute([$lab_id]);
            $stmt = $pdo->prepare("DELETE FROM labs WHERE lab_id = ?");
            $stmt->execute([$lab_id]);
            $pdo->commit();
            header("Location: labs.php?success=Lab and all its schedules deleted successfully");
            exit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            header("Location: labs.php?error=Unable to delete lab");
            exit();
        }
    }

    if (isset($_POST['add_schedule']) || isset($_POST['update_schedule'])) {
        $lab_id = require_int_min($_POST['schedule_lab_id'], 1);
        $day_of_week = valid_day($_POST['day_of_week'] ?? '');
        $open_time = $_POST['open_time'] ?? '';
        $close_time = $_POST['close_time'] ?? '';

        if ($lab_id === false || !$day_of_week) {
            header("Location: labs.php?error=Invalid schedule data");
            exit();
        }
        if (strtotime($close_time) <= strtotime($open_time)) {
            header("Location: labs.php?error=Close time must be after open time");
            exit();
        }

        if (isset($_POST['add_schedule'])) {
            if (has_overlap($pdo, $lab_id, $day_of_week, $open_time, $close_time)) {
                header("Location: labs.php?error=Schedule overlaps an existing entry");
                exit();
            }
            $stmt = $pdo->prepare("INSERT INTO lab_schedules (lab_id, day_of_week, open_time, close_time) VALUES (?, ?, ?, ?)");
            $stmt->execute([$lab_id, $day_of_week, $open_time, $close_time]);
            header("Location: labs.php?success=Schedule added successfully");
            exit();
        } else {
            $schedule_id = require_int_min($_POST['schedule_id'], 1);
            if ($schedule_id === false) { header("Location: labs.php?error=Invalid schedule"); exit(); }

            if (has_overlap($pdo, $lab_id, $day_of_week, $open_time, $close_time, $schedule_id)) {
                header("Location: labs.php?error=Schedule overlaps an existing entry");
                exit();
            }
            $stmt = $pdo->prepare("UPDATE lab_schedules SET day_of_week = ?, open_time = ?, close_time = ? WHERE id = ?");
            $stmt->execute([$day_of_week, $open_time, $close_time, $schedule_id]);
            header("Location: labs.php?success=Schedule updated successfully");
            exit();
        }
    }

    if (isset($_POST['delete_schedule'])) {
        $schedule_id = require_int_min($_POST['schedule_id'], 1);
        if ($schedule_id === false) { header("Location: labs.php?error=Invalid schedule"); exit(); }
        $stmt = $pdo->prepare("DELETE FROM lab_schedules WHERE id = ?");
        $stmt->execute([$schedule_id]);
        header("Location: labs.php?success=Schedule deleted successfully");
        exit();
    }
}

// Get all labs and schedules
$labs = $pdo->query("SELECT * FROM labs ORDER BY lab_name")->fetchAll();
$schedules = $pdo->query("SELECT * FROM lab_schedules ORDER BY lab_id, day_of_week, open_time")->fetchAll();
$schedulesByLab = [];
foreach ($schedules as $schedule) {
    $schedulesByLab[$schedule['lab_id']][] = $schedule;
}

$today = date('l');

$title = "Manage Labs";
include '../includes/header.php';
?>
<div class="container">
    <h1>Manage Computer Labs</h1>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_GET['success']) ?></div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
    <?php endif; ?>

    <div class="actions-bar">
        <button class="btn btn-primary" data-open="lab-modal" data-mode="add">Add Lab</button>
    </div>

    <section class="lab-list">
        <h2 id="labs-heading">Existing Labs</h2>
        <div class="table-wrapper" role="region" aria-labelledby="labs-heading">
            <table class="table" role="table" aria-labelledby="labs-heading">
                <thead>
                <tr role="row">
                    <th scope="col">Lab Name</th>
                    <th scope="col">Location</th>
                    <th scope="col">Capacity</th>
                    <th scope="col">Schedules</th>
                    <th scope="col" class="col-actions">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($labs as $lab): ?>
                    <tr role="row">
                        <td><?= htmlspecialchars($lab['lab_name']) ?></td>
                        <td><?= htmlspecialchars($lab['location']) ?></td>
                        <td><?= htmlspecialchars($lab['capacity']) ?></td>
                        <td>
                            <?php if (!empty($schedulesByLab[$lab['lab_id']])): ?>
                                <div class="schedule-list" role="list" aria-label="Schedules for <?= htmlspecialchars($lab['lab_name']) ?>">
                                    <?php foreach ($schedulesByLab[$lab['lab_id']] as $schedule): ?>
                                        <?php
                                            $isToday = ($schedule['day_of_week'] === $today);
                                            $openFmt = date('g:i A', strtotime($schedule['open_time']));
                                            $closeFmt = date('g:i A', strtotime($schedule['close_time']));
                                            $aria = $schedule['day_of_week'] . ': ' . $openFmt . ' - ' . $closeFmt . ($isToday ? ' (Today)' : '');
                                        ?>
                                        <div class="schedule-item<?= $isToday ? ' is-today' : '' ?>" role="listitem" aria-label="<?= htmlspecialchars($aria, ENT_QUOTES) ?>">
                                            <span class="schedule-day" data-status="open" <?= $isToday ? 'aria-current="date"' : '' ?>>
                                                <?= htmlspecialchars($schedule['day_of_week']) ?>
                                                <?php if ($isToday): ?>
                                                    <span class="badge badge-today" aria-hidden="true">Today</span>
                                                <?php endif; ?>
                                            </span>:
                                            <span class="schedule-time">
                                                <?= $openFmt ?> - <?= $closeFmt ?>
                                            </span>
                                            <button
                                                class="btn btn-xs"
                                                data-open="schedule-modal"
                                                data-mode="edit"
                                                data-schedule-id="<?= (int)$schedule['id'] ?>"
                                                data-lab-id="<?= (int)$lab['lab_id'] ?>"
                                                data-day="<?= htmlspecialchars($schedule['day_of_week'], ENT_QUOTES) ?>"
                                                data-open-time="<?= htmlspecialchars($schedule['open_time'], ENT_QUOTES) ?>"
                                                data-close-time="<?= htmlspecialchars($schedule['close_time'], ENT_QUOTES) ?>"
                                            >Edit</button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <span class="badge badge-muted">No schedules</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="row-actions">
                                <button
                                    class="btn btn-sm"
                                    data-open="lab-modal"
                                    data-mode="edit"
                                    data-lab-id="<?= (int)$lab['lab_id'] ?>"
                                    data-name="<?= htmlspecialchars($lab['lab_name'], ENT_QUOTES) ?>"
                                    data-location="<?= htmlspecialchars($lab['location'], ENT_QUOTES) ?>"
                                    data-capacity="<?= (int)$lab['capacity'] ?>"
                                    data-description="<?= htmlspecialchars($lab['description'], ENT_QUOTES) ?>"
                                >Edit Lab</button>

                                <button
                                    class="btn btn-sm btn-secondary"
                                    data-open="schedule-modal"
                                    data-mode="add"
                                    data-lab-id="<?= (int)$lab['lab_id'] ?>"
                                >Add Schedule</button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<!-- Lab modal -->
<div class="modal" id="lab-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="lab-modal-title">
    <div class="modal__overlay" data-close></div>
    <div class="modal__dialog" role="document">
        <header class="modal__header">
            <h2 id="lab-modal-title" class="modal__title">Add Lab</h2>
            <button class="modal__close" aria-label="Close" data-close>&times;</button>
        </header>

        <form method="POST" id="lab-form" class="modal__body">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES) ?>">
            <input type="hidden" name="lab_id" id="lab_id">

            <div class="form-group">
                <label for="lab_name">Lab Name</label>
                <input type="text" id="lab_name" name="lab_name" required maxlength="150" class="form-control">
            </div>

            <div class="form-group">
                <label for="location">Location</label>
                <input type="text" id="location" name="location" maxlength="150" class="form-control">
            </div>

            <div class="form-group">
                <label for="capacity">Capacity</label>
                <input type="number" id="capacity" name="capacity" min="1" max="1000" required class="form-control">
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="3" maxlength="1000" class="form-control"></textarea>
            </div>

            <footer class="modal__footer">
                <button type="submit" name="add_lab" id="lab-submit" class="btn btn-primary">Add Lab</button>
                <button type="button" class="btn btn-secondary" data-close>Cancel</button>
                <button type="button" id="lab-delete-trigger" class="btn btn-danger" style="display:none;">Delete Lab</button>
            </footer>
        </form>
    </div>
</div>

<!-- Schedule modal -->
<div class="modal" id="schedule-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="schedule-modal-title">
    <div class="modal__overlay" data-close></div>
    <div class="modal__dialog" role="document">
        <header class="modal__header">
            <h2 id="schedule-modal-title" class="modal__title">Add Schedule</h2>
            <button class="modal__close" aria-label="Close" data-close>&times;</button>
        </header>

        <form method="POST" id="schedule-form" class="modal__body">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES) ?>">
            <input type="hidden" name="schedule_id" id="schedule_id">
            <input type="hidden" name="schedule_lab_id" id="schedule_lab_id">

            <div class="form-group">
                <label for="day_of_week">Day of Week</label>
                <select id="day_of_week" name="day_of_week" class="form-control" required>
                    <option>Monday</option>
                    <option>Tuesday</option>
                    <option>Wednesday</option>
                    <option>Thursday</option>
                    <option>Friday</option>
                    <option>Saturday</option>
                    <option>Sunday</option>
                </select>
            </div>

            <div class="form-group">
                <label for="open_time">Open Time</label>
                <input type="time" id="open_time" name="open_time" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="close_time">Close Time</label>
                <input type="time" id="close_time" name="close_time" class="form-control" required>
            </div>

            <footer class="modal__footer">
                <button type="submit" name="add_schedule" id="schedule-submit" class="btn btn-primary">Add Schedule</button>
                <button type="button" class="btn btn-secondary" data-close>Cancel</button>
                <button type="button" id="schedule-delete-trigger" class="btn btn-danger" style="display:none;">Delete Schedule</button>
            </footer>
        </form>
    </div>
</div>

<!-- Confirm delete modal -->
<div class="modal" id="confirm-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="confirm-title" aria-describedby="confirm-desc">
    <div class="modal__overlay" data-close></div>
    <div class="modal__dialog" role="document">
        <header class="modal__header">
            <h2 id="confirm-title" class="modal__title">Confirm deletion</h2>
            <button class="modal__close" aria-label="Close" data-close>&times;</button>
        </header>
        <div class="modal__body">
            <p id="confirm-desc">This action cannot be undone.</p>
        </div>
        <footer class="modal__footer">
            <form method="POST" id="confirm-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES) ?>">
                <input type="hidden" name="lab_id" id="confirm-lab-id">
                <input type="hidden" name="schedule_id" id="confirm-schedule-id">
                <button type="button" class="btn btn-secondary" data-close>Cancel</button>
                <button type="submit" id="confirm-submit" class="btn btn-danger" name="">Delete</button>
            </form>
        </footer>
    </div>
</div>

<style>
/* Utility */
.sr-only {
    position: absolute !important;
    width: 1px; height: 1px;
    padding: 0; margin: -1px; overflow: hidden;
    clip: rect(0,0,0,0); white-space: nowrap; border: 0;
}

/* Layout helpers */
.actions-bar {
    display: flex;
    justify-content: flex-end;
    margin: 1rem 0;
}

/* Table enhancements */
.table-wrapper {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    border-radius: .5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    background: #fff;
}
.table-wrapper:focus-within {
    outline: 2px solid #0ea5e9;
    outline-offset: 2px;
}
.table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
}
.table th, .table td {
    padding: 0.75rem 1rem;
    border-bottom: 1px solid #e9ecef;
    vertical-align: top;
}
.table thead th {
    position: sticky;
    top: 0;
    z-index: 1;
    background-color: #f1f3f5;
    color: #343a40;
    font-weight: 600;
    text-align: left;
}
.table tbody tr:nth-child(even) {
    background-color: #fafafa;
}
.table tbody tr:hover {
    background-color: #e7f5ff;
    transition: background-color 0.2s ease-in-out;
}
.col-actions {
    width: 220px;
}

/* Schedules list */
.schedule-list {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}
.schedule-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding-left: .5rem;
    border-left: 4px solid transparent;
}
.schedule-item.is-today {
    border-left-color: #0ea5e9;
    background: #f0f9ff;
    border-radius: .25rem;
}
.schedule-day {
    font-weight: 700;
    min-width: 90px;
}
.schedule-day[data-status="open"] { /* can be extended to 'closed' if needed */
    /* visual cue intentionally subtle */
}
.schedule-time {
    min-width: 150px;
}

/* Badges */
.badge {
    display: inline-block;
    padding: .125rem .5rem;
    font-size: .75rem;
    border-radius: .5rem;
    border: 1px solid transparent;
    vertical-align: middle;
}
.badge-muted {
    background: #f1f3f5;
    color: #495057;
    border-color: #e9ecef;
}
.badge-today {
    background: #e7f5ff;
    color: #0b7285;
    border-color: #99e9f2;
    margin-left: .25rem;
}

/* Form controls */
.form-group {
    margin-bottom: 1rem;
}
.form-group label {
    display: block;
    margin-bottom: 0.5rem;
}
.form-control {
    width: 100%;
    padding: 0.375rem 0.75rem;
    border: 1px solid #ced4da;
    border-radius: 0.5rem;
    background: rgba(255,255,255,0.9);
}

/* Buttons */
.btn {
    padding: 0.375rem 0.75rem;
    border-radius: 0.5rem;
    cursor: pointer;
    border: 1px solid transparent;
    transition: transform .05s ease, box-shadow .15s ease, background-color .15s ease;
}
.btn:active { transform: translateY(1px); }
.btn:focus-visible { outline: 2px solid #0ea5e9; outline-offset: 2px; }
.btn-primary {
    background-color: #0ea5e9;
    color: white;
    border-color: #0ea5e9;
}
.btn-primary:hover { box-shadow: 0 6px 16px rgba(14,165,233,.35); }
.btn-secondary {
    background-color: #6c757d;
    color: white;
    border-color: #6c757d;
}
.btn-secondary:hover { background-color: #5c636a; }
.btn-danger {
    background-color: #dc3545;
    color: white;
    border-color: #dc3545;
}
.btn-danger:hover { background-color: #c82333; }
.btn-xs {
    padding: 0.1rem 0.25rem;
    font-size: 0.75rem;
}
.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
}
.row-actions { display: flex; gap: .5rem; flex-wrap: wrap; justify-content: flex-end; }

.alert {
    padding: 0.75rem 1.25rem;
    margin-bottom: 1rem;
    border-radius: 0.5rem;
}
.alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}
.alert-danger {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
.text-muted { color: #6c757d; }

/* Glassy modals */
.modal { position: fixed; inset: 0; display: none; z-index: 1000; }
.modal[aria-hidden="false"] { display: block; }
.modal__overlay {
    position: absolute; inset: 0;
    background: rgba(10, 14, 23, 0.4);
    backdrop-filter: blur(2px);
}
.modal__dialog {
    position: relative;
    margin: 5vh auto;
    max-width: 640px;
    width: calc(100% - 2rem);
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,0.6);
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0,0,0,0.25);
    transform: translateY(10px);
    opacity: 0;
    transition: opacity .2s ease, transform .2s ease;
}
.modal[aria-hidden="false"] .modal__dialog {
    transform: translateY(0);
    opacity: 1;
}

.modal__header {
    padding: 1rem 1.25rem;
    color: #fff;
    background: linear-gradient(135deg, #0ea5e9, #6366f1);
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.modal__title { margin: 0; font-size: 1.1rem; font-weight: 700; letter-spacing: .2px; }
.modal__close {
    background: transparent; border: 0; color: #fff; font-size: 1.5rem; cursor: pointer;
}

.modal__body { padding: 1rem 1.25rem; }
.modal__footer { padding: 0 1.25rem 1.25rem; display: flex; gap: .5rem; justify-content: flex-end; }

@media (prefers-reduced-motion: reduce) {
    .modal__dialog { transition: none; }
}

.modal :focus-visible { outline: 3px solid #0ea5e9; outline-offset: 2px; }

/* Scrollbar cosmetics in wrapper */
.table-wrapper::-webkit-scrollbar { height: 8px; }
.table-wrapper::-webkit-scrollbar-track { background: #f1f3f5; }
.table-wrapper::-webkit-scrollbar-thumb { background: #adb5bd; border-radius: 8px; }
.table-wrapper::-webkit-scrollbar-thumb:hover { background: #868e96; }
</style>

<script>
(function() {
  const body = document.body;
  let lastFocused = null;

  function getFocusable(container) {
    return Array.from(container.querySelectorAll(
      'a[href], button:not([disabled]), textarea, input, select, [tabindex]:not([tabindex="-1"])'
    )).filter(el => el.offsetParent !== null || container === el);
  }

  function openModal(modal) {
    lastFocused = document.activeElement;
    modal.setAttribute('aria-hidden', 'false');
    body.style.overflow = 'hidden';
    const focusables = getFocusable(modal);
    if (focusables[0]) focusables[0].focus();

    function onKey(e) {
      if (e.key === 'Escape') closeModal(modal);
      if (e.key === 'Tab') {
        const f = getFocusable(modal);
        const i = f.indexOf(document.activeElement);
        if (f.length === 0) return;
        if (e.shiftKey && (i <= 0)) { e.preventDefault(); f[f.length - 1].focus(); }
        else if (!e.shiftKey && (i === f.length - 1)) { e.preventDefault(); f[0].focus(); }
      }
    }
    modal._onKey = onKey;
    document.addEventListener('keydown', onKey);
  }

  function closeModal(modal) {
    modal.setAttribute('aria-hidden', 'true');
    document.removeEventListener('keydown', modal._onKey || (() => {}));
    body.style.overflow = '';
    if (lastFocused && typeof lastFocused.focus === 'function') lastFocused.focus();

    // Reset forms on close
    if (modal.id === 'lab-modal') resetLabForm();
    if (modal.id === 'schedule-modal') resetScheduleForm();
  }

  document.addEventListener('click', (e) => {
    const openBtn = e.target.closest('[data-open]');
    if (openBtn) {
      const targetId = openBtn.getAttribute('data-open');
      const modal = document.getElementById(targetId);
      if (!modal) return;

      if (targetId === 'lab-modal') {
        const mode = openBtn.getAttribute('data-mode');
        setupLabForm(mode, openBtn.dataset);
      }
      if (targetId === 'schedule-modal') {
        const mode = openBtn.getAttribute('data-mode');
        setupScheduleForm(mode, openBtn.dataset);
      }
      if (targetId === 'confirm-modal') {
        setupConfirm(openBtn.dataset);
      }
      openModal(modal);
    }
    if (e.target.matches('[data-close]')) {
      const modal = e.target.closest('.modal');
      if (modal) closeModal(modal);
    }
  });

  // Lab form helpers
  function resetLabForm() {
    const form = document.getElementById('lab-form');
    if (form) form.reset();
    const id = document.getElementById('lab_id');
    if (id) id.value = '';
    const title = document.getElementById('lab-modal-title');
    if (title) title.textContent = 'Add Lab';
    const submit = document.getElementById('lab-submit');
    if (submit) { submit.textContent = 'Add Lab'; submit.name = 'add_lab'; }
    const del = document.getElementById('lab-delete-trigger');
    if (del) del.style.display = 'none';
  }

  function setupLabForm(mode, data) {
    resetLabForm();
    if (mode === 'edit') {
      document.getElementById('lab-modal-title').textContent = 'Edit Lab';
      document.getElementById('lab_id').value = data.labId || '';
      document.getElementById('lab_name').value = data.name || '';
      document.getElementById('location').value = data.location || '';
      document.getElementById('capacity').value = data.capacity || '';
      document.getElementById('description').value = data.description || '';
      const submit = document.getElementById('lab-submit');
      submit.textContent = 'Update Lab';
      submit.name = 'update_lab';

      const del = document.getElementById('lab-delete-trigger');
      del.style.display = 'inline-block';
      del.onclick = () => {
        // Close lab modal before opening confirmation
        closeModal(document.getElementById('lab-modal'));
        document.getElementById('confirm-title').textContent = 'Delete this lab?';
        document.getElementById('confirm-desc').textContent = 'All schedules for this lab will be deleted. This cannot be undone.';
        document.getElementById('confirm-schedule-id').value = '';
        document.getElementById('confirm-lab-id').value = data.labId || '';
        const confirmSubmit = document.getElementById('confirm-submit');
        confirmSubmit.name = 'delete_lab';
        openModal(document.getElementById('confirm-modal'));
      };
    }
  }

  // Schedule form helpers
  function resetScheduleForm() {
    const form = document.getElementById('schedule-form');
    if (form) form.reset();
    const id = document.getElementById('schedule_id');
    if (id) id.value = '';
    const labId = document.getElementById('schedule_lab_id');
    if (labId) labId.value = '';
    const title = document.getElementById('schedule-modal-title');
    if (title) title.textContent = 'Add Schedule';
    const submit = document.getElementById('schedule-submit');
    if (submit) { submit.textContent = 'Add Schedule'; submit.name = 'add_schedule'; }
    const del = document.getElementById('schedule-delete-trigger');
    if (del) del.style.display = 'none';
  }

  function toHHMM(value) {
    if (!value) return '';
    return value.slice(0,5);
  }

  function setupScheduleForm(mode, data) {
    resetScheduleForm();
    document.getElementById('schedule_lab_id').value = data.labId || '';
    if (mode === 'edit') {
      document.getElementById('schedule-modal-title').textContent = 'Edit Schedule';
      document.getElementById('schedule_id').value = data.scheduleId || '';
      document.getElementById('day_of_week').value = data.day || 'Monday';
      document.getElementById('open_time').value = toHHMM(data.openTime);
      document.getElementById('close_time').value = toHHMM(data.closeTime);
      const submit = document.getElementById('schedule-submit');
      submit.textContent = 'Update Schedule';
      submit.name = 'update_schedule';

      const del = document.getElementById('schedule-delete-trigger');
      del.style.display = 'inline-block';
      del.onclick = () => {
        // Close schedule modal before opening confirmation
        closeModal(document.getElementById('schedule-modal'));
        document.getElementById('confirm-title').textContent = 'Delete this schedule?';
        document.getElementById('confirm-desc').textContent = 'This schedule entry will be removed.';
        document.getElementById('confirm-lab-id').value = '';
        document.getElementById('confirm-schedule-id').value = data.scheduleId || '';
        const confirmSubmit = document.getElementById('confirm-submit');
        confirmSubmit.name = 'delete_schedule';
        openModal(document.getElementById('confirm-modal'));
      };
    }
  }

  // Client-side time ordering guard
  document.getElementById('schedule-form').addEventListener('submit', function(e) {
    const open = document.getElementById('open_time').value;
    const close = document.getElementById('close_time').value;
    if (open && close) {
      const o = new Date(`2000-01-01T${open}`);
      const c = new Date(`2000-01-01T${close}`);
      if (c <= o) {
        e.preventDefault();
        alert('Close time must be after open time');
      }
    }
  });
})();
</script>

<?php include '../includes/footer.php'; ?>