<?php
/* My Courses (tertiary/Mycourses). */
$e = function ($v) { return html_escape((string) $v); };
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <div class="tx-head"><div><h1><i class="fa fa-book"></i> My Courses</h1>
            <p><?php echo $sem ? $e($sem['name'] . ', ' . $sem['session']) : 'No current semester yet.'; ?></p></div></div>
        <?php if (!$rows) { ?>
            <div class="tx-empty"><i class="fa fa-book"></i><b>No courses allocated to you this semester</b><span>Your HOD or the faculty allocates courses in Course Allocation.</span></div>
        <?php } else { ?>
            <div class="tx-grid-2">
                <?php foreach ($rows as $r) { ?>
                    <div class="tx-card">
                        <div class="tx-card-head"><div><h3><span class="tx-code"><?php echo $e($r['code']); ?></span> <?php echo $e($r['title']); ?></h3>
                            <div class="tx-muted"><?php echo $e($r['department']); ?> · <?php echo (int) $r['credit_units']; ?> units · <?php echo $r['role'] === 'lead' ? 'lead lecturer' : 'assistant'; ?></div></div></div>
                        <div class="tx-card-body" style="display:flex;justify-content:space-between;align-items:center">
                            <span><b style="font-size:20px"><?php echo (int) $r['students']; ?></b> student<?php echo (int) $r['students'] === 1 ? '' : 's'; ?> registered</span>
                            <span><a class="btn btn-default btn-sm" href="<?php echo site_url('tertiary/mycourses/classlist/' . (int) $r['id']); ?>"><i class="fa fa-list"></i> Class list</a>
                            <?php if ($this->db->table_exists('tx_scores')) { ?><a class="btn btn-primary btn-sm" href="<?php echo site_url('tertiary/results/scores/' . (int) $r['id'] . '?semester=' . (int) $sem['id']); ?>"><i class="fa fa-pencil"></i> Enter scores</a><?php } ?></span>
                        </div>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </section>
</div>
