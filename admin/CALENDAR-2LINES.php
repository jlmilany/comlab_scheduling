<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/header.php';

$dayMap = [
    'Monday' => 1,
    'Tuesday' => 2,
    'Wednesday' => 3,
    'Thursday' => 4,
    'Friday' => 5,
    'Saturday' => 6,
    'Sunday' => 0 // Sunday is 0 in FullCalendar's daysOfWeek
];

$classSchedules = $pdo->query("
    SELECT cs.*, t.teacher_name, l.lab_name
    FROM class_schedules cs
    JOIN teachers t ON cs.teacher_id = t.teacher_id
    JOIN labs l ON cs.lab_id = l.lab_id
    ORDER BY cs.day_of_week, cs.start_time
")->fetchAll();

$reservations = $pdo->query("
    SELECT lr.*, l.lab_name
    FROM lab_reservations lr
    JOIN labs l ON lr.lab_id = l.lab_id
    WHERE lr.status IN ('Approved', 'Pending')
    ORDER BY lr.reservation_date, lr.start_time
")->fetchAll();

// Fetch lab schedules (open/close times for each lab and day)
$labSchedules = $pdo->query("
    SELECT ls.*, l.lab_name
    FROM lab_schedules ls
    JOIN labs l ON ls.lab_id = l.lab_id
")->fetchAll();

// Organize lab schedules by lab_id and day_of_week for easier lookup
$organizedLabSchedules = [];
foreach ($labSchedules as $schedule) {
    $organizedLabSchedules[$schedule['lab_id']][$schedule['day_of_week']] = [
        'open_time' => $schedule['open_time'],
        'close_time' => $schedule['close_time']
    ];
}

// Fetch all labs to iterate through them
$allLabs = $pdo->query("SELECT lab_id, lab_name FROM labs")->fetchAll();

?>

<div class="main-bg">
    <div class="container-xxl mt-4">
        <div class="row justify-content-center">
            <div class="col-12">
                <div class="row g-3 align-items-start flex-wrap">
                    <div class="col-lg-9 col-md-8 col-12" style="width:100%;max-width:100%;">
                        <div class="card shadow-lg border-0 mb-4 calendar-card h-100" style="width:100%;">
                            <div class="card-body p-4">
                                <h1 class="mb-4 text-center fw-bold text-primary">
                                    <i class="bi bi-calendar3-event"></i> Lab Availability Calendar
                                </h1>

                                <div class="calendar-scroll-x">
                                    <div id="calendar"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-4 col-12" style="width:100%;max-width:100%;">
                        <div class="card shadow-sm border-0 legend-card mb-4 mt-lg-0 mt-2" style="width:100%;">
                            <div class="card-body">
                                <h4 class="mb-3"><i class="bi bi-info-circle-fill text-info"></i> Filters & Legend</h4>

                                <!-- Filters Section -->
                                <div class="mb-4">
                                    <h5 class="fw-bold mb-3">Filter Events:</h5>
                                    <div class="d-flex flex-column gap-2">
                                        <div class="form-check">
                                            <input class="form-check-input filter-checkbox" type="checkbox"
                                                id="filter-class" checked data-type="class">
                                            <label class="form-check-label d-flex align-items-center"
                                                for="filter-class">
                                                <span class="color-box me-2" style="background-color:#3498db;"><i
                                                        class="bi bi-book"></i></span>
                                                Regular Classes
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input filter-checkbox" type="checkbox"
                                                id="filter-approved" checked data-type="approved">
                                            <label class="form-check-label d-flex align-items-center"
                                                for="filter-approved">
                                                <span class="color-box me-2" style="background-color:#2ecc71;"><i
                                                        class="bi bi-check-circle"></i></span>
                                                Approved Reservations
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input filter-checkbox" type="checkbox"
                                                id="filter-pending" checked data-type="pending">
                                            <label class="form-check-label d-flex align-items-center"
                                                for="filter-pending">
                                                <span class="color-box me-2" style="background-color:#f39c12;"><i
                                                        class="bi bi-hourglass-split"></i></span>
                                                Pending Reservations
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input filter-checkbox" type="checkbox"
                                                id="filter-closed" checked data-type="closed">
                                            <label class="form-check-label d-flex align-items-center"
                                                for="filter-closed">
                                                <span class="color-box me-2" style="background-color:#e74c3c;"><i
                                                        class="bi bi-x-circle"></i></span>
                                                Lab Closed
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Legend Section -->
                                <div>
                                    <h5 class="fw-bold mb-3">Color Legend:</h5>
                                    <ul class="list-unstyled d-flex flex-column gap-2">
                                        <li class="d-flex align-items-center">
                                            <span class="color-box me-2" style="background-color:#3498db;"><i
                                                    class="bi bi-book"></i></span>
                                            Regular Classes
                                        </li>
                                        <li class="d-flex align-items-center">
                                            <span class="color-box me-2" style="background-color:#2ecc71;"><i
                                                    class="bi bi-check-circle"></i></span>
                                            Approved Reservations
                                        </li>
                                        <li class="d-flex align-items-center">
                                            <span class="color-box me-2" style="background-color:#f39c12;"><i
                                                    class="bi bi-hourglass-split"></i></span>
                                            Pending Reservations
                                        </li>
                                        <li class="d-flex align-items-center">
                                            <span class="color-box me-2" style="background-color:#e74c3c;"><i
                                                    class="bi bi-x-circle"></i></span>
                                            Lab Closed
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="eventModal" tabindex="-1" aria-labelledby="eventModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content rounded-4 shadow">
            <div class="modal-header bg-primary text-white rounded-top-4">
                <h5 class="modal-title" id="eventModalLabel"><i class="bi bi-info-circle"></i> Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <div class="modal-body" id="eventModalContent"></div>
        </div>
    </div>
</div>

<!-- FullCalendar & Bootstrap & Bootstrap Icons -->
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const calendarEl = document.getElementById('calendar');
        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'timeGridWeek',
            timeZone: 'Asia/Manila',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            slotMinTime: '07:00:00',
            slotMaxTime: '20:00:00',
            slotDuration: '00:30:00',
            slotLabelFormat: {
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            },
            dayHeaderFormat: { weekday: 'short', month: 'numeric', day: 'numeric' },
            height: "auto",
            contentHeight: "auto",
            aspectRatio: 2.2,
            nowIndicator: true, // Enable time indicator
            events: [
                // Class schedules as recurring weekly events
                <?php foreach ($classSchedules as $schedule): ?>
                {
                        title: <?= json_encode($schedule['lab_name'] . ' - ' . $schedule['section']) ?>,
                        daysOfWeek: [<?= $dayMap[$schedule['day_of_week']] ?? 1 ?>],
                        startTime: '<?= $schedule['start_time'] ?>',
                        endTime: '<?= $schedule['end_time'] ?>',
                        startRecur: '2024-01-01', // A date in the past to ensure it recurs
                        color: '#3498db',
                        extendedProps: {
                            type: 'class',
                            lab: <?= json_encode($schedule['lab_name']) ?>,
                            teacher: <?= json_encode($schedule['teacher_name']) ?>,
                            section: <?= json_encode($schedule['section']) ?>,
                            day: <?= json_encode($schedule['day_of_week']) ?>,
                            dbStartTime: '<?= $schedule['start_time'] ?>',
                            dbEndTime: '<?= $schedule['end_time'] ?>'
                        },
                        className: 'event-class'
                    },
                <?php endforeach; ?>

            // One-time reservations
            <?php foreach ($reservations as $res): ?>
                {
                        title: <?= json_encode($res['lab_name'] . ' - ' . $res['reserved_by']) ?>,
                        start: '<?= $res['reservation_date'] ?>T<?= $res['start_time'] ?>',
                        end: '<?= $res['reservation_date'] ?>T<?= $res['end_time'] ?>',
                        color: '<?= $res['status'] === 'Pending' ? '#f39c12' : '#2ecc71' ?>',
                        extendedProps: {
                            type: 'reservation',
                            lab: <?= json_encode($res['lab_name']) ?>,
                            reservedBy: <?= json_encode($res['reserved_by']) ?>,
                            purpose: <?= json_encode($res['purpose']) ?>,
                            status: <?= json_encode($res['status']) ?>,
                            dbStartTime: '<?= $res['start_time'] ?>',
                            dbEndTime: '<?= $res['end_time'] ?>',
                            dbDate: '<?= $res['reservation_date'] ?>'
                        },
                        className: 'event-<?= strtolower($res['status']) ?>'
                    },
                <?php endforeach; ?>

            // Lab Closed/Unavailable periods based on lab_schedules
            <?php
            foreach ($allLabs as $lab) {
                foreach ($dayMap as $dayName => $dayNum) {
                    $labId = $lab['lab_id'];
                    $labName = $lab['lab_name'];
                    $schedule = $organizedLabSchedules[$labId][$dayName] ?? null;

                    if ($schedule) {
                        // Period before open_time
                        echo "{
                            title: " . json_encode($labName . ' - Closed (Before Open)') . ",
                            daysOfWeek: [" . $dayNum . "],
                            startTime: '00:00:00',
                            endTime: " . json_encode($schedule['open_time']) . ",
                            startRecur: '2024-01-01',
                            color: '#e74c3c',
                            extendedProps: {
                                type: 'closed',
                                lab: " . json_encode($labName) . ",
                                reason: 'Before opening hours',
                                day: " . json_encode($dayName) . ",
                                dbStartTime: '00:00:00',
                                dbEndTime: " . json_encode($schedule['open_time']) . "
                            },
                            className: 'event-closed'
                        },\n";
                        // Period after close_time
                        echo "{
                            title: " . json_encode($labName . ' - Closed (After Close)') . ",
                            daysOfWeek: [" . $dayNum . "],
                            startTime: " . json_encode($schedule['close_time']) . ",
                            endTime: '23:59:59',
                            startRecur: '2024-01-01',
                            color: '#e74c3c',
                            extendedProps: {
                                type: 'closed',
                                lab: " . json_encode($labName) . ",
                                reason: 'After closing hours',
                                day: " . json_encode($dayName) . ",
                                dbStartTime: " . json_encode($schedule['close_time']) . ",
                                dbEndTime: '23:59:59'
                            },
                            className: 'event-closed'
                        },\n";
                    } else {
                        // Lab has no schedule for this day, so it's closed all day
                        echo "{
                            title: " . json_encode($labName . ' - Closed All Day') . ",
                            daysOfWeek: [" . $dayNum . "],
                            startTime: '00:00:00',
                            endTime: '23:59:59',
                            startRecur: '2024-01-01',
                            color: '#e74c3c',
                            extendedProps: {
                                type: 'closed',
                                lab: " . json_encode($labName) . ",
                                reason: 'No schedule for this day',
                                day: " . json_encode($dayName) . ",
                                dbStartTime: '00:00:00',
                                dbEndTime: '23:59:59'
                            },
                            className: 'event-closed'
                        },\n";
                    }
                }
            }
            ?>
            ],
            eventClick: function (info) {
                const event = info.event;
                let content = '';

                // Format time directly from database (24-hour format)
                const formatTime = (timeStr) => {
                    if (!timeStr) return '';
                    const [hours, minutes] = timeStr.split(':');
                    const hourNum = parseInt(hours);
                    const period = hourNum >= 12 ? 'PM' : 'AM';
                    const displayHour = hourNum % 12 === 0 ? 12 : hourNum % 12;
                    return `${displayHour}:${minutes.padStart(2, '0')} ${period}`;
                };

                if (event.extendedProps.type === 'class') {
                    content = `
                    <div class="mb-3 text-center">
                        <i class="bi bi-book text-primary" style="font-size:2rem;"></i>
                    </div>
                    <h5 class="fw-bold text-primary">Class Schedule</h5>
                    <p><strong>Lab:</strong> ${event.extendedProps.lab}</p>
                    <p><strong>Section:</strong> ${event.extendedProps.section}</p>
                    <p><strong>Teacher:</strong> ${event.extendedProps.teacher}</p>
                    <p><strong>Time:</strong> ${formatTime(event.extendedProps.dbStartTime)} - ${formatTime(event.extendedProps.dbEndTime)}</p>
                    <p><strong>Day:</strong> ${event.extendedProps.day}</p>
                `;
                } else if (event.extendedProps.type === 'reservation') {
                    // Format date from database value (YYYY-MM-DD)
                    const formatDate = (dateStr) => {
                        if (!dateStr) return '';
                        const options = {
                            weekday: 'long',
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric'
                        };
                        return new Date(dateStr).toLocaleDateString('en-US', options);
                    };

                    content = `
                    <div class="mb-3 text-center">
                        <i class="bi bi-calendar-check text-success" style="font-size:2rem;"></i>
                    </div>
                    <h5 class="fw-bold text-success">Lab Reservation</h5>
                    <p><strong>Lab:</strong> ${event.extendedProps.lab}</p>
                    <p><strong>Reserved By:</strong> ${event.extendedProps.reservedBy}</p>
                    <p><strong>Purpose:</strong> ${event.extendedProps.purpose}</p>
                    <p><strong>Status:</strong> <span class="badge ${event.extendedProps.status === 'Pending' ? 'bg-warning text-dark' : 'bg-success'}">${event.extendedProps.status}</span></p>
                    <p><strong>Date:</strong> ${formatDate(event.extendedProps.dbDate)}</p>
                    <p><strong>Time:</strong> ${formatTime(event.extendedProps.dbStartTime)} - ${formatTime(event.extendedProps.dbEndTime)}</p>
                `;
                } else if (event.extendedProps.type === 'closed') {
                     content = `
                    <div class="mb-3 text-center">
                        <i class="bi bi-x-circle text-danger" style="font-size:2rem;"></i>
                    </div>
                    <h5 class="fw-bold text-danger">Lab Closed</h5>
                    <p><strong>Lab:</strong> ${event.extendedProps.lab}</p>
                    <p><strong>Day:</strong> ${event.extendedProps.day}</p>
                    <p><strong>Reason:</strong> ${event.extendedProps.reason}</p>
                    <p><strong>Time:</strong> ${formatTime(event.extendedProps.dbStartTime)} - ${formatTime(event.extendedProps.dbEndTime)}</p>
                `;
                }


                document.getElementById('eventModalContent').innerHTML = content;
                new bootstrap.Modal(document.getElementById('eventModal')).show();
            },
            eventDidMount: function (info) {
                info.el.classList.add('fc-event-hoverable');

                // Add tooltip for closed events
                if (info.event.extendedProps.type === 'closed') {
                    const labName = info.event.extendedProps.lab;
                    const reason = info.event.extendedProps.reason;
                    const startTime = info.event.extendedProps.dbStartTime;
                    const endTime = info.event.extendedProps.dbEndTime;

                    const formatTime = (timeStr) => {
                        if (!timeStr) return '';
                        const [hours, minutes] = timeStr.split(':');
                        const hourNum = parseInt(hours);
                        const period = hourNum >= 12 ? 'PM' : 'AM';
                        const displayHour = hourNum % 12 === 0 ? 12 : hourNum % 12;
                        return `${displayHour}:${minutes.padStart(2, '0')} ${period}`;
                    };

                    const tooltipText = `${labName} - ${reason} (${formatTime(startTime)} - ${formatTime(endTime)})`;
                    info.el.setAttribute('data-bs-toggle', 'tooltip');
                    info.el.setAttribute('data-bs-placement', 'top');
                    info.el.setAttribute('title', tooltipText);
                    new bootstrap.Tooltip(info.el);
                }
            }
        });

        calendar.render();

        // Filter events based on checkbox selection
        document.querySelectorAll('.filter-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', function () {
                const eventType = this.dataset.type;
                const isChecked = this.checked;

                const events = calendar.getEvents();
                events.forEach(event => {
                    if (eventType === 'class' && event.extendedProps.type === 'class') {
                        event.setProp('display', isChecked ? 'auto' : 'none');
                    } else if (eventType === 'approved' && event.extendedProps?.status === 'Approved') {
                        event.setProp('display', isChecked ? 'auto' : 'none');
                    } else if (eventType === 'pending' && event.extendedProps?.status === 'Pending') {
                        event.setProp('display', isChecked ? 'auto' : 'none');
                    } else if (eventType === 'closed' && event.extendedProps?.type === 'closed') {
                        event.setProp('display', isChecked ? 'auto' : 'none'); // Changed to 'auto'
                    }
                });
            });
        });

        // Enhance slot hover (visual feedback) - Keep existing logic for slot availability
        document.addEventListener('mouseover', function (e) {
            const slot = e.target.closest('.fc-timegrid-slot');
            if (slot) {
                slot.style.background = '#eaf6ff';

                // Tooltip logic
                if (window.slotTooltip) {
                    window.slotTooltip.dispose();
                    window.slotTooltip = null;
                }

                let slotTime = slot.getAttribute('data-time');
                if (!slotTime && slot.parentElement) {
                    slotTime = slot.parentElement.getAttribute('data-time');
                }

                let colIndex = -1;
                let parentRow = slot.parentElement;
                if (parentRow && parentRow.classList.contains('fc-timegrid-slots')) {
                    parentRow = slot;
                }
                if (parentRow && parentRow.children) {
                    for (let i = 0; i < parentRow.children.length; i++) {
                        if (parentRow.children[i] === slot) {
                            colIndex = i;
                            break;
                        }
                    }
                }
                if (slot.cellIndex !== undefined) colIndex = slot.cellIndex;

                let slotDate = null;
                if (colIndex >= 0 && calendar.view && calendar.view.currentStart) {
                    const startDate = new Date(calendar.view.currentStart);
                    startDate.setDate(startDate.getDate() + colIndex);
                    slotDate = startDate;
                }

                let slotStart = null, slotEnd = null;
                if (slotTime) {
                    if (slotDate) {
                        slotStart = new Date(slotDate);
                        const [h, m, s] = slotTime.split(':');
                        slotStart.setHours(parseInt(h), parseInt(m), parseInt(s || 0), 0);
                        slotEnd = new Date(slotStart);
                        slotEnd.setMinutes(slotEnd.getMinutes() + 30);
                    }
                }

                let status = 'Available';
                if (slotStart && slotEnd) {
                    const events = calendar.getEvents();
                    for (const ev of events) {
                        let evStart = ev.start, evEnd = ev.end;
                        // For recurring events, calculate their actual start/end for the specific day
                        if (ev.rrule && ev.rrule.options) {
                            const rruleOptions = ev.rrule.options;
                            const dayOfWeek = slotStart.getDay(); // 0 for Sunday, 1 for Monday, etc.
                            if (rruleOptions.byweekday && rruleOptions.byweekday.includes(dayOfWeek)) {
                                const tempStart = new Date(slotStart);
                                const [startH, startM, startS] = ev.startTime.split(':').map(Number);
                                tempStart.setHours(startH, startM, startS || 0, 0);

                                const tempEnd = new Date(slotStart);
                                const [endH, endM, endS] = ev.endTime.split(':').map(Number);
                                tempEnd.setHours(endH, endM, endS || 0, 0);

                                evStart = tempStart;
                                evEnd = tempEnd;
                            } else {
                                continue; // Skip if recurring event doesn't happen on this day
                            }
                        }

                        if (evStart && evEnd &&
                            slotStart < evEnd && slotEnd > evStart &&
                            ev.getProp('display') !== 'none') {
                            if (ev.extendedProps && ev.extendedProps.type === 'class') {
                                status = 'Occupied (Class)';
                                break;
                            } else if (ev.extendedProps && ev.extendedProps.type === 'reservation') {
                                status = ev.extendedProps.status === 'Pending' ? 'Pending Reservation' : 'Occupied (Reservation)';
                                break;
                            } else if (ev.extendedProps && ev.extendedProps.type === 'closed') {
                                status = 'Lab Closed';
                                break;
                            }
                        }
                    }
                }

                let tooltipText = '';
                if (slotStart && slotEnd) {
                    tooltipText = `${slotStart.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Manila' })} - ${slotEnd.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Manila' })} (${status})`;
                } else {
                    tooltipText = status;
                }

                slot.setAttribute('data-bs-toggle', 'tooltip');
                slot.setAttribute('data-bs-placement', 'top');
                slot.setAttribute('title', tooltipText);

                window.slotTooltip = new bootstrap.Tooltip(slot);
                window.slotTooltip.show();
            }
        });
        document.addEventListener('mouseout', function (e) {
            const slot = e.target.closest('.fc-timegrid-slot');
            if (slot) {
                slot.style.background = '';
                if (window.slotTooltip) {
                    window.slotTooltip.dispose();
                    window.slotTooltip = null;
                }
            }
        });
    });
