<?php
/* Projects (tertiary/Projects). */
$e = function ($v) { return html_escape((string) $v); };
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-book"></i> Projects</h1><p>Final-year and postgraduate projects, supervisors and stages. <?php echo $all ? '' : 'The projects you supervise.'; ?></p></div>
            <form method="get" class="tx-filter" style="margin:0"><select name="session" class="form-control" onchange="this.form.submit()" aria-label="Session"><?php foreach ($sessions as $s) { ?><option value="<?php echo (int) $s['id']; ?>"<?php echo (int) $s['id'] === $session ? ' selected' : ''; ?>><?php echo $e($s['session']); ?></option><?php } ?></select></form></div>
        <?php if (!$rows) { ?><div class="tx-empty"><i class="fa fa-book"></i><b>No projects</b><span>Students propose their topic from the portal (My Project), or open one below.</span></div><?php } else { ?>
        <div class="tx-card"><table class="table tx-table"><thead><tr><th>Student</th><th>Title</th><th>Supervisor</th><th>Stages</th><th>Status</th><th></th></tr></thead><tbody>
            <?php foreach ($rows as $r) { $n = count(Tx_training::stages($r['kind'])); ?>
                <tr><td><b><?php echo $e(strtoupper($r['lastname']) . ', ' . trim($r['firstname'] . ' ' . $r['middlename'])); ?></b><div class="tx-muted"><?php echo $e($r['admission_no'] . ($r['kind'] === 'pg' ? ' · postgraduate' : '')); ?></div></td>
                    <td><?php echo $e($r['title'] ?: '—'); ?></td>
                    <td><?php echo $e(trim($r['sup_name'] . ' ' . $r['sup_surname'])) ?: '<span class="tx-pill off">not named</span>'; ?></td>
                    <td><?php echo (int) ($done[(int) $r['id']] ?? 0); ?> of <?php echo $n; ?> approved<?php if (!empty($waiting[(int) $r['id']])) { ?> <span class="tx-pill">&nbsp;<?php echo (int) $waiting[(int) $r['id']]; ?> to review</span><?php } ?></td>
                    <td><span class="tx-pill <?php echo $r['status'] === 'proposed' ? '' : 'on'; ?>"><?php echo $e(Tx_training::PROJECT_STATUSES[$r['status']]); ?></span></td>
                    <td class="text-right"><a class="btn btn-primary btn-xs" href="<?php echo site_url('tertiary/projects/view/' . (int) $r['id']); ?>">Open</a></td></tr>
            <?php } ?>
        </tbody></table></div>
        <?php } ?>
        <?php if ($can_add) { ?>
        <div class="tx-card" style="margin-top:16px;max-width:760px"><div class="tx-card-head"><h3>Open a project</h3></div>
            <?php echo form_open('tertiary/projects/add', array('class' => 'tx-card-body')); ?>
                <div class="row">
                    <div class="col-sm-3 form-group"><label for="prM"><?php echo $e(Institution::term('matric_no')); ?></label><input id="prM" name="admission_no" class="form-control" required></div>
                    <div class="col-sm-3 form-group"><label for="prK">Kind</label><select id="prK" name="kind" class="form-control"><option value="ug">Undergraduate / diploma</option><option value="pg">Postgraduate</option></select></div>
                    <div class="col-sm-6 form-group"><label for="prS">Supervisor</label><select id="prS" name="supervisor_id" class="form-control"><option value="">Later</option><?php foreach ($staff as $id => $name) { ?><option value="<?php echo (int) $id; ?>"><?php echo $e($name); ?></option><?php } ?></select></div>
                </div>
                <div class="form-group"><label for="prT">Title (optional)</label><input id="prT" name="title" class="form-control" maxlength="255"></div>
                <button class="btn btn-primary">Open project</button>
            <?php echo form_close(); ?></div>
        <?php } ?>
    </section>
</div>
