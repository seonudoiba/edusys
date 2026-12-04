<?php
/* A result complaint (tertiary/Complaints::view). */
$e = function ($v) { return html_escape((string) $v); };
$n = function ($v) { return $v === null ? '—' : rtrim(rtrim((string) $v, '0'), '.'); };
$open = in_array($x['status'], Tx_complaints::OPEN, true);
$paid = in_array($x['status'], array('submitted', 'remarking'), true);
$form = function ($action) use ($x) { return form_open('tertiary/complaints/act/' . (int) $x['id']) . '<input type="hidden" name="action" value="' . $action . '">'; };
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-flag-o"></i> <?php echo $e($x['code']); ?> complaint</h1>
            <p><a href="<?php echo site_url('tertiary/complaints'); ?>"><i class="fa fa-arrow-left"></i> Result Complaints</a> · <?php echo $e(strtoupper($x['lastname']) . ', ' . trim($x['firstname'] . ' ' . $x['middlename']) . ' · ' . $x['admission_no'] . ' · ' . $x['session'] . ' ' . $x['semester']); ?></p></div>
            <div><span class="tx-pill <?php echo $x['status'] === 'changed' ? 'on' : ($x['status'] === 'rejected' ? 'off' : ''); ?>" style="font-size:13px"><?php echo $e(Tx_complaints::STATUSES[$x['status']]); ?></span></div></div>
        <div class="tx-grid-2" style="grid-template-columns:minmax(0,3fr) minmax(300px,2fr);align-items:start">
            <div class="tx-card"><div class="tx-card-body">
                <p><b>Grade complained about:</b> CA <?php echo $e($n($x['before_ca'])); ?> + exam <?php echo $e($n($x['before_exam'])); ?> = <b><?php echo $e($n($x['before_total']) . ' ' . $x['before_letter']); ?></b> (<?php echo $e($x['code'] . ' · ' . $x['title']); ?>)</p>
                <p><b>Reason:</b></p><p style="white-space:pre-wrap"><?php echo $e($x['reason']); ?></p>
                <p class="tx-muted">Fee: <?php echo (float) $x['fee'] > 0 ? $e(number_format((float) $x['fee'], 2)) : 'free'; ?><?php echo $x['payment_ref'] ? ' · reference ' . $e($x['payment_ref']) : ''; ?><?php echo $x['paid_at'] ? ' · confirmed ' . $e(date('j M Y', strtotime($x['paid_at']))) : ''; ?>
                    <?php echo $x['remarker_name'] ? ' · remarker: ' . $e(trim($x['remarker_name'] . ' ' . $x['remarker_surname'])) : ''; ?></p>
                <?php if (!$open) { ?><div class="alert alert-<?php echo $x['status'] === 'changed' ? 'success' : 'info'; ?>" style="margin:0">
                    <?php if ($x['status'] === 'changed') { ?>Changed to CA <?php echo $e($n($x['after_ca'])); ?> + exam <?php echo $e($n($x['after_exam'])); ?> = <b><?php echo $e($n($x['after_total']) . ' ' . $x['after_letter']); ?></b>.<br><?php } ?>
                    <?php echo $e($x['response']); ?></div><?php } ?>
            </div></div>
            <div>
                <?php if ($can_edit && $open) { ?>
                <div class="tx-card"><div class="tx-card-body">
                    <?php if ($x['status'] === 'awaiting_payment') { echo $form('paid'); ?><label>Payment</label><div style="display:flex;gap:6px"><input name="note" class="form-control" placeholder="Receipt / reference" value="<?php echo $e($x['payment_ref']); ?>" aria-label="Receipt"><button class="btn btn-primary">Confirm payment</button></div><?php echo form_close(); } ?>
                    <?php if ($paid) { echo $form('remark'); ?><label for="cpR">Remarker</label><div style="display:flex;gap:6px"><select id="cpR" name="remarker_id" class="form-control"><option value="">Choose…</option><?php foreach ($staff as $id => $name) { ?><option value="<?php echo (int) $id; ?>"<?php echo (int) $id === (int) $x['remarker_id'] ? ' selected' : ''; ?>><?php echo $e($name); ?></option><?php } ?></select><button class="btn btn-default">Save</button></div><?php echo form_close(); ?>
                        <hr><?php echo $form('change'); ?><label>Remarked score</label>
                            <div style="display:flex;gap:6px"><input name="ca" class="form-control" placeholder="CA of <?php echo (int) $x['ca_max']; ?>" value="<?php echo $e($n($x['before_ca'])); ?>" aria-label="CA"><input name="exam" class="form-control" placeholder="Exam of <?php echo (int) $x['exam_max']; ?>" value="<?php echo $e($n($x['before_exam'])); ?>" aria-label="Exam"></div>
                            <textarea name="response" class="form-control" rows="2" style="margin-top:6px" maxlength="500" placeholder="Response to the student" aria-label="Response"></textarea>
                            <button class="btn btn-success btn-block" style="margin-top:6px"<?php echo $may_change ? '' : ' disabled title="Needs the Senate / Academic Board approval rights"'; ?>>Change the score</button>
                            <?php if (!$may_change) { ?><p class="tx-muted" style="margin:4px 0 0">Changing a published score needs the Results approval (Senate / Academic Board) rights.</p><?php } ?>
                        <?php echo form_close(); ?>
                        <hr><?php echo $form('unchanged'); ?><textarea name="response" class="form-control" rows="2" maxlength="500" placeholder="Response to the student" aria-label="Response" required></textarea><button class="btn btn-default btn-block" style="margin-top:6px">Close: score unchanged</button><?php echo form_close(); ?>
                    <?php } ?>
                    <hr><?php echo $form('reject'); ?><textarea name="response" class="form-control" rows="2" maxlength="500" placeholder="Why it is not considered" aria-label="Reason" required></textarea><button class="btn btn-link" style="color:#b91c1c;padding-left:0">Not considered</button><?php echo form_close(); ?>
                </div></div>
                <?php } ?>
            </div>
        </div>
    </section>
</div>
