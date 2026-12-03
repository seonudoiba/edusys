<?php
/* A cohort (tertiary/Cohorts::view): members and the competence grid (students × units). */
$e = function ($v) { return html_escape((string) $v); };
$cell = array('competent' => array('✓', '#dcfce7', '#166534'), 'not_yet' => array('NYC', '#fee2e2', '#991b1b'), 'not_assessed' => array('–', '#f1f5f9', '#64748b'));
?>
<?php $this->load->view('tertiary/_style'); ?>
<style>
.co-grid td.u{text-align:center;padding:6px!important}
.co-grid .c{display:inline-block;min-width:34px;border-radius:6px;padding:2px 6px;font-weight:800;font-size:11.5px}
</style>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-wrench"></i> <?php echo $e($c['name']); ?></h1>
            <p><a href="<?php echo site_url('tertiary/cohorts'); ?>"><i class="fa fa-arrow-left"></i> Cohorts</a> · <?php echo $e($c['programme']); ?> · <?php echo $e(Tx_competence::COHORT_STATUSES[$c['status']]); ?>
                <?php echo $c['staff_name'] ? ' · Instructor: ' . $e(trim($c['staff_name'] . ' ' . $c['staff_surname'])) : ''; ?></p></div>
            <?php if ($can_edit) { ?><div class="tx-actions"><a class="btn btn-default" href="<?php echo site_url('tertiary/cohorts/units/' . (int) $c['id']); ?>"><i class="fa fa-list-ul"></i> Units, hours and tasks</a></div><?php } ?></div>
        <?php if (!$units) { ?><div class="alert alert-warning">This trade has no units yet: add its courses to the programme's curriculum (Curriculum).</div><?php } ?>
        <?php if (!$members) { ?><div class="tx-empty"><i class="fa fa-users"></i><b>No students in this cohort yet</b></div><?php } else { ?>
        <div class="tx-card" style="overflow-x:auto"><table class="table tx-table co-grid"><thead><tr><th>Student</th>
            <?php foreach ($units as $u) { ?><th style="text-align:center" title="<?php echo $e($u['title']); ?>"><?php echo $e($u['code']); ?></th><?php } ?><th>Progress</th><th></th></tr></thead><tbody>
            <?php foreach ($members as $m) { $rows = $grid[(int) $m['student_id']] ?? array(); list($done, $n, $complete) = Tx_competence::progress($units, $rows); ?>
                <tr<?php echo $m['status'] === 'withdrawn' ? ' style="opacity:.5"' : ''; ?>><td><b><?php echo $e(strtoupper($m['lastname']) . ', ' . trim($m['firstname'] . ' ' . $m['middlename'])); ?></b><div class="tx-muted"><?php echo $e($m['admission_no']); ?><?php echo $m['status'] === 'withdrawn' ? ' · withdrawn' : ''; ?></div></td>
                    <?php foreach ($units as $u) { $s = $rows[(int) $u['id']]['status'] ?? 'not_assessed'; ?><td class="u"><span class="c" style="background:<?php echo $cell[$s][1]; ?>;color:<?php echo $cell[$s][2]; ?>" title="<?php echo $e(Tx_competence::STATUSES[$s]); ?>"><?php echo $cell[$s][0]; ?></span></td><?php } ?>
                    <td><?php echo $done; ?> / <?php echo $n; ?><?php if ($m['code'] && !$m['revoked_at']) { ?> <span class="tx-pill on">certified</span><?php } elseif ($complete) { ?> <span class="tx-pill on">ready</span><?php } ?></td>
                    <td class="text-right"><div class="tx-row-actions" style="justify-content:flex-end"><a class="btn btn-primary btn-xs" href="<?php echo site_url('tertiary/cohorts/assess/' . (int) $c['id'] . '/' . (int) $m['student_id']); ?>">Assess</a>
                        <?php if ($all && $m['status'] !== 'withdrawn') { echo form_open('tertiary/cohorts/withdraw/' . (int) $c['id'], array('class' => 'tx-inline', 'onsubmit' => "return confirm('Withdraw this student from the cohort?')")); ?><input type="hidden" name="student_id" value="<?php echo (int) $m['student_id']; ?>"><button class="btn btn-link btn-xs">Withdraw</button><?php echo form_close(); } ?></div></td></tr>
            <?php } ?>
        </tbody></table></div>
        <p class="tx-muted" style="margin-top:6px">✓ competent · NYC not yet competent · – not assessed</p>
        <?php } ?>
        <?php if ($all) { ?>
        <div class="tx-card" style="margin-top:16px;max-width:820px"><div class="tx-card-head"><h3>Add students</h3></div>
            <?php echo form_open('tertiary/cohorts/members/' . (int) $c['id'], array('class' => 'tx-card-body')); ?>
                <?php if ($candidates) { ?><p class="tx-muted" style="margin-top:0">Students of this trade not in the cohort:</p>
                    <div style="columns:2;margin-bottom:10px"><?php foreach ($candidates as $s) { ?><label style="display:block;font-weight:500"><input type="checkbox" name="student_ids[]" value="<?php echo (int) $s['id']; ?>"> <?php echo $e($s['admission_no'] . ' · ' . strtoupper($s['lastname']) . ', ' . $s['firstname']); ?></label><?php } ?></div><?php } ?>
                <div class="form-group"><label for="coM">Or matric numbers (separated by spaces or commas)</label><input id="coM" name="matric" class="form-control"></div>
                <button class="btn btn-primary">Add to the cohort</button> <?php if ((int) $c['capacity']) { ?><span class="tx-muted">Capacity <?php echo (int) $c['capacity']; ?>.</span><?php } ?>
            <?php echo form_close(); ?></div>
        <?php } ?>
    </section>
</div>
