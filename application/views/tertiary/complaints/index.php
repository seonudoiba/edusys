<?php
/* Result Complaints (tertiary/Complaints). */
$e = function ($v) { return html_escape((string) $v); };
$pill = array('changed' => 'on', 'unchanged' => '', 'rejected' => 'off');
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-flag-o"></i> Result Complaints</h1><p>Students complain about a published grade within <?php echo (int) $days; ?> days<?php echo $fee > 0 ? ', fee ' . $e(number_format($fee, 2)) . ' per course' : ''; ?>.</p></div>
            <form method="get" class="tx-filter" style="margin:0"><select name="status" class="form-control" onchange="this.form.submit()" aria-label="Status"><option value="open"<?php echo $status === 'open' ? ' selected' : ''; ?>>Open</option><option value="all"<?php echo $status === 'all' ? ' selected' : ''; ?>>All</option><?php foreach (Tx_complaints::STATUSES as $k => $label) { ?><option value="<?php echo $e($k); ?>"<?php echo $status === $k ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?></select></form></div>
        <?php if (!$rows) { ?><div class="tx-empty"><i class="fa fa-flag-o"></i><b>No complaints<?php echo $status === 'open' ? ' waiting' : ''; ?></b><span>Students complain from My Results in their portal.</span></div><?php } else { ?>
        <div class="tx-card"><table class="table tx-table"><thead><tr><th>Student</th><th>Course</th><th>Grade</th><th>Fee</th><th>Status</th><th></th></tr></thead><tbody>
            <?php foreach ($rows as $r) { ?>
                <tr><td><b><?php echo $e(strtoupper($r['lastname']) . ', ' . $r['firstname']); ?></b><div class="tx-muted"><?php echo $e($r['admission_no'] . ' · ' . date('j M Y', strtotime($r['created_at']))); ?></div></td>
                    <td><span class="tx-code"><?php echo $e($r['code']); ?></span></td>
                    <td><?php echo $e(rtrim(rtrim((string) $r['before_total'], '0'), '.') . ' ' . $r['before_letter']); ?><?php if ($r['status'] === 'changed') { ?> → <b><?php echo $e(rtrim(rtrim((string) $r['after_total'], '0'), '.') . ' ' . $r['after_letter']); ?></b><?php } ?></td>
                    <td><?php echo (float) $r['fee'] > 0 ? $e(number_format((float) $r['fee'], 2)) : 'Free'; ?><?php echo $r['payment_ref'] ? '<div class="tx-muted">Ref ' . $e($r['payment_ref']) . '</div>' : ''; ?></td>
                    <td><span class="tx-pill <?php echo $pill[$r['status']] ?? ''; ?>"><?php echo $e(Tx_complaints::STATUSES[$r['status']]); ?></span></td>
                    <td class="text-right"><a class="btn btn-primary btn-xs" href="<?php echo site_url('tertiary/complaints/view/' . (int) $r['id']); ?>">Open</a></td></tr>
            <?php } ?>
        </tbody></table></div>
        <?php } ?>
        <?php if ($can_edit) { echo form_open('tertiary/complaints/settings', array('class' => 'tx-card tx-pad', 'style' => 'margin-top:16px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;max-width:760px')); ?>
            <label for="cpD" style="margin:0">Days to complain after publishing</label><input id="cpD" name="complaint_days" type="number" min="1" max="365" class="form-control input-sm" style="width:90px" value="<?php echo (int) $days; ?>">
            <label for="cpF" style="margin:0">Fee per course</label><input id="cpF" name="complaint_fee" class="form-control input-sm" style="width:110px" value="<?php echo $e($fee); ?>">
            <button class="btn btn-default btn-sm">Save</button>
        <?php echo form_close(); } ?>
    </section>
</div>
