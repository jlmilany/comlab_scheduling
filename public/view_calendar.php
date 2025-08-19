<?php
require_once '../config/db.php';
require_once 'includes/header.php';

$dayMap = [
    'Sunday' => 0,
    'Monday' => 1,
    'Tuesday' => 2,
    'Wednesday' => 3,
    'Thursday' => 4,
    'Friday' => 5,
    'Saturday' => 6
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
                            <h4 class="mb-3"><i class="bi bi-info-circle-fill text-info"></i> Legend:</h4>
                            <ul class="list-unstyled d-flex flex-column gap-3">
                                <li class="d-flex align-items-center">
                                    <span class="color-box me-2" style="background-color:#3498db;"><i class="bi bi-book"></i></span> Regular Class
                                </li>
                                <li class="d-flex align-items-center">
                                    <span class="color-box me-2" style="background-color:#2ecc71;"><i class="bi bi-check-circle"></i></span> Approved Reservation
                                </li>
                                <li class="d-flex align-items-center">
                                    <span class="color-box me-2" style="background-color:#f39c12;"><i class="bi bi-hourglass-split"></i></span> Pending Reservation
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

<!-- Modal -->
<div class="modal fade" id="eventModal" tabindex="-1" aria-labelledby="eventModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content rounded-4 shadow">
      <div class="modal-header bg-primary text-white rounded-top-4">
        <h5 class="modal-title" id="eventModalLabel"><i class="bi bi-info-circle"></i> Details</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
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
document.addEventListener('DOMContentLoaded', function() {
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
            hour12: true,
            meridiem: 'short'
        },
        dayHeaderFormat: { weekday: 'short', month: 'numeric', day: 'numeric' },
        height: "auto",
        contentHeight: "auto",
        aspectRatio: 2.2,
        nowIndicator: true,
        events: [
            // Class schedules as recurring weekly events with validity range
            <?php foreach ($classSchedules as $schedule): 
                $startRecur = !empty($schedule['valid_from']) ? date('Y-m-d', strtotime($schedule['valid_from'])) : null;
                $endRecurExclusive = !empty($schedule['valid_until']) 
                    ? date('Y-m-d', strtotime($schedule['valid_until'] . ' +1 day'))
                    : null;
                $dayIndex = isset($dayMap[$schedule['day_of_week']]) ? $dayMap[$schedule['day_of_week']] : 1;
            ?>
            {
                title: <?= json_encode($schedule['lab_name'] . ' - ' . $schedule['section']) ?>,
                daysOfWeek: [<?= (int)$dayIndex ?>],
                startTime: '<?= $schedule['start_time'] ?>',
                endTime: '<?= $schedule['end_time'] ?>',
                <?php if ($startRecur): ?>startRecur: '<?= $startRecur ?>',<?php endif; ?>
                <?php if ($endRecurExclusive): ?>endRecur: '<?= $endRecurExclusive ?>',<?php endif; ?>
                color: '#3498db',
                extendedProps: {
                    type: 'class',
                    lab: <?= json_encode($schedule['lab_name']) ?>,
                    teacher: <?= json_encode($schedule['teacher_name']) ?>,
                    section: <?= json_encode($schedule['section']) ?>,
                    day: <?= json_encode($schedule['day_of_week']) ?>,
                    dbStartTime: '<?= $schedule['start_time'] ?>',
                    dbEndTime: '<?= $schedule['end_time'] ?>',
                    validFrom: <?= json_encode($schedule['valid_from'] ?? null) ?>,
                    validUntil: <?= json_encode($schedule['valid_until'] ?? null) ?>
                }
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
                }
            },
            <?php endforeach; ?>
        ],
        dateClick: function(info) {
            window.location.href = `make_reservation.php?date=${encodeURIComponent(info.dateStr)}`;
        },
        eventClick: function(info) {
            const ev = info.event;
            
            // Format time from database (24-hour format)
            const formatTime = (timeStr) => {
                if (!timeStr) return '';
                const [hours, minutes] = timeStr.split(':');
                const hourNum = parseInt(hours);
                const period = hourNum >= 12 ? 'PM' : 'AM';
                const displayHour = hourNum % 12 === 0 ? 12 : hourNum % 12;
                return `${displayHour}:${minutes} ${period}`;
            };

            // Format date from database (YYYY-MM-DD)
            const formatDate = (dateStr) => {
                if (!dateStr) return '—';
                const options = { 
                    weekday: 'long', 
                    year: 'numeric', 
                    month: 'long', 
                    day: 'numeric' 
                };
                return new Date(dateStr).toLocaleDateString('en-US', options);
            };

            let content = '';
            if (ev.extendedProps.type === 'class') {
                content = `
                    <div class="mb-3 text-center">
                        <i class="bi bi-book text-primary" style="font-size:2rem;"></i>
                    </div>
                    <h5 class="fw-bold text-primary">Class Schedule</h5>
                    <p><strong>Lab:</strong> ${ev.extendedProps.lab}</p>
                    <p><strong>Section:</strong> ${ev.extendedProps.section}</p>
                    <p><strong>Teacher:</strong> ${ev.extendedProps.teacher}</p>
                    <p><strong>Time:</strong> ${formatTime(ev.extendedProps.dbStartTime)} - ${formatTime(ev.extendedProps.dbEndTime)}</p>
                    <p><strong>Day:</strong> ${ev.extendedProps.day}</p>
                    <p><strong>Valid:</strong> ${formatDate(ev.extendedProps.validFrom)} to ${formatDate(ev.extendedProps.validUntil)}</p>
                `;
            } else {
                content = `
                    <div class="mb-3 text-center">
                        <i class="bi bi-calendar-check text-success" style="font-size:2rem;"></i>
                    </div>
                    <h5 class="fw-bold text-success">Lab Reservation</h5>
                    <p><strong>Lab:</strong> ${ev.extendedProps.lab}</p>
                    <p><strong>Reserved By:</strong> ${ev.extendedProps.reservedBy}</p>
                    <p><strong>Purpose:</strong> ${ev.extendedProps.purpose}</p>
                    <p><strong>Status:</strong> <span class="badge ${ev.extendedProps.status === 'Pending' ? 'bg-warning text-dark' : 'bg-success'}">${ev.extendedProps.status}</span></p>
                    <p><strong>Date:</strong> ${formatDate(ev.extendedProps.dbDate)}</p>
                    <p><strong>Time:</strong> ${formatTime(ev.extendedProps.dbStartTime)} - ${formatTime(ev.extendedProps.dbEndTime)}</p>
                `;
            }

            document.getElementById('eventModalContent').innerHTML = content;
            new bootstrap.Modal(document.getElementById('eventModal')).show();
        },
        eventDidMount: function(info) {
            info.el.classList.add('fc-event-hoverable');
        }
    });

    calendar.render();

    // Enhance slot hover (visual feedback + quick availability)
    document.addEventListener('mouseover', function(e) {
        const slot = e.target.closest('.fc-timegrid-slot');
        if (slot) {
            slot.style.background = '#eaf6ff';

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
            if (slotTime && slotDate) {
                slotStart = new Date(slotDate);
                const [h, m, s] = slotTime.split(':');
                slotStart.setHours(h, m, s || 0, 0);
                slotEnd = new Date(slotStart);
                slotEnd.setMinutes(slotEnd.getMinutes() + 30);
            }

            let status = 'Available';
            if (slotStart && slotEnd) {
                const events = calendar.getEvents();
                for (const ev of events) {
                    const evStart = ev.start, evEnd = ev.end;
                    if (evStart && evEnd &&
                        slotStart < evEnd && slotEnd > evStart &&
                        ev.getProp('display') !== 'none') {
                        if (ev.extendedProps?.type === 'class') {
                            status = 'Occupied';
                            break;
                        } else if (ev.extendedProps?.type === 'reservation') {
                            status = ev.extendedProps.status === 'Pending' ? 'Pending' : 'Occupied';
                            break;
                        }
                    }
                }
            }

            const tooltipText = (slotStart && slotEnd)
                ? `${slotStart.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: true })} - ${slotEnd.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: true })} (${status})`
                : status;

            slot.setAttribute('data-bs-toggle', 'tooltip');
            slot.setAttribute('data-bs-placement', 'top');
            slot.setAttribute('title', tooltipText);

            window.slotTooltip = new bootstrap.Tooltip(slot);
            window.slotTooltip.show();
        }
    });

    document.addEventListener('mouseout', function(e) {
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
body, .main-bg {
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
    box-shadow: 0 1px 4px rgba(0,0,0,0.07);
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
    box-shadow: 0 4px 32px rgba(44,62,80,0.10);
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
    box-shadow: 0 4px 16px rgba(52,152,219,0.15);
    transform: scale(1.03);
    filter: brightness(1.05);
}
/* Enhance time grid slot hover */
.fc-timegrid-slot:hover {
    background: #eaf6ff !important;
    cursor: pointer;
}
.fc-timegrid-slot {
    border-bottom: 1px solid #e0e6ed !important;
}
/* Responsive horizontal scroll for calendar */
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
.row.g-3.align-items-start.flex-wrap > [class^="col-"] {
    max-width: 100%;
    flex: 0 0 100%;
}
@media (min-width: 992px) {
    .row.g-3.align-items-start.flex-wrap > .col-lg-9 {
        max-width: 75%;
        flex: 0 0 75%;
    }
    .row.g-3.align-items-start.flex-wrap > .col-lg-3 {
        max-width: 25%;
        flex: 0 0 25%;
    }
}
@media (max-width: 991.98px) {
    .legend-card {
        margin-top: 1rem !important;
    }
    .row.g-3.align-items-start.flex-wrap > [class^="col-"] {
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
    .row.g-3.align-items-start.flex-wrap > [class^="col-"] {
        max-width: 100%;
        flex: 0 0 100%;
    }
}
</style>

<?php include '../includes/footer.php'; ?>