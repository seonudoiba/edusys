<?php
/* Payments (admin/Fees::payments): transfers to approve, today's takings, online payments, finding a receipt. */
$e = function ($v) { return html_escape((string) $v); };
$money = function ($v) use ($currency_symbol) { return $currency_symbol . amountFormat((float) $v); };
$status = array('paid' => array('Paid', 'paid'), 'pending' => array('Started, not paid', 'owing'), 'failed' => array('Failed', 'overdue'));
?>
<div class="content-wrapper">
    <section class="content-header">
        <h1><i class="fa fa-money"></i> Payments <small><?php echo $e($session_name); ?> session</small></h1>
    </section>
    <section class="content">
        <?php $this->load->view('admin/fees/_nav', array('tab' => $tab)); ?>
        <div class="fw-kpis">
            <div class="fw-kpi teal"><span>Collected today</span><b><?php echo $money($collected_today[1]); ?></b><small><?php echo (int) $collected_today[0]; ?> payment<?php echo (int) $collected_today[0] === 1 ? '' : 's'; ?></small></div>
            <div class="fw-kpi"><span>Last 7 days</span><b><?php echo $money($collected_week[1]); ?></b><small><?php echo (int) $collected_week[0]; ?> payments</small></div>
            <div class="fw-kpi <?php echo $pending_transfers[0] ? 'gold' : ''; ?>"><span>Transfers to approve</span><b><?php echo (int) $pending_transfers[0]; ?></b><small><?php echo $money($pending_transfers[1]); ?></small></div>
        </div>
        <div class="fw-cards">
            <div class="fw-card">
                <h4><i class="fa fa-university"></i> Bank transfers to approve</h4>
                <p>Parents who paid into the school's account and sent the slip from the portal. Approve to record the payment, or reject with a reason.</p>
                <?php if ($this->rbac->hasPrivilege('offline_bank_payments', 'can_view')) { ?><a class="btn btn-<?php echo $pending_transfers[0] ? 'primary' : 'default'; ?> btn-sm" href="<?php echo site_url('admin/offlinepayment'); ?>"><?php echo $pending_transfers[0] ? 'Review ' . (int) $pending_transfers[0] . ' transfer' . ($pending_transfers[0] === 1 ? '' : 's') : 'Open transfers'; ?></a><?php } ?>
            </div>
            <div class="fw-card">
                <h4><i class="fa fa-calculator"></i> End-of-day takings</h4>
                <p>One day's payments by collector and by method (cash, POS, transfer, online), to count the cash and print.</p>
                <a class="btn btn-default btn-sm" href="<?php echo site_url('admin/fees/takings'); ?>">Today's takings</a>
            </div>
            <div class="fw-card">
                <h4><i class="fa fa-search"></i> Find a payment or receipt</h4>
                <p>By receipt number or student: see who paid what and when, print the receipt again.</p>
                <?php if ($this->rbac->hasPrivilege('search_fees_payment', 'can_view')) { ?><a class="btn btn-default btn-sm" href="<?php echo site_url('studentfee/searchpayment'); ?>">Find a payment</a><?php } ?>
            </div>
            <div class="fw-card">
                <h4><i class="fa fa-user-plus"></i> Record a payment</h4>
                <p>Money received at the bursary: find the student, then Record payment.</p>
                <a class="btn btn-default btn-sm" href="<?php echo site_url('admin/fees/collections'); ?>">Find a student</a>
            </div>
        </div>
        <h4 style="margin:22px 0 10px">Latest online payments</h4>
        <div class="box box-primary"><div class="box-body table-responsive">
            <?php if (!$online) { ?><p class="fw-muted" style="margin:0">No online payments yet. Parents pay from the portal once a payment method is set up (Settings).</p><?php } else { ?>
            <table class="table fw-table">
                <thead><tr><th>Date</th><th>Student</th><th>Method</th><th>Reference</th><th class="n">Amount</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($online as $o) { $st = $status[$o['status']] ?? array(ucfirst((string) $o['status']), ''); ?>
                    <tr><td><?php echo $e(date('j M Y, H:i', strtotime($o['paid_at'] ?: $o['created_at']))); ?></td>
                        <td><?php echo $o['admission_no'] ? $e(trim($o['firstname'] . ' ' . $o['lastname']) . ' (' . $o['admission_no'] . ')') : '<span class="fw-muted">Admission form</span>'; ?></td>
                        <td><?php echo $e(ucfirst((string) $o['gateway'])); ?></td><td><code><?php echo $e($o['reference']); ?></code></td>
                        <td class="n"><?php echo $money($o['amount']); ?></td><td><span class="fw-tag <?php echo $st[1]; ?>"><?php echo $e($st[0]); ?></span></td></tr>
                <?php } ?>
                </tbody>
            </table>
            <?php } ?>
        </div></div>
    </section>
</div>
