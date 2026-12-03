<?php
/* Students not registered this semester (tertiary/Registrations::unregistered). */
$e = function ($v) { return html_escape((string) $v); };
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <div class="tx-head"><div><h1><i class="fa fa-user-times"></i> Not registered</h1>
            <p><a href="<?php echo site_url('tertiary/registrations' . ($sem ? '?semester=' . (int) $sem['id'] : '')); ?>"><i class="fa fa-arrow-left"></i> Course Registrations</a>
            <?php if ($sem) { ?> · <?php echo $e($sem['name'] . ', ' . $sem['session']); ?>: active students who have not submitted a registration.<?php } ?></p></div>
            <div class="tx-actions"><button type="button" class="btn btn-default" onclick="window.print()"><i class="fa fa-print"></i> Print</button></div></div>
        <?php if (!$rows) { ?>
            <div class="tx-empty"><i class="fa fa-check-circle"></i><b>Everyone has registered</b></div>
        <?php } else { ?>
            <div class="tx-card">
                <table class="table tx-table">
                    <thead><tr><th>#</th><th><?php echo $e(Institution::term('matric_no')); ?></th><th>Name</th><th>Programme</th><th>Level</th><th>Phone</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $i => $r) { ?>
                        <tr><td><?php echo $i + 1; ?></td><td><span class="tx-code"><?php echo $e($r['admission_no']); ?></span></td>
                            <td><?php echo $e(strtoupper($r['lastname']) . ', ' . trim($r['firstname'] . ' ' . $r['middlename'])); ?></td>
                            <td><?php echo $e($r['programme']); ?></td><td><?php echo $e($r['level']); ?></td><td><?php echo $e($r['mobileno']); ?></td>
                            <td><?php if ($r['status'] === 'draft') { ?><span class="tx-pill">started, not submitted</span><?php } ?></td></tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            <p class="tx-muted"><?php echo count($rows); ?> student<?php echo count($rows) === 1 ? '' : 's'; ?>.</p>
        <?php } ?>
    </section>
</div>
