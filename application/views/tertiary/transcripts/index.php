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
