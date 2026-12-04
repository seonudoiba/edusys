<?php
/* Transcripts in the portal (user/Mytranscripts). */
$e = function ($v) { return html_escape((string) $v); };
$pill = array('ready' => 'on', 'sent' => 'on', 'collected' => 'on', 'rejected' => 'off');
?>
<style>
.mt-wrap{max-width:960px}
.mt-wrap h1{margin:0 0 12px;font-size:22px;font-weight:700}
.mt-card{background:#fff;border:1px solid #e5e9f0;border-radius:12px;margin-bottom:16px;overflow:hidden}
.mt-card h3{margin:0;padding:11px 16px;font-size:14px;font-weight:700;background:#f8fafc;border-bottom:1px solid #eef1f5}
.mt-body{padding:14px 16px}
.mt-pill{display:inline-block;border-radius:99px;padding:1px 9px;font-size:11.5px;font-weight:700;background:#f1f5f9;color:#475569}
.mt-pill.on{background:#dcfce7;color:#166534}.mt-pill.off{background:#fee2e2;color:#991b1b}
.mt-card td,.mt-card th{padding:8px 16px!important}
</style>
<div class="content-wrapper">
    <section class="content">
        <div class="mt-wrap">
            <h1>Transcripts</h1>
            <?php if ($msg) { ?><div class="alert alert-<?php echo $e($msg[0]); ?>" role="status"><?php echo $e($msg[1]); ?></div><?php } ?>
            <?php if (!$is_parent) { ?>
            <div class="mt-card"><h3>Ask for a transcript</h3>
                <?php echo form_open('user/mytranscripts/request', array('class' => 'mt-body', 'id' => 'mtForm')); ?>
                    <div class="row">
                        <div class="col-sm-6 form-group"><label for="mtK">What you need</label><select id="mtK" name="kind" class="form-control"><?php foreach (Tx_transcript_requests::KINDS as $k => $label) { ?><option value="<?php echo $e($k); ?>"><?php echo $e($label); ?></option><?php } ?></select></div>
                        <div class="col-sm-3 form-group"><label for="mtC">Copies</label><input id="mtC" name="copies" type="number" min="1" max="10" value="1" class="form-control"></div>
                        <div class="col-sm-3 form-group"><label>Fee</label><div class="form-control-static"><?php echo $fee > 0 ? $e(number_format($fee, 2)) . ' a copy' : 'Free'; ?></div></div>
                    </div>
                    <div class="mt-official">
                        <div class="row">
                            <div class="col-sm-6 form-group"><label for="mtR">Institution or organisation</label><input id="mtR" name="recipient" class="form-control" maxlength="150" placeholder="e.g. University of Lagos, School of Postgraduate Studies"></div>
                            <div class="col-sm-6 form-group"><label for="mtD">How it should get there</label><select id="mtD" name="delivery" class="form-control"><?php foreach (Tx_transcript_requests::DELIVERY as $k => $label) { ?><option value="<?php echo $e($k); ?>"><?php echo $e($label); ?></option><?php } ?></select></div>
                        </div>
                        <div class="row">
                            <div class="col-sm-7 form-group"><label for="mtA">Address (courier)</label><input id="mtA" name="address" class="form-control" maxlength="255"></div>
                            <div class="col-sm-5 form-group"><label for="mtE">Email (email delivery)</label><input id="mtE" type="email" name="email" class="form-control" maxlength="120"></div>
                        </div>
                    </div>
                    <div class="form-group"><label for="mtP">Purpose (optional)</label><input id="mtP" name="purpose" class="form-control" maxlength="150" placeholder="e.g. Master's admission, employment"></div>
                    <button class="btn btn-primary">Send the request</button>
                <?php echo form_close(); ?></div>
            <script>
            (function () { var k = document.getElementById('mtK'), o = document.querySelector('.mt-official');
                function show() { o.style.display = k.value === 'official' ? '' : 'none'; } k.addEventListener('change', show); show(); }());
            </script>
            <?php } ?>
            <div class="mt-card"><h3>Requests</h3>
                <?php if (!$rows) { ?><p class="mt-body text-muted" style="margin:0">None yet.</p><?php } else { ?>
                <table class="table" style="margin:0"><thead><tr><th>Date</th><th>For</th><th>Fee</th><th>Status</th></tr></thead><tbody>
                    <?php foreach ($rows as $r) { ?>
                        <tr><td><?php echo $e(date('j M Y', strtotime($r['created_at']))); ?></td>
                            <td><?php echo $r['kind'] === 'student_copy' ? 'Student copy' : $e($r['recipient']); ?><div class="text-muted"><?php echo $e(Tx_transcript_requests::DELIVERY[$r['delivery']] . ' · ' . (int) $r['copies'] . ' cop' . ((int) $r['copies'] === 1 ? 'y' : 'ies')); ?></div></td>
                            <td><?php echo (float) $r['fee'] > 0 ? $e(number_format((float) $r['fee'], 2)) : 'Free'; ?>
                                <?php if ($r['status'] === 'awaiting_payment' && !$is_parent) { echo form_open('user/mytranscripts/reference/' . (int) $r['id'], array('style' => 'display:flex;gap:4px;margin-top:4px')); ?>
                                    <input name="payment_ref" class="form-control input-sm" style="width:160px" maxlength="60" placeholder="Payment reference" value="<?php echo $e($r['payment_ref']); ?>" aria-label="Payment reference" required><button class="btn btn-default btn-sm"><?php echo $r['payment_ref'] ? 'Change' : 'Send'; ?></button>
                                <?php echo form_close(); } elseif ($r['payment_ref']) { ?><div class="text-muted">Ref <?php echo $e($r['payment_ref']); ?></div><?php } ?></td>
                            <td><span class="mt-pill <?php echo $pill[$r['status']] ?? ''; ?>"><?php echo $e(Tx_transcript_requests::STATUSES[$r['status']]); ?></span>
                                <?php if ($r['status'] === 'awaiting_payment' && $r['payment_ref']) { ?><div class="text-muted">Reference sent: the registry is confirming it.</div><?php } ?>
                                <?php if ($r['note']) { ?><div class="text-muted"><?php echo $e($r['note']); ?></div><?php } ?>
                                <?php if ($r['kind'] === 'student_copy' && $r['transcript_code'] && !$r['transcript_revoked'] && in_array($r['status'], array('ready', 'collected'), true)) { ?><div><a href="<?php echo site_url('user/mytranscripts/copy/' . (int) $r['id']); ?>" target="_blank" rel="noopener"><i class="fa fa-file-text-o"></i> Open my copy</a></div><?php } ?></td></tr>
                    <?php } ?>
                </tbody></table>
                <?php } ?>
            </div>
        </div>
    </section>
</div>
