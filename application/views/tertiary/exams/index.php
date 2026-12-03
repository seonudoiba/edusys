<?php
/* Exam Timetable (tertiary/Exams). */
$e = function ($v) { return html_escape((string) $v); };
$x = $edit ?: array('id' => 0, 'course_id' => 0, 'exam_date' => '', 'start_time' => '09:00', 'duration_min' => 120, 'venue_ids' => '', 'invigilator_ids' => '', 'note' => '');
$xv = Tx_timetable::ids($x['venue_ids']);
$xi = Tx_timetable::ids($x['invigilator_ids']);
$by_date = array();
foreach ($rows as $r) {
    $by_date[$r['exam_date']][] = $r;
}
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <?php if ($warnings) { ?><div class="alert alert-warning"><ul style="margin:0;padding-left:18px"><?php foreach ($warnings as $w) { ?><li><?php echo $e($w); ?></li><?php } ?></ul></div><?php } ?>
        <div class="tx-head">
            <div><h1><i class="fa fa-pencil-square-o"></i> Exam Timetable</h1><p><?php echo $sem ? $e($sem['session'] . ' · ' . $sem['name']) : 'No current semester.'; ?> · Students below <?php echo $e($min); ?>% lecture attendance may not sit a course's exam unless allowed.</p></div>
            <form method="get" class="tx-filter" style="margin:0"><select name="semester" class="form-control" onchange="this.form.submit()" aria-label="Semester"><?php foreach ($semesters as $s) { ?><option value="<?php echo (int) $s['id']; ?>"<?php echo (int) $s['id'] === (int) ($sem['id'] ?? 0) ? ' selected' : ''; ?>><?php echo $e($s['session'] . ' · ' . $s['name']); ?></option><?php } ?></select></form>
        </div>
        <?php if (!$rows) { ?><div class="tx-empty"><i class="fa fa-pencil-square-o"></i><b>No exams on the timetable yet</b><span>Add each course's exam below, then give the seats.</span></div><?php } ?>
        <?php foreach ($by_date as $date => $list) { ?>
            <div class="tx-card" style="margin-bottom:14px"><div class="tx-card-head"><h3><?php echo $e(date('l j F Y', strtotime($date))); ?></h3></div>
                <table class="table tx-table"><thead><tr><th>Time</th><th>Course</th><th>Venues</th><th>Students</th><th>Seats</th><th></th></tr></thead><tbody>
                <?php foreach ($list as $r) { ?>
                    <tr><td><b><?php echo $e(Tx_timetable::hm($r['start_time'])); ?></b><div class="tx-muted"><?php echo (int) $r['duration_min']; ?> min</div></td>
                        <td><span class="tx-code"><?php echo $e($r['code']); ?></span> <?php echo $e($r['title']); ?><?php echo $r['note'] ? '<div class="tx-muted">' . $e($r['note']) . '</div>' : ''; ?></td>
                        <td class="tx-muted"><?php echo $e(implode(', ', array_map(function ($v) use ($venue_names) { return $venue_names[$v] ?? ''; }, Tx_timetable::ids($r['venue_ids'])))) ?: '—'; ?></td>
                        <td><?php echo (int) $r['students']; ?></td>
                        <td><?php echo $r['seated'] ? '<span class="tx-pill on">' . (int) $r['seated'] . ' seated</span>' : '<span class="tx-pill">not yet</span>'; ?></td>
                        <td class="text-right"><div class="tx-row-actions" style="justify-content:flex-end">
                            <?php if ($can_edit) { echo form_open('tertiary/exams/seats/' . (int) $r['id'], array('class' => 'tx-inline')); ?><button class="btn btn-<?php echo $r['seated'] ? 'default' : 'primary'; ?> btn-xs"><?php echo $r['seated'] ? 'Seats again' : 'Give seats'; ?></button><?php echo form_close(); } ?>
                            <a class="btn btn-default btn-xs" target="_blank" rel="noopener" href="<?php echo site_url('tertiary/exams/sheet/' . (int) $r['id']); ?>"><i class="fa fa-print"></i> Attendance sheet</a>
                            <a class="btn btn-default btn-xs" href="<?php echo site_url('tertiary/exams/eligibility/' . (int) $r['course_id'] . '?semester=' . (int) $sem['id']); ?>">Eligibility</a>
                            <?php if ($can_edit) { ?><a class="btn btn-default btn-xs" href="<?php echo site_url('tertiary/exams?semester=' . (int) $sem['id'] . '&edit=' . (int) $r['id']); ?>#exForm">Change</a><?php } ?>
                            <?php if ($can_delete) { echo form_open('tertiary/exams/delete/' . (int) $r['id'], array('class' => 'tx-inline', 'onsubmit' => "return confirm('Remove this exam and its seats?')")); ?><button class="btn btn-default btn-xs"><i class="fa fa-trash"></i></button><?php echo form_close(); } ?>
                        </div></td></tr>
                <?php } ?>
                </tbody></table></div>
        <?php } ?>
        <div class="tx-grid-2" style="grid-template-columns:minmax(0,2fr) minmax(260px,1fr);align-items:start">
        <?php if ($sem && ($x['id'] ? $can_edit : $can_add)) { ?>
            <div class="tx-card" id="exForm"><div class="tx-card-head"><h3><?php echo $x['id'] ? 'Change this exam' : 'Add an exam'; ?></h3></div>
                <?php echo form_open('tertiary/exams/save', array('class' => 'tx-card-body')); ?>
                    <input type="hidden" name="id" value="<?php echo (int) $x['id']; ?>"><input type="hidden" name="semester" value="<?php echo (int) $sem['id']; ?>">
                    <div class="row">
                        <div class="col-md-6 form-group"><label for="exC">Course</label><select id="exC" name="course_id" class="form-control" required><option value="">Choose…</option><?php foreach ($courses as $c) { ?><option value="<?php echo (int) $c['id']; ?>"<?php echo (int) $c['id'] === (int) $x['course_id'] ? ' selected' : ''; ?>><?php echo $e($c['code'] . ' · ' . $c['title']); ?></option><?php } ?></select></div>
                        <div class="col-md-2 col-xs-6 form-group"><label for="exD">Date</label><input id="exD" type="date" name="exam_date" class="form-control" required value="<?php echo $e($x['exam_date']); ?>"></div>
                        <div class="col-md-2 col-xs-6 form-group"><label for="exS">Start</label><input id="exS" type="time" name="start_time" class="form-control" required value="<?php echo $e(substr($x['start_time'], 0, 5)); ?>"></div>
                        <div class="col-md-2 form-group"><label for="exM">Minutes</label><input id="exM" type="number" min="15" max="600" name="duration_min" class="form-control" value="<?php echo (int) $x['duration_min']; ?>"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group"><label for="exV">Venues</label><select id="exV" name="venue_ids[]" class="form-control" multiple size="5"><?php foreach ($venues as $v) { ?><option value="<?php echo (int) $v['id']; ?>"<?php echo in_array((int) $v['id'], $xv, true) ? ' selected' : ''; ?>><?php echo $e($v['name'] . ' (' . ((int) $v['exam_capacity'] ?: (int) $v['capacity']) . ' exam seats)'); ?></option><?php } ?></select><span class="help-block">Ctrl or Cmd to choose more than one. Seats fill them in this order.</span></div>
                        <div class="col-md-6 form-group"><label for="exI">Invigilators</label><select id="exI" name="invigilator_ids[]" class="form-control" multiple size="5"><?php foreach ($staff as $id => $name) { ?><option value="<?php echo (int) $id; ?>"<?php echo in_array((int) $id, $xi, true) ? ' selected' : ''; ?>><?php echo $e($name); ?></option><?php } ?></select></div>
                    </div>
                    <div class="form-group"><label for="exN">Note</label><input id="exN" name="note" class="form-control" maxlength="150" value="<?php echo $e($x['note']); ?>" placeholder="e.g. Bring a scientific calculator"></div>
                    <button class="btn btn-primary"><?php echo $x['id'] ? 'Save' : 'Add exam'; ?></button> <?php if ($x['id']) { ?><a class="btn btn-link" href="<?php echo site_url('tertiary/exams?semester=' . (int) $sem['id']); ?>">Cancel</a><?php } ?>
                    <span class="tx-muted">Students writing two exams at once, or an invigilator in two halls, is refused.</span>
                <?php echo form_close(); ?></div>
        <?php } ?>
        <?php if ($can_edit) { ?>
            <div class="tx-card"><div class="tx-card-head"><h3>Attendance for exams</h3></div>
                <?php echo form_open('tertiary/exams/settings', array('class' => 'tx-card-body')); ?>
                    <label for="exA">Lecture attendance needed to sit an exam (%)</label>
                    <input id="exA" name="att_min_percent" type="number" min="0" max="100" step="0.5" class="form-control" value="<?php echo $e($min); ?>">
                    <p class="help-block">0 = no one is barred. Students below it can be allowed one by one (Eligibility) by the exams office or the course's HOD.</p>
                    <button class="btn btn-default">Save</button>
                <?php echo form_close(); ?></div>
        <?php } ?>
        </div>
    </section>
</div>
