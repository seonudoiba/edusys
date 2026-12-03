<?php
/* Industrial Training (tertiary/Placements). */
$e = function ($v) { return html_escape((string) $v); };
$pill = array('pending' => '', 'active' => 'on', 'completed' => 'on', 'rejected' => 'off');
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-industry"></i> Industrial Training</h1><p>SIWES / IT placements, the weekly logbook and the assessment. <?php echo $all ? '' : 'The students you supervise.'; ?></p></div></div>
        <form method="get" class="tx-filter">
            <select name="session" class="form-control" aria-label="Session"><?php foreach ($sessions as $s) { ?><option value="<?php echo (int) $s['id']; ?>"<?php echo (int) $s['id'] === $session ? ' selected' : ''; ?>><?php echo $e($s['session']); ?></option><?php } ?></select>
            <select name="status" class="form-control" aria-label="Status"><option value="">Any status</option><?php foreach (Tx_training::PLACEMENT_STATUSES as $k => $label) { ?><option value="<?php echo $e($k); ?>"<?php echo $k === $status ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?></select>
            <button class="btn btn-default"><i class="fa fa-filter"></i> Show</button>
        </form>
        <?php if (!$rows) { ?><div class="tx-empty"><i class="fa fa-industry"></i><b>No placements</b><span>Students send their placement from the portal (Industrial Training), or add one below.</span></div><?php } else { ?>
        <div class="tx-card"><table class="table tx-table"><thead><tr><th>Student</th><th>Company</th><th>School supervisor</th><th>Logbook</th><th>Status</th><th></th></tr></thead><tbody>
            <?php foreach ($rows as $r) { $w = $weeks[(int) $r['id']] ?? array('n' => 0, 'ind' => 0, 'sch' => 0); ?>
                <tr><td><b><?php echo $e(strtoupper($r['lastname']) . ', ' . trim($r['firstname'] . ' ' . $r['middlename'])); ?></b><div class="tx-muted"><?php echo $e($r['admission_no']); ?></div></td>
                    <td><?php echo $e($r['company']); ?><div class="tx-muted"><?php echo $e(trim($r['state'] . ' · ' . Tx_training::KINDS[$r['kind']], ' ·')); ?></div></td>
                    <td><?php echo $e(trim($r['staff_name'] . ' ' . $r['staff_surname'])) ?: '<span class="tx-muted">not named</span>'; ?></td>
                    <td><?php echo (int) $w['n']; ?> week<?php echo (int) $w['n'] === 1 ? '' : 's'; ?><div class="tx-muted">industry <?php echo (int) $w['ind']; ?> · school <?php echo (int) $w['sch']; ?> signed</div></td>
                    <td><span class="tx-pill <?php echo $pill[$r['status']] ?? ''; ?>"><?php echo $e(Tx_training::PLACEMENT_STATUSES[$r['status']]); ?></span></td>
                    <td class="text-right"><a class="btn btn-primary btn-xs" href="<?php echo site_url('tertiary/placements/view/' . (int) $r['id']); ?>">Open</a></td></tr>
            <?php } ?>
        </tbody></table></div>
        <?php } ?>
        <?php if ($can_add) { ?>
        <div class="tx-card" style="margin-top:16px;max-width:760px"><div class="tx-card-head"><h3>Add a placement</h3></div>
            <?php echo form_open('tertiary/placements/add', array('class' => 'tx-card-body')); ?>
                <div class="row">
                    <div class="col-sm-4 form-group"><label for="paM"><?php echo $e(Institution::term('matric_no')); ?></label><input id="paM" name="admission_no" class="form-control" required></div>
                    <div class="col-sm-4 form-group"><label for="paK">Kind</label><select id="paK" name="kind" class="form-control"><?php foreach (Tx_training::KINDS as $k => $label) { ?><option value="<?php echo $e($k); ?>"><?php echo $e($label); ?></option><?php } ?></select></div>
                    <div class="col-sm-4 form-group"><label for="paC">Company</label><input id="paC" name="company" class="form-control" maxlength="150" required></div>
                </div>
                <div class="row">
                    <div class="col-sm-8 form-group"><label for="paA">Address</label><input id="paA" name="address" class="form-control" maxlength="255" required></div>
                    <div class="col-sm-4 form-group"><label for="paS">State</label><input id="paS" name="state" class="form-control" maxlength="60"></div>
                </div>
                <div class="row">
                    <div class="col-sm-4 form-group"><label for="paI">Industry supervisor</label><input id="paI" name="industry_supervisor" class="form-control" maxlength="120" required></div>
                    <div class="col-sm-4 form-group"><label for="paP">Phone</label><input id="paP" name="industry_phone" class="form-control" maxlength="30"></div>
                    <div class="col-sm-4 form-group"><label for="paE">Email</label><input id="paE" type="email" name="industry_email" class="form-control" maxlength="120"></div>
                </div>
                <div class="row"><div class="col-sm-4 col-xs-6 form-group"><label for="paF">Starts</label><input id="paF" type="date" name="starts" class="form-control"></div><div class="col-sm-4 col-xs-6 form-group"><label for="paT">Ends</label><input id="paT" type="date" name="ends" class="form-control"></div></div>
                <button class="btn btn-primary">Add placement</button>
            <?php echo form_close(); ?></div>
        <?php } ?>
    </section>
</div>
