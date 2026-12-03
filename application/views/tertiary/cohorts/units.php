<?php
/* A trade's units (tertiary/Cohorts::units): hours needed and practical tasks. */
$e = function ($v) { return html_escape((string) $v); };
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-list-ul"></i> Units of <?php echo $e($c['programme']); ?></h1>
            <p><a href="<?php echo site_url('tertiary/cohorts/view/' . (int) $c['id']); ?>"><i class="fa fa-arrow-left"></i> <?php echo $e($c['name']); ?></a> · Units come from the programme's curriculum. A unit is competent only when its tasks are done and its hours logged.</p></div></div>
        <?php if (!$units) { ?><div class="tx-empty"><i class="fa fa-list-ul"></i><b>No units</b><span>Add the trade's courses to its curriculum first.</span></div><?php } else { ?>
        <?php echo form_open('tertiary/cohorts/units/' . (int) $c['id']); ?>
            <div class="tx-card"><table class="table tx-table"><thead><tr><th>Unit</th><th style="width:120px">Hours needed</th><th>Practical tasks (one per line)</th></tr></thead><tbody>
                <?php foreach ($units as $u) { ?><tr><td><span class="tx-code"><?php echo $e($u['code']); ?></span><div><?php echo $e($u['title']); ?></div></td>
                    <td><input type="number" min="0" name="hours[<?php echo (int) $u['id']; ?>]" class="form-control" value="<?php echo (int) $u['hours']; ?>" aria-label="Hours"></td>
                    <td><textarea name="tasks[<?php echo (int) $u['id']; ?>]" class="form-control" rows="3" aria-label="Tasks"><?php echo $e(implode("\n", array_column($u['tasks'], 'title'))); ?></textarea></td></tr><?php } ?>
            </tbody></table></div>
            <p style="margin-top:10px"><button class="btn btn-primary">Save units</button></p>
        <?php echo form_close(); ?>
        <?php } ?>
    </section>
</div>
