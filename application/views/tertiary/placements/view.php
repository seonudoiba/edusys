<?php
/* A placement (tertiary/Placements::view): details, approval, supervisor and course, logbook with sign-off, assessment. */
$e = function ($v) { return html_escape((string) $v); };
$act = function ($action, $label, $class = 'btn-default') use ($pl) {
    return form_open('tertiary/placements/act/' . (int) $pl['id'], array('class' => 'tx-inline')) . '<input type="hidden" name="action" value="' . $action . '"><button class="btn ' . $class . ' btn-sm">' . $label . '</button>' . form_close();
};
$num = function ($v) { return $v === null || $v === '' ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); };
$course = null;
foreach ($courses as $c) {
    if ((int) $c['id'] === (int) $pl['course_id']) {
        $course = $c;
    }
}
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-industry"></i> <?php echo $e(strtoupper($pl['lastname']) . ', ' . trim($pl['firstname'] . ' ' . $pl['middlename'])); ?></h1>
            <p><a href="<?php echo site_url('tertiary/placements'); ?>"><i class="fa fa-arrow-left"></i> Industrial Training</a> · <?php echo $e($pl['admission_no'] . ' · ' . Tx_training::KINDS[$pl['kind']] . ' · ' . $pl['session']); ?></p></div>
            <div><span class="tx-pill <?php echo in_array($pl['status'], array('active', 'completed'), true) ? 'on' : ($pl['status'] === 'rejected' ? 'off' : ''); ?>" style="font-size:13px"><?php echo $e(Tx_training::PLACEMENT_STATUSES[$pl['status']]); ?></span></div></div>
        <div class="tx-grid-2" style="grid-template-columns:minmax(0,3fr) minmax(300px,2fr);align-items:start">
            <div>
                <div class="tx-card" style="margin-bottom:14px"><div class="tx-card-body">
                    <p><b><?php echo $e($pl['company']); ?></b><br><?php echo $e($pl['address'] . ($pl['state'] ? ', ' . $pl['state'] : '')); ?></p>
                    <p>Industry supervisor: <b><?php echo $e($pl['industry_supervisor']); ?></b> <?php echo $e(trim($pl['industry_phone'] . ' · ' . $pl['industry_email'], ' ·')); ?></p>
                    <p class="tx-muted" style="margin:0"><?php echo $pl['starts'] ? $e(date('j M Y', strtotime($pl['starts'])) . ' to ' . ($pl['ends'] ? date('j M Y', strtotime($pl['ends'])) : '…')) : 'Dates not given'; ?></p>
                    <?php if (in_array($pl['status'], array('active', 'completed'), true)) { ?>
                        <div class="alert alert-info" style="margin:12px 0 0">Send this private link to the industry supervisor: they sign the logbook there without an account.<br><input class="form-control input-sm" style="margin-top:6px" readonly value="<?php echo $e($link); ?>" onclick="this.select()" aria-label="Industry supervisor link"></div>
                    <?php } ?>
                </div></div>
                <div class="tx-card"><div class="tx-card-head"><h3>Logbook (<?php echo count($weeks); ?> week<?php echo count($weeks) === 1 ? '' : 's'; ?>)</h3></div>
                    <?php if (!$weeks) { ?><p class="tx-pad tx-muted">The student fills the logbook week by week in the portal.</p><?php } ?>
                    <?php foreach ($weeks as $w) { ?>
                        <div style="padding:12px 16px;border-top:1px solid #eef1f5">
                            <b>Week <?php echo (int) $w['week_no']; ?></b> <span class="tx-muted"><?php echo $w['week_start'] ? $e(date('j M Y', strtotime($w['week_start']))) : ''; ?></span>
                            <div style="white-space:pre-wrap;margin:4px 0"><?php echo $e($w['activities']); ?></div>
                            <?php if ($w['skills']) { ?><div class="tx-muted">Skills: <?php echo $e($w['skills']); ?></div><?php } ?>
                            <div style="margin-top:6px;font-size:12.5px">
                                Industry: <?php echo $w['industry_ok_at'] ? '<span class="tx-pill on">signed</span> ' . $e($w['industry_comment']) : '<span class="tx-pill">not yet</span>'; ?> ·
                                School: <?php echo $w['school_ok_at'] ? '<span class="tx-pill on">signed</span> ' . $e($w['school_comment']) : '<span class="tx-pill">not yet</span>'; ?>
                            </div>
                            <?php if (!$w['school_ok_at'] && $pl['status'] === 'active') { echo form_open('tertiary/placements/act/' . (int) $pl['id'], array('style' => 'display:flex;gap:6px;margin-top:6px;max-width:520px')); ?>
                                <input type="hidden" name="action" value="sign"><input type="hidden" name="week_id" value="<?php echo (int) $w['id']; ?>">
                                <input name="comment" class="form-control input-sm" maxlength="255" placeholder="Comment (optional)" aria-label="Comment"><button class="btn btn-default btn-sm">Sign as school supervisor</button>
                            <?php echo form_close(); } ?>
                        </div>
                    <?php } ?>
                </div>
            </div>
            <div>
                <?php if ($all) { ?>
                <div class="tx-card" style="margin-bottom:14px"><div class="tx-card-body">
                    <?php if ($pl['status'] === 'pending') { ?><p><?php echo $act('approve', 'Approve the placement', 'btn-primary'); ?> <?php echo $act('reject', 'Not approved'); ?></p><?php } ?>
                    <?php if ($pl['status'] === 'active') { ?><p><?php echo $act('complete', 'Mark completed'); ?></p><?php } ?>
                    <?php echo form_open('tertiary/placements/act/' . (int) $pl['id']); ?><input type="hidden" name="action" value="assign">
                        <div class="form-group"><label for="plS">School supervisor</label><select id="plS" name="staff_id" class="form-control"><option value="">Choose…</option><?php foreach ($staff as $id => $name) { ?><option value="<?php echo (int) $id; ?>"<?php echo (int) $id === (int) $pl['staff_id'] ? ' selected' : ''; ?>><?php echo $e($name); ?></option><?php } ?></select></div>
                        <div class="form-group"><label for="plC">Course (its scores)</label><select id="plC" name="course_id" class="form-control"><option value="">Choose…</option><?php foreach ($courses as $c) { ?><option value="<?php echo (int) $c['id']; ?>"<?php echo (int) $c['id'] === (int) $pl['course_id'] ? ' selected' : ''; ?>><?php echo $e($c['code'] . ' · ' . $c['title']); ?></option><?php } ?></select></div>
                        <button class="btn btn-default btn-block">Save</button>
                    <?php echo form_close(); ?>
                </div></div>
                <?php } ?>
                <div class="tx-card"><div class="tx-card-head"><h3>Assessment</h3></div>
                    <?php echo form_open('tertiary/placements/act/' . (int) $pl['id'], array('class' => 'tx-card-body')); ?><input type="hidden" name="action" value="assess">
                        <div class="row">
                            <div class="col-xs-6 form-group"><label for="plA">Supervisors' assessment (CA<?php echo $course ? ', of ' . (int) $course['ca_max'] : ''; ?>)</label><input id="plA" name="ca_score" class="form-control" value="<?php echo $e($num($pl['ca_score'])); ?>"></div>
                            <div class="col-xs-6 form-group"><label for="plE">Report and defence (exam<?php echo $course ? ', of ' . (int) $course['exam_max'] : ''; ?>)</label><input id="plE" name="exam_score" class="form-control" value="<?php echo $e($num($pl['exam_score'])); ?>"></div>
                        </div>
                        <button class="btn btn-default">Save</button>
                        <?php if ($pl['course_id']) { ?><button class="btn btn-primary" name="send" value="1">Save and send to <?php echo $e($pl['course_code']); ?> scores</button><?php } else { ?><p class="tx-muted" style="margin:6px 0 0">Choose the course to send the scores to Results.</p><?php } ?>
                    <?php echo form_close(); ?></div>
            </div>
        </div>
    </section>
</div>
