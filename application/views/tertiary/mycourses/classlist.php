<?php
/* A course's class list (tertiary/Mycourses::classlist), printable. */
$e = function ($v) { return html_escape((string) $v); };
$pending = count(array_filter($students, function ($s) { return $s['status'] !== 'approved'; }));
?>
<?php $this->load->view('tertiary/_style'); ?>
<style>@media print{.main-sidebar,.main-header,.tx-noprint,.main-footer{display:none!important}.content-wrapper{margin:0!important}}</style>
<div class="content-wrapper">
    <section class="content">
        <div class="tx-head">
            <div><h1><span class="tx-code" style="font-size:18px"><?php echo $e($course['code']); ?></span> <?php echo $e($course['title']); ?></h1>
                <p><?php echo $e($course['department'] . ' · ' . (int) $course['credit_units'] . ' units · ' . $sem['name'] . ', ' . $sem['session']); ?>
                <?php if ($lecturers) { ?> · <?php echo $e(implode(', ', array_map(function ($l) { return trim($l['name'] . ' ' . $l['surname']) . ($l['role'] === 'lead' ? '' : ' (assistant)'); }, $lecturers))); ?><?php } ?></p></div>
            <div class="tx-actions tx-noprint"><a class="btn btn-default" href="<?php echo site_url('tertiary/mycourses'); ?>"><i class="fa fa-arrow-left"></i> My Courses</a><button type="button" class="btn btn-primary" onclick="window.print()"><i class="fa fa-print"></i> Print</button></div>
        </div>
        <?php if ($pending) { ?><p class="tx-muted tx-noprint"><?php echo $pending; ?> registration<?php echo $pending === 1 ? ' is' : 's are'; ?> still waiting for approval (marked).</p><?php } ?>
        <div class="tx-card">
            <table class="table tx-table">
                <thead><tr><th>#</th><th><?php echo $e(Institution::term('matric_no')); ?></th><th>Name</th><th>Programme</th><th>Level</th><th>Signature</th></tr></thead>
                <tbody>
                <?php foreach ($students as $i => $s) { ?>
                    <tr><td><?php echo $i + 1; ?></td><td><span class="tx-code"><?php echo $e($s['admission_no']); ?></span></td>
                        <td><?php echo $e(strtoupper($s['lastname']) . ', ' . trim($s['firstname'] . ' ' . $s['middlename'])); ?>
                            <?php if ($s['kind'] === 'carry_over') { ?> <span class="tx-pill off">carry-over</span><?php } ?>
                            <?php if ($s['status'] !== 'approved') { ?> <span class="tx-pill">awaiting approval</span><?php } ?></td>
                        <td><?php echo $e($s['programme']); ?></td><td><?php echo $e($s['level']); ?></td><td style="min-width:120px"></td></tr>
                <?php } ?>
                <?php if (!$students) { ?><tr><td colspan="6" class="tx-muted">No one has registered for this course yet.</td></tr><?php } ?>
                </tbody>
            </table>
        </div>
        <p class="tx-muted"><?php echo count($students); ?> student<?php echo count($students) === 1 ? '' : 's'; ?>.</p>
    </section>
</div>
