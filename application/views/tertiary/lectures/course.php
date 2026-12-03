<?php
/* A course's attendance (tertiary/Lectures::course): record a lecture, lectures held, each student's attendance. */
$e = function ($v) { return html_escape((string) $v); };
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-check-circle-o"></i> <?php echo $e($course['code']); ?> attendance</h1>
            <p><a href="<?php echo site_url('tertiary/lectures'); ?>"><i class="fa fa-arrow-left"></i> Lecture Attendance</a> · <?php echo $e($course['title'] . ' · ' . $sem['session'] . ' · ' . $sem['name']); ?></p></div></div>
        <div class="tx-grid-2" style="grid-template-columns:minmax(0,3fr) minmax(280px,2fr);align-items:start">
            <div class="tx-card"><div class="tx-card-head"><h3>Students (<?php echo count($students); ?>)</h3><span class="tx-muted">Present or late counts; excused is left out; <?php echo $e($min); ?>% needed for the exam</span></div>
                <?php if (!$students) { ?><p class="tx-pad tx-muted">No students registered for this course yet.</p><?php } else { ?>
                <table class="table tx-table"><thead><tr><th><?php echo $e(Institution::term('matric_no')); ?></th><th>Student</th><th>Attended</th><th>%</th></tr></thead><tbody>
                <?php foreach ($students as $s) { $a = $att[(int) $s['id']]; ?>
                    <tr><td><span class="tx-code"><?php echo $e($s['admission_no']); ?></span></td><td><?php echo $e(strtoupper($s['lastname']) . ', ' . trim($s['firstname'] . ' ' . $s['middlename'])); ?></td>
                        <td><?php echo (int) $a['attended'] . ' of ' . (int) $a['counted']; ?></td>
                        <td><?php if ($a['percent'] === null) { echo '—'; } else { ?><span class="tx-pill <?php echo $a['barred'] ? ($a['allowed'] !== null ? '' : 'off') : 'on'; ?>"><?php echo $e($a['percent']); ?>%</span><?php echo $a['barred'] && $a['allowed'] !== null ? ' <span class="tx-muted">allowed</span>' : ''; ?><?php } ?></td></tr>
                <?php } ?>
                </tbody></table>
                <?php } ?></div>
            <div>
                <?php if ($can_add) { ?>
                <div class="tx-card" style="margin-bottom:14px"><div class="tx-card-head"><h3>Take attendance</h3></div>
                    <?php echo form_open('tertiary/lectures/add/' . (int) $course['id'], array('class' => 'tx-card-body')); ?>
                        <div class="row"><div class="col-xs-6 form-group"><label for="lD">Date</label><input id="lD" type="date" name="held_on" class="form-control" required max="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d'); ?>"></div>
                            <div class="col-xs-6 form-group"><label for="lT">Time</label><input id="lT" type="time" name="start_time" class="form-control" value="<?php echo $e(substr((string) $slot, 0, 5)); ?>"></div></div>
                        <div class="form-group"><label for="lP">Topic</label><input id="lP" name="topic" class="form-control" maxlength="255" placeholder="What the lecture covered"></div>
                        <button class="btn btn-primary btn-block"><i class="fa fa-plus"></i> Record this lecture and take attendance</button>
                    <?php echo form_close(); ?></div>
                <?php } ?>
                <div class="tx-card"><div class="tx-card-head"><h3>Lectures held (<?php echo count($lectures); ?>)</h3></div>
                    <?php if (!$lectures) { ?><p class="tx-pad tx-muted">None recorded yet.</p><?php } else { ?>
                    <table class="table tx-table"><tbody>
                    <?php foreach ($lectures as $l) { ?>
                        <tr><td><b><?php echo $e(date('D j M', strtotime($l['held_on']))); ?></b> <?php echo $e(Tx_timetable::hm($l['start_time'])); ?><div class="tx-muted"><?php echo $e($l['topic'] ?: ''); ?></div></td>
                            <td><?php echo (int) ($present[(int) $l['id']] ?? 0); ?>/<?php echo count($students); ?></td>
                            <td class="text-right"><a class="btn btn-default btn-xs" href="<?php echo site_url('tertiary/lectures/mark/' . (int) $l['id']); ?>"><?php echo $can_add ? 'Mark' : 'See'; ?></a></td></tr>
                    <?php } ?>
                    </tbody></table>
                    <?php } ?></div>
            </div>
        </div>
    </section>
</div>
