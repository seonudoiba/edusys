<?php
/* Result complaints in the portal (user/Complaints). */
$e = function ($v) { return html_escape((string) $v); };
$n = function ($v) { return $v === null ? '—' : rtrim(rtrim((string) $v, '0'), '.'); };
$pill = array('changed' => 'on', 'rejected' => 'off');
?>
<style>
.rc-wrap{max-width:960px}
.rc-wrap h1{margin:0 0 6px;font-size:22px;font-weight:700}
.rc-card{background:#fff;border:1px solid #e5e9f0;border-radius:12px;margin-bottom:16px;overflow:hidden}
.rc-card h3{margin:0;padding:11px 16px;font-size:14px;font-weight:700;background:#f8fafc;border-bottom:1px solid #eef1f5}
.rc-body{padding:14px 16px}
.rc-card td,.rc-card th{padding:8px 16px!important}
.rc-pill{display:inline-block;border-radius:99px;padding:1px 9px;font-size:11.5px;font-weight:700;background:#f1f5f9;color:#475569}
.rc-pill.on{background:#dcfce7;color:#166534}.rc-pill.off{background:#fee2e2;color:#991b1b}
</style>
<div class="content-wrapper">
    <section class="content">
        <div class="rc-wrap">
            <h1>Result complaints</h1>
            <p class="text-muted">You can complain about a grade within <?php echo (int) $days; ?> days of its publication<?php echo $fee > 0 ? ' (fee ' . $e(number_format($fee, 2)) . ' per course)' : ''; ?>. <a href="<?php echo site_url('user/results'); ?>">My Results</a></p>
            <?php if ($msg) { ?><div class="alert alert-<?php echo $e($msg[0]); ?>" role="status"><?php echo $e($msg[1]); ?></div><?php } ?>
            <?php if (!$is_parent) { ?>
            <div class="rc-card"><h3>Complain about a grade</h3>
                <?php if (!$eligible) { ?><p class="rc-body text-muted" style="margin:0">No grade can be complained about now: none was published in the last <?php echo (int) $days; ?> days, or you complained already.</p><?php } else { ?>
                <?php echo form_open('user/complaints/create', array('class' => 'rc-body')); ?>
                    <div class="form-group" style="max-width:520px"><label for="rcC">Course and grade</label><select id="rcC" name="rc_id" class="form-control" required><?php foreach ($eligible as $g) { ?><option value="<?php echo (int) $g['rc_id']; ?>"><?php echo $e($g['code'] . ' · ' . $g['title'] . ' · ' . $n($g['total']) . ' ' . $g['letter'] . ' (' . $g['session'] . ' ' . $g['semester'] . ')'); ?></option><?php } ?></select></div>
                    <div class="form-group"><label for="rcR">Why you think the grade is wrong</label><textarea id="rcR" name="reason" class="form-control" rows="4" maxlength="2000" required placeholder="e.g. I answered five questions but the score counts four"></textarea></div>
                    <button class="btn btn-primary">Send the complaint</button>
                <?php echo form_close(); ?>
                <?php } ?></div>
            <?php } ?>
            <div class="rc-card"><h3>My complaints</h3>
                <?php if (!$rows) { ?><p class="rc-body text-muted" style="margin:0">None.</p><?php } else { ?>
                <table class="table" style="margin:0"><thead><tr><th>Course</th><th>Grade</th><th>Fee</th><th>Status</th></tr></thead><tbody>
                    <?php foreach ($rows as $r) { ?>
                        <tr><td><?php echo $e($r['code']); ?><div class="text-muted"><?php echo $e(date('j M Y', strtotime($r['created_at']))); ?></div></td>
                            <td><?php echo $e($n($r['before_total']) . ' ' . $r['before_letter']); ?><?php if ($r['status'] === 'changed') { ?> → <b><?php echo $e($n($r['after_total']) . ' ' . $r['after_letter']); ?></b><?php } ?></td>
                            <td><?php echo (float) $r['fee'] > 0 ? $e(number_format((float) $r['fee'], 2)) : 'Free'; ?>
                                <?php if ($r['status'] === 'awaiting_payment' && !$is_parent) { echo form_open('user/complaints/reference/' . (int) $r['id'], array('style' => 'display:flex;gap:4px;margin-top:4px')); ?><input name="payment_ref" class="form-control input-sm" style="width:150px" placeholder="Payment reference" value="<?php echo $e($r['payment_ref']); ?>" aria-label="Payment reference" required><button class="btn btn-default btn-sm">Send</button><?php echo form_close(); } ?></td>
                            <td><span class="rc-pill <?php echo $pill[$r['status']] ?? ''; ?>"><?php echo $e(Tx_complaints::STATUSES[$r['status']]); ?></span><?php echo $r['response'] ? '<div class="text-muted">' . $e($r['response']) . '</div>' : ''; ?></td></tr>
                    <?php } ?>
                </tbody></table>
                <?php } ?></div>
        </div>
    </section>
</div>
