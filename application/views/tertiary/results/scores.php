<?php
/* A course's scores (tertiary/Results::scores). */
$e = function ($v) { return html_escape((string) $v); };
$labels = array('submit' => 'Send to the HOD', 'hod' => 'Approve for the department', 'dean' => 'Approve for the faculty', 'approve' => 'Approve (Senate / Academic Board)', 'publish' => 'Publish to students');
$num = function ($v) { return $v === null ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); };
$q = '?semester=' . (int) $sem['id'];
?>
<?php $this->load->view('tertiary/_style'); ?>
<style>.sc-in{width:78px}.sc-total{font-weight:700}.sc-row-f td{background:#fff7f7}</style>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div><h1><span class="tx-code" style="font-size:17px"><?php echo $e($course['code']); ?></span> <?php echo $e($course['title']); ?></h1>
                <p><a href="<?php echo site_url('tertiary/results' . $q); ?>"><i class="fa fa-arrow-left"></i> Results</a> · <?php echo $e($sem['name'] . ', ' . $sem['session'] . ' · ' . $course['department'] . ' · ' . (int) $course['credit_units'] . ' units'); ?>
                · CA out of <?php echo (int) $course['ca_max']; ?>, exam out of <?php echo (int) $course['exam_max']; ?></p></div>
            <div><span class="tx-pill <?php echo $res['stage'] === 'published' ? 'on' : 'off'; ?>" style="font-size:13px"><?php echo $e($stages[$res['stage']]); ?></span></div>
        </div>
        <?php if (!empty($res['note'])) { ?><div class="alert alert-warning"><?php echo $e($res['note']); ?></div><?php } ?>
        <?php if (!$students) { ?>
            <div class="tx-empty"><i class="fa fa-users"></i><b>No students registered for this course</b></div>
        <?php } else { ?>
        <?php echo form_open('tertiary/results/save_scores/' . (int) $course['id'] . $q, array('id' => 'scForm')); ?>
            <div class="tx-card">
                <table class="table tx-table">
                    <thead><tr><th>#</th><th><?php echo $e(Institution::term('matric_no')); ?></th><th>Name</th><th>CA</th><th>Exam</th><th>Total</th><th>Grade</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($students as $i => $s) { $rc = (int) $s['rc_id']; ?>
                        <tr class="<?php echo $s['letter'] === 'F' ? 'sc-row-f' : ''; ?>">
                            <td><?php echo $i + 1; ?></td>
                            <td><span class="tx-code"><?php echo $e($s['admission_no']); ?></span><?php if ($s['kind'] === 'carry_over') { ?> <span class="tx-pill off">carry-over</span><?php } ?></td>
                            <td><?php echo $e(strtoupper($s['lastname']) . ', ' . trim($s['firstname'] . ' ' . $s['middlename'])); ?><?php if ($s['reg_status'] !== 'approved') { ?> <span class="tx-pill">registration not approved</span><?php } ?></td>
                            <?php if ($editable) { ?>
                                <td><input class="form-control input-sm sc-in" name="s[<?php echo $rc; ?>][ca]" value="<?php echo $e($num($s['ca_score'])); ?>" inputmode="decimal" aria-label="CA for <?php echo $e($s['admission_no']); ?>"></td>
                                <td><input class="form-control input-sm sc-in" name="s[<?php echo $rc; ?>][exam]" value="<?php echo $e($num($s['exam_score'])); ?>" inputmode="decimal" aria-label="Exam for <?php echo $e($s['admission_no']); ?>"></td>
                            <?php } else { ?>
                                <td><?php echo $e($num($s['ca_score'])); ?></td><td><?php echo $e($num($s['exam_score'])); ?></td>
                            <?php } ?>
                            <td class="sc-total"><?php echo $e($num($s['total'])); ?></td>
                            <td class="sc-grade"><b><?php echo $e($s['letter']); ?></b></td>
                            <td><?php if ($editable) { ?><select class="form-control input-sm" name="s[<?php echo $rc; ?>][status]" aria-label="Status"><?php foreach ($statuses as $k => $label) { ?><option value="<?php echo $e($k); ?>"<?php echo ($s['score_status'] ?: 'normal') === $k ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?></select>
                                <?php } else { echo $e($statuses[$s['score_status'] ?: 'normal'] ?? ''); } ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            <?php if ($editable) { ?><p><button class="btn btn-primary"><i class="fa fa-save"></i> Save scores</button> <span class="tx-muted">The total and grade update as you type; they are saved with the programme's grading scale.</span></p><?php } ?>
        <?php echo form_close(); ?>
        <?php if ($editable) { ?>
            <details class="tx-card" style="margin-bottom:14px"><summary class="tx-card-head" style="cursor:pointer;border-bottom:0"><h3><i class="fa fa-upload"></i> Import scores from a CSV</h3></summary>
                <?php echo form_open_multipart('tertiary/results/import/' . (int) $course['id'] . $q, array('class' => 'tx-card-body')); ?>
                    <input type="file" name="file" accept=".csv,text/csv" required aria-label="CSV file"> <button class="btn btn-default btn-sm" style="margin-top:6px">Import</button>
                    <p class="tx-muted" style="margin:6px 0 0">Columns: <b><?php echo $e(Institution::term('matric_no')); ?>, CA, exam</b>. Students not registered for the course are reported, not added.</p>
                <?php echo form_close(); ?>
            </details>
            <details class="tx-card" style="margin-bottom:14px"<?php echo !empty($cbt) ? ' open' : ''; ?>><summary class="tx-card-head" style="cursor:pointer;border-bottom:0"><h3><i class="fa fa-laptop"></i> Take scores from a CBT exam</h3></summary>
                <?php if (empty($cbt)) { ?><p class="tx-pad tx-muted">No CBT exam of this session has been sat by this course's students yet (CBT Exams).</p><?php } else { ?>
                <?php echo form_open('tertiary/results/cbt/' . (int) $course['id'] . $q, array('class' => 'tx-card-body', 'onsubmit' => "return confirm('Replace the chosen column with the CBT scores?')")); ?>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
                        <div><label for="cbtX" style="display:block">CBT exam</label><select id="cbtX" name="onlineexam_id" class="form-control" required><?php foreach ($cbt as $x) { ?><option value="<?php echo (int) $x['id']; ?>"><?php echo $e($x['exam'] . ' · ' . (int) $x['scored'] . ' of ' . (int) $x['sat'] . ' scored'); ?></option><?php } ?></select></div>
                        <div><label for="cbtC" style="display:block">Into</label><select id="cbtC" name="column" class="form-control"><option value="ca">CA (of <?php echo (int) $course['ca_max']; ?>)</option><option value="exam">Exam (of <?php echo (int) $course['exam_max']; ?>)</option></select></div>
                        <div><label for="cbtM" style="display:block">Score</label><select id="cbtM" name="mode" class="form-control"><option value="scale">Scaled to the column</option><option value="raw">As scored in the CBT</option></select></div>
                        <button class="btn btn-default">Take the scores</button>
                    </div>
                    <p class="tx-muted" style="margin:6px 0 0">The other column is kept. Students who did not sit the exam are left as they are. Each change is in the log.</p>
                <?php echo form_close(); ?>
                <?php } ?>
            </details>
        <?php } ?>
        <?php } ?>

        <?php if ($actions) { ?>
            <div class="tx-card" style="margin-bottom:14px"><div class="tx-card-body" style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-start">
                <?php foreach ($actions as $a) { if (!isset($labels[$a])) { continue; } ?>
                    <?php echo form_open('tertiary/results/act/' . (int) $course['id'] . $q, array('class' => 'tx-inline', 'onsubmit' => "return confirm('" . $labels[$a] . "?')")); ?>
                        <input type="hidden" name="action" value="<?php echo $a; ?>"><button class="btn btn-primary"><i class="fa fa-check"></i> <?php echo $labels[$a]; ?></button>
                    <?php echo form_close(); ?>
                <?php } ?>
                <?php foreach (array('return' => 'Return to the lecturer', 'unlock' => 'Unlock for changes') as $a => $label) { if (!in_array($a, $actions, true)) { continue; } ?>
                    <?php echo form_open('tertiary/results/act/' . (int) $course['id'] . $q, array('style' => 'display:flex;gap:6px;flex:1;min-width:280px')); ?>
                        <input type="hidden" name="action" value="<?php echo $a; ?>">
                        <input name="reason" class="form-control" required maxlength="230" placeholder="Reason (kept in the log)" aria-label="Reason">
                        <button class="btn btn-default"><?php echo $label; ?></button>
                    <?php echo form_close(); ?>
                <?php } ?>
            </div></div>
        <?php } ?>

        <?php if ($log) { ?>
            <details class="tx-card"><summary class="tx-card-head" style="cursor:pointer;border-bottom:0"><h3><i class="fa fa-history"></i> Change log (<?php echo count($log); ?>)</h3></summary>
                <table class="table tx-table"><tbody>
                    <?php foreach ($log as $l) { ?><tr><td class="tx-muted" style="white-space:nowrap"><?php echo $e(date('j M Y H:i', strtotime($l['created_at']))); ?></td>
                        <td><?php echo $e(trim($l['staff_name'] . ' ' . $l['staff_surname'])); ?></td>
                        <td><?php if ($l['field'] === 'stage') { ?><?php echo $e(ucfirst($l['source']) . ': ' . $l['note']); ?><?php } else { ?><span class="tx-code"><?php echo $e($l['admission_no']); ?></span> <?php echo $e(str_replace('_score', '', $l['field']) . ': ' . ($l['before'] === null ? '—' : $l['before']) . ' → ' . ($l['after'] === null ? '—' : $l['after'])); ?> <span class="tx-muted">(<?php echo $e($l['source']); ?>)</span><?php } ?></td></tr><?php } ?>
                </tbody></table></details>
        <?php } ?>
    </section>
</div>
<?php if ($editable && $scale) { ?>
<script>
(function () {
    var bands = <?php echo json_encode(array_map(function ($b) { return array((float) $b['min_score'], (float) $b['max_score'], $b['letter']); }, $scale['bands'])); ?>;
    var caMax = <?php echo (int) $course['ca_max']; ?>, exMax = <?php echo (int) $course['exam_max']; ?>;
    document.querySelectorAll('#scForm tbody tr').forEach(function (tr) {
        var ins = tr.querySelectorAll('.sc-in');
        if (ins.length < 2) { return; }
        function upd() {
            var ca = ins[0].value.trim(), ex = ins[1].value.trim();
            ins[0].style.borderColor = ca !== '' && (isNaN(ca) || +ca < 0 || +ca > caMax) ? '#dc2626' : '';
            ins[1].style.borderColor = ex !== '' && (isNaN(ex) || +ex < 0 || +ex > exMax) ? '#dc2626' : '';
            if (ca === '' && ex === '') { tr.querySelector('.sc-total').textContent = ''; tr.querySelector('.sc-grade').innerHTML = ''; return; }
            var t = Math.round(((+ca || 0) + (+ex || 0)) * 100) / 100, g = 'F';
            bands.forEach(function (b) { if (t >= b[0] && t <= b[1] + 0.009) { g = b[2]; } });
            tr.querySelector('.sc-total').textContent = t;
            tr.querySelector('.sc-grade').innerHTML = '<b>' + g + '</b>';
        }
        ins[0].addEventListener('input', upd); ins[1].addEventListener('input', upd);
    });
}());
</script>
<?php } ?>
