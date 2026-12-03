<?php
/* My Project in the portal (user/Project). */
$e = function ($v) { return html_escape((string) $v); };
$can = !$is_parent;
$pill = array('submitted' => '', 'approved' => 'on', 'returned' => 'off');
$words = array('submitted' => 'Waiting for review', 'approved' => 'Approved', 'returned' => 'Returned');
?>
<style>
.pj-wrap{max-width:900px}
.pj-wrap h1{margin:0 0 12px;font-size:22px;font-weight:700}
.pj-card{background:#fff;border:1px solid #e5e9f0;border-radius:12px;margin-bottom:16px;overflow:hidden}
.pj-card h3{margin:0;padding:11px 16px;font-size:14px;font-weight:700;background:#f8fafc;border-bottom:1px solid #eef1f5}
.pj-body{padding:14px 16px}
.pj-stage{padding:12px 16px;border-top:1px solid #eef1f5;display:flex;gap:12px;flex-wrap:wrap;justify-content:space-between}
.pj-pill{display:inline-block;border-radius:99px;padding:1px 9px;font-size:11.5px;font-weight:700;background:#f1f5f9;color:#475569}
.pj-pill.on{background:#dcfce7;color:#166534}.pj-pill.off{background:#fee2e2;color:#991b1b}
</style>
<div class="content-wrapper">
    <section class="content">
        <div class="pj-wrap">
            <h1><?php echo $is_parent ? 'Project' : 'My Project'; ?></h1>
            <?php if ($msg) { ?><div class="alert alert-<?php echo $e($msg[0]); ?>" role="status"><?php echo $e($msg[1]); ?></div><?php } ?>
            <?php if ($pr) { ?>
                <div class="pj-card"><div class="pj-body"><b style="font-size:16px"><?php echo $e($pr['title'] ?: 'No title yet'); ?></b>
                    <div class="text-muted"><?php echo $e(Tx_training::PROJECT_STATUSES[$pr['status']]); ?> · Supervisor: <?php echo $e(trim($pr['sup_name'] . ' ' . $pr['sup_surname']) ?: 'not named yet'); ?><?php echo $pr['co_name'] ? ' · Co-supervisor: ' . $e(trim($pr['co_name'] . ' ' . $pr['co_surname'])) : ''; ?></div></div></div>
            <?php } ?>
            <?php if ($can && (!$pr || $pr['status'] === 'proposed')) { ?>
                <div class="pj-card"><h3><?php echo $pr ? 'Change your topic' : 'Propose your topic'; ?></h3>
                    <?php echo form_open('user/project/propose', array('class' => 'pj-body')); ?>
                        <div class="form-group"><label for="pT">Title</label><input id="pT" name="title" class="form-control" maxlength="255" required value="<?php echo $e($pr['title'] ?? ''); ?>"></div>
                        <div class="form-group"><label for="pA">Abstract (short)</label><textarea id="pA" name="abstract" class="form-control" rows="4"><?php echo $e($pr['abstract'] ?? ''); ?></textarea></div>
                        <button class="btn btn-primary">Save topic</button>
                    <?php echo form_close(); ?></div>
            <?php } ?>
            <?php if ($pr) { ?>
                <div class="pj-card"><h3>Stages</h3>
                    <?php foreach (Tx_training::stages($pr['kind']) as $key => $label) { $s = $stages[$key] ?? null; $open = $can && (!$s || $s['status'] !== 'approved') && ($pr['status'] !== 'proposed' || $key === 'proposal'); ?>
                        <div class="pj-stage"><div><b><?php echo $e($label); ?></b>
                            <?php if ($s) { ?><div><a href="<?php echo site_url('user/project/download/' . (int) $s['id']); ?>"><i class="fa fa-download"></i> <?php echo $e(substr($s['file'], strpos($s['file'], '!') + 1)); ?></a> <span class="pj-pill <?php echo $pill[$s['status']]; ?>"><?php echo $words[$s['status']]; ?></span></div>
                                <?php if ($s['comment']) { ?><div class="text-muted">Supervisor: <?php echo $e($s['comment']); ?></div><?php } ?>
                            <?php } else { ?><div class="text-muted">Not submitted</div><?php } ?></div>
                            <?php if ($open) { echo form_open_multipart('user/project/upload', array('style' => 'display:flex;gap:6px;flex-wrap:wrap;align-items:center')); ?>
                                <input type="hidden" name="stage" value="<?php echo $e($key); ?>"><input type="file" name="file" required aria-label="File for <?php echo $e($label); ?>">
                                <input name="note" class="form-control input-sm" style="width:180px" maxlength="255" placeholder="Note (optional)" aria-label="Note">
                                <button class="btn btn-default btn-sm"><?php echo $s ? 'Upload again' : 'Upload'; ?></button>
                            <?php echo form_close(); } ?>
                        </div>
                    <?php } ?>
                    <p class="pj-body text-muted" style="margin:0">PDF, Word, PowerPoint, ZIP or pictures, up to <?php echo Tx_training::MAX_MB; ?> MB.<?php echo $pr['status'] === 'proposed' ? ' The other stages open once your supervisor approves the proposal.' : ''; ?></p>
                </div>
            <?php } ?>
        </div>
    </section>
</div>
