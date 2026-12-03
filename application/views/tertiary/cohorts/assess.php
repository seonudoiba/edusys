<?php
/* A student's competency assessment (tertiary/Cohorts::assess). */
$e = function ($v) { return html_escape((string) $v); };
list($done, $n, $complete) = Tx_competence::progress($units, $rows);
$issued = $m['code'] && !$m['revoked_at'];
$lock = !$can_edit || $issued;
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-check-square-o"></i> <?php echo $e(strtoupper($m['lastname']) . ', ' . trim($m['firstname'] . ' ' . $m['middlename'])); ?></h1>
            <p><a href="<?php echo site_url('tertiary/cohorts/view/' . (int) $c['id']); ?>"><i class="fa fa-arrow-left"></i> <?php echo $e($c['name']); ?></a> · <?php echo $e($m['admission_no'] . ' · ' . $c['programme']); ?> · <?php echo $done; ?> of <?php echo $n; ?> units competent</p></div>
            <div class="tx-actions">
                <a class="btn btn-default" target="_blank" rel="noopener" href="<?php echo site_url('tertiary/cohorts/document/' . (int) $c['id'] . '/' . (int) $m['student_id'] . '/statement'); ?>"><i class="fa fa-file-text-o"></i> Statement of competence</a>
                <?php if ($issued) { ?><a class="btn btn-success" target="_blank" rel="noopener" href="<?php echo site_url('tertiary/cohorts/document/' . (int) $c['id'] . '/' . (int) $m['student_id'] . '/certificate'); ?>"><i class="fa fa-certificate"></i> Certificate</a>
                <?php } elseif ($complete && $this->rbac->hasPrivilege('tx_cohorts', 'can_add')) { echo form_open('tertiary/cohorts/certify/' . (int) $c['id'] . '/' . (int) $m['student_id'], array('class' => 'tx-inline')); ?><button class="btn btn-success"><i class="fa fa-certificate"></i> Issue the certificate</button><?php echo form_close(); } ?>
            </div></div>
        <?php if ($issued) { ?><div class="alert alert-success">Certificate issued <?php echo $e(date('j M Y', strtotime($m['certified_at']))); ?> · code <?php echo $e($m['code']); ?>.
            <?php if ($this->rbac->hasPrivilege('tx_cohorts', 'can_add')) { echo form_open('tertiary/cohorts/revoke/' . (int) $c['id'] . '/' . (int) $m['student_id'], array('class' => 'tx-inline', 'onsubmit' => "return confirm('Withdraw the certificate?')")); ?> <button class="btn btn-link btn-xs">Withdraw it</button><?php echo form_close(); } ?></div><?php } ?>
        <?php echo form_open('tertiary/cohorts/assess/' . (int) $c['id'] . '/' . (int) $m['student_id']); ?>
            <?php foreach ($units as $u) { $r = $rows[(int) $u['id']] ?? array(); $tasks = json_decode((string) ($r['tasks_done'] ?? '[]'), true) ?: array(); $st = $r['status'] ?? 'not_assessed'; ?>
                <div class="tx-card" style="margin-bottom:12px"><div class="tx-card-head"><h3><span class="tx-code"><?php echo $e($u['code']); ?></span> <?php echo $e($u['title']); ?></h3>
                    <span class="tx-pill <?php echo $st === 'competent' ? 'on' : ($st === 'not_yet' ? 'off' : ''); ?>"><?php echo $e(Tx_competence::STATUSES[$st]); ?></span></div>
                    <div class="tx-card-body"><div class="row">
                        <div class="col-md-4">
                            <div class="form-group"><label>Status</label><select name="unit[<?php echo (int) $u['id']; ?>][status]" class="form-control"<?php echo $lock ? ' disabled' : ''; ?>><?php foreach (Tx_competence::STATUSES as $k => $label) { ?><option value="<?php echo $e($k); ?>"<?php echo $k === $st ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?></select></div>
                            <div class="form-group"><label>Hours logged <?php echo (int) $u['hours'] ? '(needs ' . (int) $u['hours'] . ')' : ''; ?></label><input name="unit[<?php echo (int) $u['id']; ?>][hours]" class="form-control" value="<?php echo $e(rtrim(rtrim((string) ($r['hours'] ?? '0'), '0'), '.') ?: '0'); ?>"<?php echo $lock ? ' disabled' : ''; ?>></div>
                        </div>
                        <div class="col-md-4"><label>Practical tasks</label>
                            <?php if (!$u['tasks']) { ?><div class="tx-muted">No tasks set for this unit.</div><?php } ?>
                            <?php foreach ($u['tasks'] as $t) { ?><div class="checkbox" style="margin:3px 0"><label><input type="checkbox" name="unit[<?php echo (int) $u['id']; ?>][tasks][]" value="<?php echo (int) $t['id']; ?>"<?php echo in_array((int) $t['id'], array_map('intval', $tasks), true) ? ' checked' : ''; ?><?php echo $lock ? ' disabled' : ''; ?>> <?php echo $e($t['title']); ?></label></div><?php } ?>
                        </div>
                        <div class="col-md-4"><label>Evidence (portfolio)</label>
                            <div><?php if (!empty($r['evidence'])) { ?><a href="<?php echo site_url('tertiary/cohorts/evidence/' . (int) $c['id'] . '/' . (int) $m['student_id'] . '/' . (int) $u['id']); ?>"><i class="fa fa-download"></i> <?php echo $e(substr($r['evidence'], strpos($r['evidence'], '!') + 1)); ?></a><?php echo $r['evidence_note'] ? '<div class="tx-muted">' . $e($r['evidence_note']) . '</div>' : ''; ?><?php } else { ?><span class="tx-muted">None uploaded by the student</span><?php } ?></div>
                            <div class="form-group" style="margin-top:8px"><label>Comment</label><input name="unit[<?php echo (int) $u['id']; ?>][comment]" class="form-control" maxlength="255" value="<?php echo $e($r['comment'] ?? ''); ?>"<?php echo $lock ? ' disabled' : ''; ?>></div>
                        </div>
                    </div></div></div>
            <?php } ?>
            <?php if (!$lock && $units) { ?><p><button class="btn btn-primary"><i class="fa fa-save"></i> Save the assessment</button></p><?php } ?>
        <?php echo form_close(); ?>
    </section>
</div>
