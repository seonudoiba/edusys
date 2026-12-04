<?php
/* Transcripts (tertiary/Transcripts). */
$e = function ($v) { return html_escape((string) $v); };
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-file-text-o"></i> Transcripts</h1>
            <p>Print a student's statement of result, or issue an official transcript with a QR code that anyone can check.</p></div></div>
        <form method="get" class="tx-filter">
            <input type="search" name="q" class="form-control" style="min-width:280px" placeholder="Name or <?php echo $e(strtolower(Institution::term('matric_no'))); ?>" value="<?php echo $e($q); ?>" aria-label="Find a student" autofocus>
            <button class="btn btn-primary"><i class="fa fa-search"></i> Find</button>
        </form>
        <?php if ($q !== '') { ?>
            <div class="tx-card" style="margin-bottom:16px">
                <table class="table tx-table">
                    <thead><tr><th><?php echo $e(Institution::term('matric_no')); ?></th><th>Name</th><th>Programme</th><th>Level</th><th>CGPA</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($students as $s) { ?>
                        <tr><td><span class="tx-code"><?php echo $e($s['admission_no']); ?></span></td>
                            <td><b><?php echo $e(strtoupper($s['lastname']) . ', ' . trim($s['firstname'] . ' ' . $s['middlename'])); ?></b><?php if ($s['status'] !== 'active') { ?> <span class="tx-pill"><?php echo $e($s['status']); ?></span><?php } ?></td>
                            <td><?php echo $e($s['programme']); ?></td><td><?php echo $e($s['level']); ?></td><td><?php echo $s['cgpa'] !== null ? number_format((float) $s['cgpa'], 2) : '—'; ?></td>
                            <td class="text-right"><div class="tx-row-actions" style="justify-content:flex-end">
                                <a class="btn btn-default btn-xs" href="<?php echo site_url('tertiary/transcripts/statement/' . (int) $s['id']); ?>" target="_blank" rel="noopener"><i class="fa fa-print"></i> Statement of result</a>
                                <?php if ($can_add && $s['cgpa'] !== null) { ?><?php echo form_open('tertiary/transcripts/issue', array('class' => 'tx-inline', 'target' => '_blank', 'style' => 'display:inline-flex;gap:4px')); ?>
                                    <input type="hidden" name="student_id" value="<?php echo (int) $s['id']; ?>"><input name="purpose" class="form-control input-sm" placeholder="Purpose / sent to (optional)" style="width:190px" aria-label="Purpose">
                                    <button class="btn btn-primary btn-xs"><i class="fa fa-certificate"></i> Issue transcript</button><?php echo form_close(); ?><?php } ?>
                            </div></td></tr>
                    <?php } ?>
                    <?php if (!$students) { ?><tr><td colspan="6" class="tx-muted">No student matches.</td></tr><?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
        <div class="tx-card" style="margin-bottom:16px">
            <div class="tx-card-head"><h3>Requests from students</h3>
                <form method="get" class="tx-filter" style="margin:0"><select name="requests" class="form-control input-sm" onchange="this.form.submit()" aria-label="Requests"><option value="open"<?php echo $rstatus === 'open' ? ' selected' : ''; ?>>Open</option><option value="all"<?php echo $rstatus === 'all' ? ' selected' : ''; ?>>All</option><?php foreach (Tx_transcript_requests::STATUSES as $k => $label) { ?><option value="<?php echo $e($k); ?>"<?php echo $rstatus === $k ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?></select></form></div>
            <table class="table tx-table">
                <thead><tr><th>Student</th><th>For</th><th>Delivery</th><th>Fee</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($requests as $r) { $act = function ($a, $label, $cls = 'btn-default', $note = '') use ($r, $e) {
                        return form_open('tertiary/transcripts/request/' . (int) $r['id'], array('class' => 'tx-inline', 'style' => 'display:inline-flex;gap:4px')) . '<input type="hidden" name="action" value="' . $a . '">'
                            . ($note !== '' ? '<input name="note" class="form-control input-sm" style="width:170px" placeholder="' . $e($note) . '" aria-label="' . $e($note) . '"' . ($a === 'reject' ? ' required' : '') . '>' : '')
                            . '<button class="btn ' . $cls . ' btn-xs">' . $label . '</button>' . form_close(); }; ?>
                    <tr><td><b><?php echo $e(strtoupper($r['lastname']) . ', ' . trim($r['firstname'] . ' ' . $r['middlename'])); ?></b><div class="tx-muted"><?php echo $e($r['admission_no'] . ' · ' . date('j M Y', strtotime($r['created_at']))); ?></div></td>
                        <td><?php echo $r['kind'] === 'student_copy' ? 'Student copy' : $e($r['recipient']); ?><div class="tx-muted"><?php echo $e(trim(($r['purpose'] ?: '') . ' · ' . (int) $r['copies'] . ' cop' . ((int) $r['copies'] === 1 ? 'y' : 'ies'), ' ·')); ?></div></td>
                        <td><?php echo $e(Tx_transcript_requests::DELIVERY[$r['delivery']]); ?><div class="tx-muted"><?php echo $e($r['delivery'] === 'email' ? $r['email'] : ($r['delivery'] === 'courier' ? $r['address'] : '')); ?></div></td>
                        <td><?php echo (float) $r['fee'] > 0 ? $e(number_format((float) $r['fee'], 2)) : 'Free'; ?><div class="tx-muted"><?php echo $e($r['payment_ref'] ? 'Ref ' . $r['payment_ref'] : ''); ?><?php echo $r['paid_at'] ? ' · confirmed' : ''; ?></div></td>
                        <td><span class="tx-pill <?php echo in_array($r['status'], array('ready', 'sent', 'collected'), true) ? 'on' : ($r['status'] === 'rejected' ? 'off' : ''); ?>"><?php echo $e(Tx_transcript_requests::STATUSES[$r['status']]); ?></span>
                            <?php if ($r['note']) { ?><div class="tx-muted"><?php echo $e($r['note']); ?></div><?php } ?><?php if ($r['transcript_code']) { ?><div><a href="<?php echo site_url('tertiary/transcripts/transcript/' . $r['transcript_code']); ?>" target="_blank" rel="noopener"><?php echo $e($r['transcript_code']); ?></a></div><?php } ?></td>
                        <td class="text-right"><?php if ($can_add) { ?><div class="tx-row-actions" style="justify-content:flex-end;flex-wrap:wrap">
                            <?php if ($r['status'] === 'awaiting_payment') { echo $act('paid', 'Confirm payment', 'btn-primary', 'Receipt / reference'); } ?>
                            <?php if ($r['status'] === 'submitted') { echo $act('processing', 'Take up'); } ?>
                            <?php if (in_array($r['status'], array('submitted', 'processing'), true)) { echo $act('issue', 'Issue transcript', 'btn-primary'); } ?>
                            <?php if ($r['status'] === 'ready') { echo $r['kind'] === 'student_copy' || $r['delivery'] === 'pickup' ? $act('collected', 'Collected', 'btn-success', 'Collected by') : $act('sent', 'Sent', 'btn-success', $r['delivery'] === 'email' ? 'Email sent to' : 'Courier / tracking no'); } ?>
                            <?php if (in_array($r['status'], Tx_transcript_requests::OPEN, true)) { echo $act('reject', 'Reject', 'btn-link', 'Reason'); } ?>
                        </div><?php } ?></td></tr>
                <?php } ?>
                <?php if (!$requests) { ?><tr><td colspan="6" class="tx-muted">No requests<?php echo $rstatus === 'open' ? ' waiting' : ''; ?>. Students ask from My Results in the portal.</td></tr><?php } ?>
                </tbody>
            </table>
            <?php if ($can_add) { echo form_open('tertiary/transcripts/settings', array('class' => 'tx-pad', 'style' => 'display:flex;gap:6px;align-items:center;flex-wrap:wrap')); ?>
                <label for="trFee" style="margin:0">Fee per copy</label><input id="trFee" name="tr_fee" class="form-control input-sm" style="width:120px" value="<?php echo $e($fee); ?>"><button class="btn btn-default btn-sm">Save</button><span class="tx-muted">0 = free. Students pay, then give the reference; you confirm it here.</span>
            <?php echo form_close(); } ?>
        </div>
        <div class="tx-card">
            <div class="tx-card-head"><h3>Issued transcripts</h3></div>
            <table class="table tx-table">
                <thead><tr><th>Code</th><th>Student</th><th>CGPA</th><th>Class</th><th>Purpose</th><th>Issued</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($issued as $t) { ?>
                    <tr><td><span class="tx-code"><?php echo $e($t['code']); ?></span><?php if ($t['revoked']) { ?> <span class="tx-pill off">revoked</span><?php } ?></td>
                        <td><?php echo $e($t['admission_no'] . ' ' . strtoupper($t['lastname']) . ', ' . $t['firstname']); ?></td>
                        <td><?php echo number_format((float) $t['cgpa'], 2); ?></td><td><?php echo $e($t['class_name']); ?></td><td class="tx-muted"><?php echo $e($t['purpose']); ?></td>
                        <td class="tx-muted"><?php echo $e(date('j M Y', strtotime($t['created_at'])) . ' · ' . trim($t['staff_name'] . ' ' . $t['staff_surname'])); ?></td>
                        <td class="text-right"><div class="tx-row-actions" style="justify-content:flex-end">
                            <a class="btn btn-default btn-xs" href="<?php echo site_url('tertiary/transcripts/transcript/' . $t['code']); ?>" target="_blank" rel="noopener">Open</a>
                            <?php if ($can_delete && !$t['revoked']) { ?><?php echo form_open('tertiary/transcripts/revoke/' . (int) $t['id'], array('class' => 'tx-inline', 'onsubmit' => "return confirm('Revoke this transcript? Its QR page will say it is not valid.')")); ?><button class="btn btn-link btn-xs text-danger">Revoke</button><?php echo form_close(); ?><?php } ?>
                        </div></td></tr>
                <?php } ?>
                <?php if (!$issued) { ?><tr><td colspan="7" class="tx-muted">None issued yet.</td></tr><?php } ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
