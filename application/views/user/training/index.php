<?php
/* Industrial Training in the portal (user/Training). */
$e = function ($v) { return html_escape((string) $v); };
$can = !$is_parent;
$edit = $can && (!$pl || in_array($pl['status'], array('pending', 'rejected'), true));
$v = $pl && $pl['status'] === 'pending' ? $pl : array();
?>
<style>
.it-wrap{max-width:900px}
.it-wrap h1{margin:0 0 12px;font-size:22px;font-weight:700}
.it-card{background:#fff;border:1px solid #e5e9f0;border-radius:12px;margin-bottom:16px;overflow:hidden}
.it-card h3{margin:0;padding:11px 16px;font-size:14px;font-weight:700;background:#f8fafc;border-bottom:1px solid #eef1f5}
.it-body{padding:14px 16px}
.it-week{padding:12px 16px;border-top:1px solid #eef1f5}
.it-pill{display:inline-block;border-radius:99px;padding:1px 9px;font-size:11.5px;font-weight:700;background:#f1f5f9;color:#475569}
.it-pill.on{background:#dcfce7;color:#166534}.it-pill.off{background:#fee2e2;color:#991b1b}
</style>
<div class="content-wrapper">
    <section class="content">
        <div class="it-wrap">
            <h1>Industrial Training</h1>
            <?php if ($msg) { ?><div class="alert alert-<?php echo $e($msg[0]); ?>" role="status"><?php echo $e($msg[1]); ?></div><?php } ?>
            <?php if ($pl) { ?>
                <div class="it-card"><div class="it-body">
                    <b><?php echo $e($pl['company']); ?></b> · <span class="it-pill <?php echo in_array($pl['status'], array('active', 'completed'), true) ? 'on' : ($pl['status'] === 'rejected' ? 'off' : ''); ?>"><?php echo $e(Tx_training::PLACEMENT_STATUSES[$pl['status']]); ?></span>
                    <div class="text-muted"><?php echo $e($pl['address'] . ' · industry supervisor: ' . $pl['industry_supervisor']); ?></div>
                    <?php if ($pl['staff_name']) { ?><div>School supervisor: <b><?php echo $e(trim($pl['staff_name'] . ' ' . $pl['staff_surname'])); ?></b></div><?php } ?>
                    <?php if ($pl['note']) { ?><div class="text-muted"><?php echo $e($pl['note']); ?></div><?php } ?>
                    <?php if ($can && in_array($pl['status'], array('active', 'completed'), true)) { ?>
                        <div class="alert alert-info" style="margin:10px 0 0">Send this link to your industry supervisor so they can sign your logbook:<br><input class="form-control input-sm" readonly style="margin-top:6px" value="<?php echo $e($link); ?>" onclick="this.select()" aria-label="Link for the industry supervisor"></div>
                    <?php } ?>
                </div></div>
            <?php } ?>
            <?php if ($edit) { ?>
                <div class="it-card"><h3><?php echo $pl && $pl['status'] === 'pending' ? 'Change your placement' : 'Your placement'; ?></h3>
                    <?php echo form_open('user/training/placement', array('class' => 'it-body')); ?>
                        <div class="row">
                            <div class="col-sm-4 form-group"><label for="tK">Kind</label><select id="tK" name="kind" class="form-control"><?php foreach (Tx_training::KINDS as $k => $label) { ?><option value="<?php echo $e($k); ?>"<?php echo ($v['kind'] ?? '') === $k ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?></select></div>
                            <div class="col-sm-8 form-group"><label for="tC">Company / organisation</label><input id="tC" name="company" class="form-control" maxlength="150" required value="<?php echo $e($v['company'] ?? ''); ?>"></div>
                        </div>
                        <div class="row"><div class="col-sm-8 form-group"><label for="tA">Address</label><input id="tA" name="address" class="form-control" maxlength="255" required value="<?php echo $e($v['address'] ?? ''); ?>"></div>
                            <div class="col-sm-4 form-group"><label for="tS">State</label><input id="tS" name="state" class="form-control" maxlength="60" value="<?php echo $e($v['state'] ?? ''); ?>"></div></div>
                        <div class="row"><div class="col-sm-4 form-group"><label for="tI">Industry supervisor</label><input id="tI" name="industry_supervisor" class="form-control" maxlength="120" required value="<?php echo $e($v['industry_supervisor'] ?? ''); ?>"></div>
                            <div class="col-sm-4 form-group"><label for="tP">Their phone</label><input id="tP" name="industry_phone" class="form-control" maxlength="30" value="<?php echo $e($v['industry_phone'] ?? ''); ?>"></div>
                            <div class="col-sm-4 form-group"><label for="tE">Their email</label><input id="tE" type="email" name="industry_email" class="form-control" maxlength="120" value="<?php echo $e($v['industry_email'] ?? ''); ?>"></div></div>
                        <div class="row"><div class="col-sm-4 col-xs-6 form-group"><label for="tF">Starts</label><input id="tF" type="date" name="starts" class="form-control" value="<?php echo $e($v['starts'] ?? ''); ?>"></div>
                            <div class="col-sm-4 col-xs-6 form-group"><label for="tT">Ends</label><input id="tT" type="date" name="ends" class="form-control" value="<?php echo $e($v['ends'] ?? ''); ?>"></div></div>
                        <button class="btn btn-primary">Send for approval</button>
                    <?php echo form_close(); ?></div>
            <?php } ?>
            <?php if ($pl && in_array($pl['status'], array('active', 'completed'), true)) { ?>
                <div class="it-card"><h3>Logbook</h3>
                    <?php if (!$weeks) { ?><p class="it-body text-muted" style="margin:0">No week written yet.</p><?php } ?>
                    <?php foreach ($weeks as $w) { $locked = $w['industry_ok_at'] || $w['school_ok_at']; ?>
                        <div class="it-week"><b>Week <?php echo (int) $w['week_no']; ?></b> <span class="text-muted"><?php echo $w['week_start'] ? $e(date('j M Y', strtotime($w['week_start']))) : ''; ?></span>
                            <div style="white-space:pre-wrap;margin:4px 0"><?php echo $e($w['activities']); ?></div>
                            <div style="font-size:12.5px">Industry: <?php echo $w['industry_ok_at'] ? '<span class="it-pill on">signed</span> ' . $e($w['industry_comment']) : '<span class="it-pill">not yet</span>'; ?> ·
                                School: <?php echo $w['school_ok_at'] ? '<span class="it-pill on">signed</span> ' . $e($w['school_comment']) : '<span class="it-pill">not yet</span>'; ?></div>
                        </div>
                    <?php } ?>
                    <?php if ($can && $pl['status'] === 'active') { ?>
                        <?php echo form_open('user/training/week', array('class' => 'it-body', 'style' => 'border-top:1px solid #eef1f5')); ?>
                            <b>Week <?php echo count($weeks) + 1; ?></b>
                            <div class="row" style="margin-top:6px"><div class="col-sm-4 form-group"><label for="wS">Week starting</label><input id="wS" type="date" name="week_start" class="form-control"></div>
                                <div class="col-sm-8 form-group"><label for="wK">Skills learnt</label><input id="wK" name="skills" class="form-control" maxlength="255"></div></div>
                            <div class="form-group"><label for="wA">What you did this week</label><textarea id="wA" name="activities" class="form-control" rows="5" required></textarea></div>
                            <button class="btn btn-primary">Save the week</button>
                        <?php echo form_close(); ?>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    </section>
</div>
