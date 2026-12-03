<?php
/* Lecture Attendance (tertiary/Lectures): my courses (or all) this semester. */
$e = function ($v) { return html_escape((string) $v); };
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-check-circle-o"></i> Lecture Attendance</h1>
            <p><?php echo $sem ? $e($sem['session'] . ' · ' . $sem['name']) : 'No current semester.'; ?> · <?php echo $all ? 'Every course with students or lectures' : 'The courses allocated to you'; ?> · <?php echo $e($min); ?>% needed to sit the exam</p></div></div>
        <?php if (!$rows) { ?><div class="tx-empty"><i class="fa fa-check-circle-o"></i><b>No courses</b><span><?php echo $all ? 'No course has registered students this semester yet.' : 'No course is allocated to you this semester (Course Allocation).'; ?></span></div><?php } else { ?>
        <div class="tx-card"><table class="table tx-table">
            <thead><tr><th>Course</th><th>Students</th><th>Lectures</th><th>Average attendance</th><th>Below <?php echo $e($min); ?>%</th><th></th></tr></thead><tbody>
            <?php foreach ($rows as $r) { ?>
                <tr><td><span class="tx-code"><?php echo $e($r['code']); ?></span> <?php echo $e($r['title']); ?></td><td><?php echo (int) $r['students']; ?></td><td><?php echo (int) $r['lectures']; ?></td>
                    <td><?php echo $r['average'] === null ? '—' : $e($r['average']) . '%'; ?></td><td><?php echo $r['below'] ? '<span class="tx-pill off">' . (int) $r['below'] . '</span>' : '0'; ?></td>
                    <td class="text-right"><a class="btn btn-primary btn-xs" href="<?php echo site_url('tertiary/lectures/course/' . (int) $r['id']); ?>">Open</a></td></tr>
            <?php } ?>
            </tbody></table></div>
        <?php } ?>
    </section>
</div>
