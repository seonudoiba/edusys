<?php
/* One course registration (tertiary/Registrations::view). */
$e = function ($v) { return html_escape((string) $v); };
$r = $f['reg'];
$s = $f['student'];
$kinds = array('normal' => '', 'elective' => 'Elective', 'carry_over' => 'Carry-over', 'extra' => 'Extra');
$when = function ($d) { return $d ? date('j M Y, g:i a', strtotime($d)) : ''; };
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div><h1><i class="fa fa-list-ol"></i> <?php echo $e(strtoupper($s['lastname']) . ', ' . trim($s['firstname'] . ' ' . $s['middlename'])); ?></h1>
                <p><a href="<?php echo site_url('tertiary/registrations?semester=' . (int) $r['semester_id']); ?>"><i class="fa fa-arrow-left"></i> Course Registrations</a> ·
                    <?php echo $e($s['admission_no'] . ' · ' . $f['programme']['name'] . ' · ' . $f['level'] . ' · ' . $f['semester']['session'] . ', ' . $f['semester']['name']); ?></p></div>
            <div class="tx-actions"><a class="btn btn-default" href="<?php echo site_url('tertiary/registrations/forms/' . (int) $r['id']); ?>" target="_blank" rel="noopener"><i class="fa fa-print"></i> Course form</a></div>
        </div>
        <div class="tx-grid-2" style="grid-template-columns:minmax(0,2fr) minmax(280px,1fr);align-items:start">
            <div>
                <div class="tx-card">
                    <table class="table tx-table">
                        <thead><tr><th>Code</th><th>Title</th><th>Units</th><th></th></tr></thead>
                        <tbody>
                        <?php $total = 0; foreach ($r['courses'] as $c) { $total += (int) $c['units']; ?>
                            <tr><td><span class="tx-code"><?php echo $e($c['code']); ?></span></td><td><?php echo $e($c['title']); ?></td><td><?php echo (int) $c['units']; ?></td>
                                <td><?php if ($kinds[$c['kind']] ?? '') { ?><span class="tx-pill"><?php echo $e($kinds[$c['kind']]); ?></span><?php } ?></td></tr>
                        <?php } ?>
                        <tr><td colspan="2" class="text-right"><b>Total units</b></td><td><b><?php echo $total; ?></b></td><td></td></tr>
                        </tbody>
                    </table>
                </div>
                <?php if ($check[0]) { ?>
                    <div class="alert alert-warning"><b>Does not pass the checks:</b><ul style="margin:6px 0 0"><?php foreach ($check[0] as $err) { ?><li><?php echo $e($err); ?></li><?php } ?></ul></div>
                <?php } else { ?>
                    <div class="alert alert-success">Passes the checks: compulsory courses, unit limits, prerequisites and co-requisites.</div>
                <?php } ?>
                <?php if ($dropped) { ?>
                    <div class="tx-card"><div class="tx-card-head"><h3>Dropped</h3></div>
                        <table class="table tx-table"><tbody>
                            <?php foreach ($dropped as $d) { ?><tr><td><span class="tx-code"><?php echo $e($d['code']); ?></span> <?php echo $e($d['title']); ?></td><td class="tx-muted">added <?php echo $e($when($d['added_at'])); ?>, dropped <?php echo $e($when($d['dropped_at'])); ?></td></tr><?php } ?>
                        </tbody></table></div>
                <?php } ?>
            </div>
            <div>
                <div class="tx-card"><div class="tx-card-body">
                    <p><b>Status:</b> <?php echo $e(Course_registration::STATUSES[$r['status']] ?? $r['status']); ?><?php if ($r['is_late']) { ?> <span class="tx-pill off">late</span><?php } ?></p>
                    <?php if ($r['submitted_at']) { ?><p class="tx-muted">Submitted <?php echo $e($when($r['submitted_at'])); ?></p><?php } ?>
                    <?php if ($f['adviser']) { ?><p class="tx-muted">Level adviser: <?php echo $e($f['adviser'] . ', ' . $when($r['adviser_at'])); ?></p><?php } ?>
                    <?php if ($r['status'] === 'approved' && $f['approver']) { ?><p class="tx-muted">Approved by <?php echo $e($f['approver'] . ', ' . $when($r['approved_at'])); ?></p><?php } ?>
                    <?php if ($r['return_reason']) { ?><p class="tx-muted">Last returned: <?php echo $e($r['return_reason']); ?></p><?php } ?>
                    <?php if ($may_act) { ?>
                        <?php echo form_open('tertiary/registrations/approve/' . (int) $r['id']); ?>
                            <button class="btn btn-primary btn-block"><i class="fa fa-check"></i> <?php echo $r['status'] === 'submitted' && $two_step ? 'Approve as level adviser' : 'Approve'; ?></button>
                        <?php echo form_close(); ?>
                    <?php } ?>
                    <?php if ($may_act || $r['status'] === 'approved') { ?>
                        <?php echo form_open('tertiary/registrations/return_reg/' . (int) $r['id'], array('style' => 'margin-top:12px')); ?>
                            <label for="rvReason">Return to the student</label>
                            <textarea id="rvReason" name="reason" class="form-control" rows="2" maxlength="255" placeholder="What should they change?" required></textarea>
                            <button class="btn btn-default btn-block" style="margin-top:6px">Return with this reason</button>
                        <?php echo form_close(); ?>
                    <?php } ?>
                </div></div>
            </div>
        </div>
    </section>
</div>