</script>

<style>
    body,
    .main-bg {
        background: linear-gradient(135deg, #f8fafc 0%, #e3e9f7 100%) !important;
        min-height: 100vh;
    }

    .calendar-card {
        border: 2px solid #e3e9f7;
        border-radius: 22px;
        background: #fff;
    }

    .color-box {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        margin-right: 8px;
        border-radius: 6px;
        font-size: 1.2rem;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.07);
    }

    .legend-card {
        background: #f8f9fa;
    }

    .fc-col-header-cell-cushion {
        color: #fff !important;
        font-weight: bold;
        font-size: 1.1rem;
        letter-spacing: 0.5px;
        background: transparent;
        padding: 6px 0;
    }

    #calendar {
        background: #f6f8fa;
        border-radius: 18px;
        box-shadow: 0 4px 32px rgba(44, 62, 80, 0.10);
        padding: 32px 24px 24px 24px;
        font-size: 1.18rem;
        min-width: 100%;
    }

    .fc .fc-toolbar-title {
        font-size: 2.2rem;
        font-weight: 700;
        color: #2d3436;
    }

    .fc-event-hoverable {
        transition: box-shadow 0.2s, transform 0.2s;
        cursor: pointer;
    }

    .fc-event-hoverable:hover {
        z-index: 2;
        box-shadow: 0 4px 16px rgba(52, 152, 219, 0.15);
        transform: scale(1.03);
        filter: brightness(1.05);
    }

    .fc-timegrid-slot:hover {
        background: #eaf6ff !important;
        cursor: pointer;
    }

    .fc-timegrid-slot {
        border-bottom: 1px solid #e0e6ed !important;
    }

    .calendar-scroll-x {
        overflow-x: auto;
        min-width: 0;
    }

    #calendar {
        min-width: 900px;
    }

    .modal-content {
        border-radius: 1rem;
    }

    .modal-header {
        border-top-left-radius: 1rem;
        border-top-right-radius: 1rem;
    }

    .modal-body {
        font-size: 1.08rem;
    }

    .row.g-3.align-items-start.flex-wrap>[class^="col-"] {
        max-width: 100%;
        flex: 0 0 100%;
    }

    /* FullCalendar specific styles for closed events */
    .fc-event.event-closed {
        background-color: #e74c3c !important; /* Red for closed */
        border: 1px solid #c0392b !important; /* Darker red border */
        opacity: 0.7; /* Slightly transparent to allow overlap visibility */
        color: #fff !important; /* White text for readability */
        font-size: 0.9em; /* Smaller font size */
        padding: 2px 4px; /* Smaller padding */
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        line-height: 1.2;
        overflow: hidden; /* Hide overflow text */
        white-space: normal; /* Allow text to wrap */
    }

    /* Style for the now indicator */
    .fc-timegrid-now-indicator-arrow {
        border-color: #007bff transparent transparent transparent !important;
    }

    .fc-timegrid-now-indicator-line {
        border-color: #007bff !important;
    }


    @media (min-width: 992px) {
        .row.g-3.align-items-start.flex-wrap>.col-lg-9 {
            max-width: 75%;
            flex: 0 0 75%;
        }

        .row.g-3.align-items-start.flex-wrap>.col-lg-3 {
            max-width: 25%;
            flex: 0 0 25%;
        }
    }

    @media (max-width: 991.98px) {
        .legend-card {
            margin-top: 1rem !important;
        }

        .row.g-3.align-items-start.flex-wrap>[class^="col-"] {
            max-width: 100%;
            flex: 0 0 100%;
        }
    }

    @media (max-width: 768px) {
        #calendar {
            font-size: 0.85rem;
            padding: 4px;
            min-width: 600px;
        }

        .legend-card {
            margin-bottom: 1.5rem !important;
        }

        .legend-card ul {
            flex-direction: row !important;
            gap: 1rem !important;
        }

        .card-body {
            padding: 1rem !important;
        }

        .fc-toolbar-title {
            font-size: 1.1rem !important;
        }

        .row.g-3.align-items-start.flex-wrap>[class^="col-"] {
            max-width: 100%;
            flex: 0 0 100%;
        }
    }
</style>

<?php include '../includes/footer.php'; ?>
