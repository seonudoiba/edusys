<?php
/* Exam eligibility of a course (tertiary/Exams::eligibility): attendance per student, barred, allowed with a reason. */
$e = function ($v) { return html_escape((string) $v); };
$barred = count(array_filter($att, function ($a) { return $a['barred'] && $a['allowed'] === null; }));
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div><h1><i class="fa fa-check-square-o"></i> <?php echo $e($course['code']); ?> exam eligibility</h1>
                <p><a href="<?php echo site_url('tertiary/exams?semester=' . (int) $sem['id']); ?>"><i class="fa fa-arrow-left"></i> Exam Timetable</a> · <?php echo $e($course['title'] . ' · ' . $sem['session'] . ' · ' . $sem['name']); ?> · <?php echo (int) $lectures; ?> lecture<?php echo $lectures === 1 ? '' : 's'; ?> recorded · minimum <?php echo $e($min); ?>%</p></div>
            <div><span class="tx-pill <?php echo $barred ? 'off' : 'on'; ?>" style="font-size:13px"><?php echo $barred; ?> may not sit</span></div>
        </div>
        <?php if (!$students) { ?><div class="tx-empty"><i class="fa fa-users"></i><b>No students registered for this course</b></div><?php } else { ?>
        <div class="tx-card"><table class="table tx-table">
            <thead><tr><th><?php echo $e(Institution::term('matric_no')); ?></th><th>Student</th><th>Attended</th><th>%</th><th>Exam</th><th></th></tr></thead><tbody>
            <?php foreach ($students as $s) { $a = $att[(int) $s['id']]; ?>
                <tr><td><span class="tx-code"><?php echo $e($s['admission_no']); ?></span></td><td><b><?php echo $e(strtoupper($s['lastname']) . ', ' . trim($s['firstname'] . ' ' . $s['middlename'])); ?></b><div class="tx-muted"><?php echo $e($s['programme'] . ' · ' . $s['level']); ?></div></td>
                    <td><?php echo (int) $a['attended'] . ' of ' . (int) $a['counted']; ?></td><td><?php echo $a['percent'] === null ? '—' : $e($a['percent']); ?></td>
                    <td><?php if (!$a['barred']) { ?><span class="tx-pill on">may sit</span><?php } elseif ($a['allowed'] !== null) { ?><span class="tx-pill on">allowed</span><div class="tx-muted"><?php echo $e($a['allowed']); ?></div><?php } else { ?><span class="tx-pill off">below the minimum</span><?php } ?></td>
                    <td class="text-right"><?php if ($may_allow && $a['barred']) { ?>
                        <?php echo form_open('tertiary/exams/allow/' . (int) $course['id'] . '?semester=' . (int) $sem['id'], array('style' => 'display:flex;gap:4px;justify-content:flex-end')); ?><input type="hidden" name="student_id" value="<?php echo (int) $s['id']; ?>">
                            <?php if ($a['allowed'] === null) { ?><input name="reason" class="form-control input-sm" style="max-width:220px" maxlength="255" placeholder="Reason (e.g. medical report)" aria-label="Reason" required><button class="btn btn-default btn-sm">Allow</button>
                            <?php } else { ?><input type="hidden" name="undo" value="1"><button class="btn btn-link btn-sm">Withdraw permission</button><?php } ?>
                        <?php echo form_close(); ?>
                    <?php } ?></td></tr>
            <?php } ?>
            </tbody></table></div>
        <?php } ?>
    </section>
</div>
