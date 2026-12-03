<?php
/* A project (tertiary/Projects::view): details (edit), the stages with files to review, the score. */
$e = function ($v) { return html_escape((string) $v); };
$num = function ($v) { return $v === null || $v === '' ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); };
$pill = array('submitted' => '', 'approved' => 'on', 'returned' => 'off');
$words = array('submitted' => 'To review', 'approved' => 'Approved', 'returned' => 'Returned');
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-book"></i> <?php echo $e(strtoupper($pr['lastname']) . ', ' . trim($pr['firstname'] . ' ' . $pr['middlename'])); ?></h1>
            <p><a href="<?php echo site_url('tertiary/projects'); ?>"><i class="fa fa-arrow-left"></i> Projects</a> · <?php echo $e($pr['admission_no'] . ' · ' . ($pr['kind'] === 'pg' ? 'Postgraduate' : 'Undergraduate') . ' · ' . $pr['session']); ?></p></div>
            <div><span class="tx-pill <?php echo $pr['status'] === 'proposed' ? '' : 'on'; ?>" style="font-size:13px"><?php echo $e(Tx_training::PROJECT_STATUSES[$pr['status']]); ?></span></div></div>
        <div class="tx-grid-2" style="grid-template-columns:minmax(0,3fr) minmax(300px,2fr);align-items:start">
            <div>
                <div class="tx-card" style="margin-bottom:14px"><div class="tx-card-body"><h3 style="margin:0 0 6px;font-size:17px"><?php echo $e($pr['title'] ?: 'No title yet'); ?></h3>
                    <?php if ($pr['abstract']) { ?><p style="white-space:pre-wrap"><?php echo $e($pr['abstract']); ?></p><?php } ?>
                    <p class="tx-muted" style="margin:0">Supervisor: <?php echo $e(trim($pr['sup_name'] . ' ' . $pr['sup_surname']) ?: 'not named'); ?><?php echo $pr['co_name'] ? ' · Co-supervisor: ' . $e(trim($pr['co_name'] . ' ' . $pr['co_surname'])) : ''; ?>
                        <?php echo $pr['external_examiner'] ? ' · External examiner: ' . $e($pr['external_examiner']) : ''; ?><?php echo $pr['committee'] ? ' · Committee: ' . $e($pr['committee']) : ''; ?></p></div></div>
                <div class="tx-card"><div class="tx-card-head"><h3>Stages</h3></div>
                    <table class="table tx-table"><tbody>
                    <?php foreach (Tx_training::stages($pr['kind']) as $key => $label) { $s = $stages[$key] ?? null; ?>
                        <tr><td style="width:30%"><b><?php echo $e($label); ?></b><?php if ($s) { ?><div class="tx-muted"><?php echo $e(date('j M Y', strtotime($s['submitted_at']))); ?></div><?php } ?></td>
                            <td><?php if (!$s) { ?><span class="tx-muted">Not submitted</span><?php } else { ?>
                                <a href="<?php echo site_url('tertiary/projects/download/' . (int) $s['id']); ?>"><i class="fa fa-download"></i> <?php echo $e(substr($s['file'], strpos($s['file'], '!') + 1)); ?></a>
                                <?php if ($s['note']) { ?><div class="tx-muted"><?php echo $e($s['note']); ?></div><?php } ?>
                                <div><span class="tx-pill <?php echo $pill[$s['status']]; ?>"><?php echo $words[$s['status']]; ?></span> <?php echo $e($s['comment']); ?></div>
                                <?php if ($s['status'] === 'submitted') { echo form_open('tertiary/projects/act/' . (int) $pr['id'], array('style' => 'display:flex;gap:6px;margin-top:6px;flex-wrap:wrap')); ?>
                                    <input type="hidden" name="action" value="review"><input type="hidden" name="stage" value="<?php echo $e($key); ?>">
                                    <input name="comment" class="form-control input-sm" style="flex:1;min-width:180px" maxlength="255" placeholder="Comment (needed to return it)" aria-label="Comment">
                                    <button class="btn btn-success btn-sm" name="decision" value="approve">Approve</button><button class="btn btn-default btn-sm" name="decision" value="return">Return</button>
                                <?php echo form_close(); } ?>
                            <?php } ?></td></tr>
                    <?php } ?>
                    </tbody></table></div>
            </div>
            <div>
                <?php if ($all) { ?>
                <div class="tx-card" style="margin-bottom:14px"><div class="tx-card-head"><h3>Details</h3></div>
                    <?php echo form_open('tertiary/projects/act/' . (int) $pr['id'], array('class' => 'tx-card-body')); ?><input type="hidden" name="action" value="details">
                        <div class="form-group"><label for="pdT">Title</label><input id="pdT" name="title" class="form-control" maxlength="255" value="<?php echo $e($pr['title']); ?>"></div>
                        <div class="form-group"><label for="pdK">Kind</label><select id="pdK" name="kind" class="form-control"><option value="ug"<?php echo $pr['kind'] === 'ug' ? ' selected' : ''; ?>>Undergraduate / diploma</option><option value="pg"<?php echo $pr['kind'] === 'pg' ? ' selected' : ''; ?>>Postgraduate</option></select></div>
                        <?php foreach (array('supervisor_id' => 'Supervisor', 'co_supervisor_id' => 'Co-supervisor') as $k => $label) { ?>
                            <div class="form-group"><label for="pd<?php echo $k; ?>"><?php echo $label; ?></label><select id="pd<?php echo $k; ?>" name="<?php echo $k; ?>" class="form-control"><option value="">None</option><?php foreach ($staff as $id => $name) { ?><option value="<?php echo (int) $id; ?>"<?php echo (int) $id === (int) $pr[$k] ? ' selected' : ''; ?>><?php echo $e($name); ?></option><?php } ?></select></div>
                        <?php } ?>
                        <div class="form-group"><label for="pdE">External examiner</label><input id="pdE" name="external_examiner" class="form-control" maxlength="150" value="<?php echo $e($pr['external_examiner']); ?>"></div>
                        <div class="form-group"><label for="pdM">Committee</label><input id="pdM" name="committee" class="form-control" maxlength="255" value="<?php echo $e($pr['committee']); ?>" placeholder="Names, separated by commas"></div>
                        <div class="form-group"><label for="pdC">Project course (its scores)</label><select id="pdC" name="course_id" class="form-control"><option value="">Choose…</option><?php foreach ($courses as $c) { ?><option value="<?php echo (int) $c['id']; ?>"<?php echo (int) $c['id'] === (int) $pr['course_id'] ? ' selected' : ''; ?>><?php echo $e($c['code'] . ' · ' . $c['title']); ?></option><?php } ?></select></div>
                        <button class="btn btn-primary btn-block">Save details</button>
                    <?php echo form_close(); ?></div>
                <?php } ?>
                <div class="tx-card"><div class="tx-card-head"><h3>Score</h3></div>
                    <?php echo form_open('tertiary/projects/act/' . (int) $pr['id'], array('class' => 'tx-card-body')); ?><input type="hidden" name="action" value="assess">
                        <div class="row"><div class="col-xs-6 form-group"><label for="psA">Supervision (CA)</label><input id="psA" name="ca_score" class="form-control" value="<?php echo $e($num($pr['ca_score'])); ?>"></div>
                            <div class="col-xs-6 form-group"><label for="psE">Report and defence (exam)</label><input id="psE" name="exam_score" class="form-control" value="<?php echo $e($num($pr['exam_score'])); ?>"></div></div>
                        <button class="btn btn-default">Save</button>
                        <?php if ($pr['course_id']) { ?><button class="btn btn-primary" name="send" value="1">Save and send to <?php echo $e($pr['course_code']); ?> scores</button><?php } else { ?><p class="tx-muted" style="margin:6px 0 0">Choose the project course to send the score to Results.</p><?php } ?>
                    <?php echo form_close(); ?></div>
            </div>
        </div>
    </section>
</div>
