<?php
/* One applicant (tertiary/Admissions::view): details, screening, offer, acceptance, clearance, enrolment. */
$e = function ($v) { return html_escape((string) $v); };
$subjects = json_decode((string) $app['utme_subjects'], true) ?: array();
$olevel = json_decode((string) $app['olevel'], true) ?: array();
$de = json_decode((string) $app['de_qualification'], true);
$num = function ($v) { return $v === null || $v === '' ? '—' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); };
$act = function ($action, $label, $class = 'btn-default', $extra = '') use ($app, $e) {
    return form_open('tertiary/admissions/act/' . (int) $app['id'], array('class' => 'tx-inline')) . '<input type="hidden" name="action" value="' . $action . '">' . $extra
        . '<button class="btn ' . $class . ' btn-sm">' . $label . '</button>' . form_close();
};
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div><h1><i class="fa fa-user"></i> <?php echo $e(strtoupper($app['lastname']) . ', ' . trim($app['firstname'] . ' ' . $app['middlename'])); ?></h1>
                <p><a href="<?php echo site_url('tertiary/admissions'); ?>"><i class="fa fa-arrow-left"></i> Admissions</a> · <?php echo $e($app['reference_no'] . ' · JAMB ' . $app['jamb_no'] . ' · ' . ($app['entry_mode'] === 'direct_entry' ? 'Direct entry' : 'UTME')); ?></p></div>
            <div><span class="tx-pill on" style="font-size:13px"><?php echo $e($statuses[$app['status']]); ?></span></div>
        </div>
        <div class="tx-grid-2" style="grid-template-columns:minmax(0,3fr) minmax(300px,2fr);align-items:start">
            <div>
                <div class="tx-card" style="margin-bottom:14px"><div class="tx-card-body">
                    <div class="row">
                        <div class="col-sm-6"><p><b>First choice:</b> <?php echo $e($app['first_choice'] ?: '—'); ?><br><b>Second choice:</b> <?php echo $e($app['second_choice'] ?: '—'); ?></p></div>
                        <div class="col-sm-6"><p><b>UTME:</b> <?php echo $app['utme_score'] !== null ? (int) $app['utme_score'] : '—'; ?> · <b>Post-UTME:</b> <?php echo $e($num($app['post_utme_score'])); ?> · <b>Aggregate:</b> <?php echo $e($num($app['aggregate'])); ?><br>
                            <b>O'Level:</b> <span class="tx-pill <?php echo $app['olevel_ok'] ? 'on' : 'off'; ?>"><?php echo $app['olevel_ok'] ? 'meets the requirement' : 'short'; ?></span> <span class="tx-muted"><?php echo $e($app['olevel_note']); ?></span></p></div>
                    </div>
                    <p class="tx-muted" style="margin:0"><?php echo $e(trim($app['gender'] . ' · ' . $app['mobileno'] . ' · ' . $app['email'] . ' · ' . $app['state'], ' ·')); ?></p>
                </div></div>
                <?php if ($subjects) { ?>
                    <div class="tx-card" style="margin-bottom:14px"><div class="tx-card-head"><h3>UTME subjects</h3></div>
                        <table class="table tx-table"><tbody><?php foreach ($subjects as $s) { ?><tr><td><?php echo $e($s['subject']); ?></td><td><?php echo $s['score'] !== null ? (int) $s['score'] : ''; ?></td></tr><?php } ?></tbody></table></div>
                <?php } ?>
                <?php foreach ($olevel as $i => $sit) { ?>
                    <div class="tx-card" style="margin-bottom:14px"><div class="tx-card-head"><h3>O'Level, sitting <?php echo $i + 1; ?>: <?php echo $e(($sit['exam'] ?? '') . ' ' . ($sit['year'] ?: '') . ' · ' . ($sit['number'] ?? '')); ?></h3></div>
                        <table class="table tx-table"><tbody><?php foreach ((array) $sit['results'] as $r) { ?><tr><td><?php echo $e($r['subject']); ?></td><td><b<?php echo in_array($r['grade'], Tx_admissions::CREDITS, true) ? '' : ' style="color:#b91c1c"'; ?>><?php echo $e($r['grade']); ?></b></td></tr><?php } ?></tbody></table></div>
                <?php } ?>
                <?php if ($de) { ?>
                    <div class="tx-card"><div class="tx-card-head"><h3>Direct entry qualification</h3></div><div class="tx-card-body"><?php echo $e(($de['type'] ?? '') . ' · ' . ($de['institution'] ?? '') . ' · ' . ($de['grade'] ?? '') . ' · ' . ($de['year'] ?: '')); ?></div></div>
                <?php } ?>
            </div>
            <div>
                <div class="tx-card"><div class="tx-card-body">
                    <?php if ($app['offered_programme']) { ?><p><b>Offered:</b> <?php echo $e($app['offered_programme'] . ', ' . $app['offered_level']); ?><?php echo $app['decision_note'] ? '<br><span class="tx-muted">' . $e($app['decision_note']) . '</span>' : ''; ?></p><?php } ?>
                    <?php if ($can_edit && in_array($app['status'], array('applied', 'rejected', 'declined', 'offered'), true)) { ?>
                        <?php echo form_open('tertiary/admissions/act/' . (int) $app['id']); ?><input type="hidden" name="action" value="offer">
                            <label for="avProg"><?php echo $app['status'] === 'offered' ? 'Change the offer' : 'Offer admission into'; ?></label>
                            <select id="avProg" name="programme_id" class="form-control"><?php foreach ($programmes as $p) { ?><option value="<?php echo (int) $p['id']; ?>"<?php echo (int) $p['id'] === (int) ($app['offered_programme_id'] ?: $app['first_choice_id']) ? ' selected' : ''; ?>><?php echo $e($p['name'] . ((float) $p['admission_cutoff'] > 0 ? ' (cut-off ' . $num($p['admission_cutoff']) . ')' : '')); ?></option><?php } ?></select>
                            <input name="note" class="form-control" style="margin-top:6px" maxlength="255" placeholder="Note (optional)">
                            <button class="btn btn-primary btn-block" style="margin-top:6px"><i class="fa fa-check"></i> Offer admission</button>
                        <?php echo form_close(); ?>
                        <div style="margin-top:8px"><?php echo $act('reject', 'Not offered'); ?> <?php if ($app['status'] === 'offered') { echo $act('decline', 'Applicant declined'); } ?></div>
                    <?php } ?>
                    <?php if ($can_edit && $app['status'] === 'offered') { ?>
                        <hr><?php echo form_open('tertiary/admissions/act/' . (int) $app['id']); ?><input type="hidden" name="action" value="acceptance">
                            <label>Acceptance fee paid</label>
                            <div style="display:flex;gap:6px"><input name="amount" class="form-control" value="<?php echo $e($fee ?: ''); ?>" placeholder="Amount" aria-label="Amount"><input name="ref" class="form-control" placeholder="Receipt / reference" aria-label="Reference"></div>
                            <button class="btn btn-default btn-block" style="margin-top:6px">Record the acceptance fee</button>
                        <?php echo form_close(); ?>
                    <?php } ?>
                    <?php if ($app['acceptance_paid_at']) { ?><p class="tx-muted">Acceptance fee <?php echo $e(number_format((float) $app['acceptance_amount'], 2) . ' · ' . $app['acceptance_ref'] . ' · ' . date('j M Y', strtotime($app['acceptance_paid_at']))); ?></p><?php } ?>
                    <?php if (in_array($app['status'], array('accepted', 'cleared', 'enrolled'), true)) { ?>
                        <hr><b>Clearance</b>
                        <?php echo form_open('tertiary/admissions/act/' . (int) $app['id']); ?><input type="hidden" name="action" value="clearance">
                            <?php foreach ($items as $item) { ?><div class="checkbox" style="margin:4px 0"><label><input type="checkbox" name="items[]" value="<?php echo $e($item); ?>"<?php echo isset($cleared[$item]) ? ' checked' : ''; ?><?php echo !$can_edit || $app['status'] === 'enrolled' ? ' disabled' : ''; ?>> <?php echo $e($item); ?></label></div><?php } ?>
                            <?php if ($can_edit && $app['status'] !== 'enrolled') { ?><button class="btn btn-default btn-block">Save clearance</button><?php } ?>
                        <?php echo form_close(); ?>
                    <?php } ?>
                    <?php if ($app['status'] === 'cleared' && $can_add) { ?>
                        <hr><?php echo form_open('tertiary/admissions/act/' . (int) $app['id'], array('onsubmit' => "return confirm('Enrol this applicant as a student?')")); ?><input type="hidden" name="action" value="enrol">
                            <button class="btn btn-success btn-block"><i class="fa fa-graduation-cap"></i> Enrol and give a matric number</button><?php echo form_close(); ?>
                    <?php } ?>
                    <?php if ($app['status'] === 'enrolled') { ?><div class="alert alert-success" style="margin:10px 0 0">Enrolled · matric number <b><?php echo $e($app['matric']); ?></b> · <a href="<?php echo site_url('student/view/' . (int) $app['student_id']); ?>">student profile</a> · <a href="<?php echo site_url('tertiary/onboarding/view/' . (int) $app['student_id']); ?>">freshers registration</a></div><?php } ?>
                    <?php if (in_array($app['status'], array('offered', 'accepted', 'cleared', 'enrolled'), true)) { ?><p style="margin-top:10px"><a href="<?php echo site_url('welcome/admission_letter/' . $app['reference_no']); ?>" target="_blank" rel="noopener"><i class="fa fa-file-text-o"></i> Admission letter</a></p><?php } ?>
                    <?php if ($can_edit && in_array($app['status'], array('rejected', 'declined', 'offered'), true)) { ?><div><?php echo $act('reopen', 'Back to applied', 'btn-link'); ?></div><?php } ?>
                </div></div>
            </div>
        </div>
    </section>
</div>
