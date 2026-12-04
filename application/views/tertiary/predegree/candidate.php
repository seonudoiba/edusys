<?php
/* A pre-degree student's board entry and grades (tertiary/Predegree::candidate). */
$e = function ($v) { return html_escape((string) $v); };
$c = $cand ?: array('board' => 'JUPEB', 'candidate_no' => '', 'year' => date('Y'), 'de_choice' => '', 'de_institution' => '');
$lock = $can_edit ? '' : ' disabled';
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-level-up"></i> <?php echo $e(strtoupper($sp['lastname']) . ', ' . trim($sp['firstname'] . ' ' . $sp['middlename'])); ?></h1>
            <p><a href="<?php echo site_url('tertiary/predegree'); ?>"><i class="fa fa-arrow-left"></i> Pre-degree &amp; Direct Entry</a> · <?php echo $e($sp['admission_no'] . ' · ' . $sp['programme']); ?> · internal points (best three): <b><?php echo $internal === null ? '—' : $e($internal); ?></b></p></div></div>
        <?php echo form_open('tertiary/predegree/candidate/' . (int) $sp['student_id']); ?>
            <div class="tx-card" style="max-width:820px"><div class="tx-card-body">
                <div class="row">
                    <div class="col-sm-4 form-group"><label for="cB">Board</label><select id="cB" name="board" class="form-control"<?php echo $lock; ?>><?php foreach (Tx_predegree::BOARDS as $k => $label) { ?><option value="<?php echo $e($k); ?>"<?php echo $k === $c['board'] ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?></select></div>
                    <div class="col-sm-4 form-group"><label for="cN">Candidate number</label><input id="cN" name="candidate_no" class="form-control" maxlength="30" value="<?php echo $e($c['candidate_no']); ?>"<?php echo $lock; ?>></div>
                    <div class="col-sm-4 form-group"><label for="cY">Year</label><input id="cY" name="year" type="number" class="form-control" value="<?php echo (int) $c['year']; ?>"<?php echo $lock; ?>></div>
                </div>
                <div class="row">
                    <div class="col-sm-6 form-group"><label for="cD">Course wanted by direct entry</label><input id="cD" name="de_choice" class="form-control" maxlength="150" value="<?php echo $e($c['de_choice']); ?>" placeholder="e.g. Computer Science"<?php echo $lock; ?>></div>
                    <div class="col-sm-6 form-group"><label for="cI">University</label><input id="cI" name="de_institution" class="form-control" maxlength="150" value="<?php echo $e($c['de_institution']); ?>"<?php echo $lock; ?>></div>
                </div>
                <label>Board's final grades</label>
                <?php if (!$subjects) { ?><p class="tx-muted">The combination has no subjects in its curriculum.</p><?php } ?>
                <table class="table tx-table"><tbody>
                    <?php foreach ($subjects as $s) { ?><tr><td><span class="tx-code"><?php echo $e($s['code']); ?></span> <?php echo $e($s['title']); ?></td>
                        <td style="width:140px"><select name="grades[<?php echo (int) $s['id']; ?>]" class="form-control input-sm" aria-label="Grade"<?php echo $lock; ?>><option value="">—</option><?php foreach (Tx_predegree::POINTS as $g => $p) { ?><option value="<?php echo $g; ?>"<?php echo ($grades[(int) $s['id']] ?? '') === $g ? ' selected' : ''; ?>><?php echo $g; ?> (<?php echo $p; ?>)</option><?php } ?></select></td></tr><?php } ?>
                </tbody></table>
                <?php if ($can_edit) { ?><button class="btn btn-primary">Save</button><?php } ?>
            </div></div>
        <?php echo form_close(); ?>
    </section>
</div>
