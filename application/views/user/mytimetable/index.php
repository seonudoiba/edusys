<?php
/* My Timetable (user/Mytimetable): the week's lectures, the exams with seats, attendance per course. */
$e = function ($v) { return html_escape((string) $v); };
$by_day = array();
foreach ($w['slots'] ?? array() as $s) {
    $by_day[(int) $s['day']][] = $s;
}
$today = (int) date('N');
?>
<style>
.mt-wrap{max-width:1100px}
.mt-wrap h1{margin:0 0 4px;font-size:22px;font-weight:700}
.mt-week{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px;margin:14px 0 18px}
.mt-day{background:#fff;border:1px solid #e5e9f0;border-radius:12px;padding:10px;min-height:90px}
.mt-day.today{border-color:#2563eb;box-shadow:0 0 0 2px rgba(37,99,235,.15)}
.mt-day h4{margin:0 0 8px;font-size:12.5px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:#475569}
.mt-slot{border-left:4px solid #2563eb;background:#f8fafc;border-radius:8px;padding:6px 8px;margin-bottom:6px;font-size:12.5px;line-height:1.35}
.mt-slot b{display:block}
.mt-card{background:#fff;border:1px solid #e5e9f0;border-radius:12px;overflow:hidden;margin-bottom:16px}
.mt-card h3{margin:0;padding:11px 16px;font-size:14px;font-weight:700;background:#f8fafc;border-bottom:1px solid #eef1f5}
.mt-card table{width:100%;margin:0}
.mt-card td,.mt-card th{padding:8px 16px!important}
.mt-pill{display:inline-block;border-radius:99px;padding:1px 9px;font-size:11.5px;font-weight:700;background:#f1f5f9;color:#475569}
.mt-pill.on{background:#dcfce7;color:#166534}.mt-pill.off{background:#fee2e2;color:#991b1b}
</style>
<div class="content-wrapper">
    <section class="content">
        <div class="mt-wrap">
            <h1><?php echo $is_parent ? 'Timetable' : 'My Timetable'; ?></h1>
            <?php if (!$sem) { ?>
                <div class="alert alert-info">There is no current semester yet.</div>
            <?php } elseif (!$w['courses']) { ?>
                <div class="text-muted"><?php echo $e($sem['session'] . ' · ' . $sem['name']); ?></div>
                <div class="alert alert-info" style="margin-top:12px">Your timetable comes from your course registration. <a href="<?php echo site_url('user/courseregistration'); ?>">Register your courses</a> for this semester first.</div>
            <?php } else { ?>
                <div class="text-muted"><?php echo $e($sem['session'] . ' · ' . $sem['name'] . ' · ' . count($w['courses']) . ' courses'); ?></div>
                <?php if (!$w['slots']) { ?><div class="alert alert-info" style="margin-top:12px">The lecture timetable for your courses is not out yet.</div><?php } else { ?>
                <div class="mt-week">
                    <?php foreach (Tx_timetable::DAYS as $d => $dname) { if ($d > 5 && empty($by_day[$d])) { continue; } ?>
                        <div class="mt-day<?php echo $d === $today ? ' today' : ''; ?>"><h4><?php echo $e($dname); ?><?php echo $d === $today ? ' · today' : ''; ?></h4>
                            <?php foreach ($by_day[$d] ?? array() as $s) { ?>
                                <div class="mt-slot"><?php echo $e(Tx_timetable::hm($s['start_time']) . '–' . Tx_timetable::hm($s['end_time'])); ?><b><?php echo $e($s['code']); ?><?php echo $s['kind'] !== 'lecture' ? ' · ' . $e(Tx_timetable::KINDS[$s['kind']]) : ''; ?></b>
                                    <?php echo $e($s['venue'] ?: ''); ?><?php if (trim($s['staff_name'] . $s['staff_surname']) !== '') { ?><br><span class="text-muted"><?php echo $e(trim($s['staff_name'] . ' ' . $s['staff_surname'])); ?></span><?php } ?></div>
                            <?php } ?>
                            <?php if (empty($by_day[$d])) { ?><span class="text-muted">Free</span><?php } ?>
                        </div>
                    <?php } ?>
                </div>
                <?php } ?>

                <div class="mt-card"><h3>Exams</h3>
                    <?php if (!$w['exams']) { ?><p style="padding:12px 16px;margin:0" class="text-muted">The exam timetable is not out yet.</p><?php } else { ?>
                    <table class="table"><thead><tr><th>Date</th><th>Time</th><th>Course</th><th>Venue and seat</th></tr></thead><tbody>
                        <?php foreach ($w['exams'] as $x) { $a = $w['attendance'][(int) $x['course_id']] ?? null; $may = !$a || !$a['barred'] || $a['allowed'] !== null; ?>
                            <tr><td><b><?php echo $e(date('D j M Y', strtotime($x['exam_date']))); ?></b></td><td><?php echo $e(Tx_timetable::hm($x['start_time'])); ?> (<?php echo (int) $x['duration_min']; ?> min)</td>
                                <td><?php echo $e($x['code'] . ' · ' . $x['title']); ?><?php echo $x['note'] ? '<div class="text-muted">' . $e($x['note']) . '</div>' : ''; ?></td>
                                <td><?php if (!$may) { ?><span class="mt-pill off">Not eligible: attendance below <?php echo $e($min); ?>%</span><?php } elseif ($x['seat_no']) { ?><b><?php echo $e($x['seat_venue']); ?></b>, seat <?php echo (int) $x['seat_no']; ?><?php } else { ?><span class="text-muted">Seats not given yet</span><?php } ?></td></tr>
                        <?php } ?>
                    </tbody></table>
                    <?php } ?>
                </div>

                <div class="mt-card"><h3>Lecture attendance</h3>
                    <table class="table"><thead><tr><th>Course</th><th>Attended</th><th>%</th><th>Exam</th></tr></thead><tbody>
                        <?php foreach ($w['courses'] as $c) { $a = $w['attendance'][(int) $c['id']]; ?>
                            <tr><td><?php echo $e($c['code'] . ' · ' . $c['title']); ?></td><td><?php echo (int) $a['attended'] . ' of ' . (int) $a['counted']; ?></td><td><?php echo $a['percent'] === null ? '—' : $e($a['percent']) . '%'; ?></td>
                                <td><?php if (!$a['barred']) { ?><span class="mt-pill on">eligible</span><?php } elseif ($a['allowed'] !== null) { ?><span class="mt-pill on">allowed</span><?php } else { ?><span class="mt-pill off">below <?php echo $e($min); ?>%</span><?php } ?></td></tr>
                        <?php } ?>
                    </tbody></table>
                    <p class="text-muted" style="padding:8px 16px;margin:0">You need <?php echo $e($min); ?>% of the lectures to sit a course's exam. Excused absences are not counted.</p>
                </div>
            <?php } ?>
        </div>
    </section>
</div>
