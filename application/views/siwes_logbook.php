<?php
/* The industry supervisor's logbook page (Siwes::logbook): no account, a private link. */
$e = function ($v) { return html_escape((string) $v); };
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Logbook · <?php echo $e($school['name']); ?></title>
<style>
body{margin:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;padding:16px;box-sizing:border-box}
.wrap{max-width:760px;margin:0 auto}
.card{background:#fff;border-radius:14px;box-shadow:0 10px 30px -18px rgba(15,23,42,.35);margin-bottom:14px;overflow:hidden}
.top{padding:16px 18px;display:flex;gap:12px;align-items:center;border-bottom:1px solid #e2e8f0}
.top img{width:44px;height:44px;object-fit:contain}
.pad{padding:14px 18px}
.week{border-top:1px solid #eef1f5;padding:14px 18px}
.week b{font-size:15px}
.txt{white-space:pre-wrap;margin:6px 0;line-height:1.5}
.muted{color:#64748b;font-size:13px}
.ok{display:inline-block;background:#dcfce7;color:#166534;border-radius:99px;padding:2px 10px;font-size:12px;font-weight:700}
form{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}
input{flex:1;min-width:200px;padding:9px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:14px}
button{background:#1d4ed8;color:#fff;border:0;border-radius:8px;padding:9px 14px;font-weight:700;cursor:pointer}
.msg{background:#dbeafe;color:#1e3a8a;padding:10px 14px;border-radius:10px;margin-bottom:14px;font-weight:700}
</style></head><body>
<div class="wrap">
    <div class="card"><div class="top"><?php if (!empty($school['image'])) { ?><img src="<?php echo $e(base_url('uploads/school_content/logo/' . $school['image'])); ?>" alt=""><?php } ?>
        <div><b><?php echo $e($school['name']); ?></b><div class="muted">Industrial training logbook</div></div></div>
        <?php if (!$pl) { ?><div class="pad">This link is not valid. Ask the student or the school for the current one.</div><?php } else { ?>
        <div class="pad"><b><?php echo $e(strtoupper($pl['lastname']) . ', ' . trim($pl['firstname'] . ' ' . $pl['middlename'])); ?></b> (<?php echo $e($pl['admission_no']); ?>)<br>
            <span class="muted"><?php echo $e($pl['company'] . ' · supervisor: ' . $pl['industry_supervisor']); ?></span></div>
        <?php } ?>
    </div>
    <?php if ($pl) { ?>
        <?php if (!empty($msg)) { ?><div class="msg" role="status"><?php echo $e($msg); ?></div><?php } ?>
        <div class="card">
            <?php if (!$weeks) { ?><div class="pad muted">The student has not written any week yet.</div><?php } ?>
            <?php foreach ($weeks as $w) { ?>
                <div class="week"><b>Week <?php echo (int) $w['week_no']; ?></b> <span class="muted"><?php echo $w['week_start'] ? $e(date('j M Y', strtotime($w['week_start']))) : ''; ?></span>
                    <div class="txt"><?php echo $e($w['activities']); ?></div>
                    <?php if ($w['skills']) { ?><div class="muted">Skills: <?php echo $e($w['skills']); ?></div><?php } ?>
                    <?php if ($w['industry_ok_at']) { ?><div style="margin-top:6px"><span class="ok">✓ Signed <?php echo $e(date('j M Y', strtotime($w['industry_ok_at']))); ?></span> <?php echo $e($w['industry_comment']); ?></div>
                    <?php } elseif ($pl['status'] === 'active') { ?>
                        <form method="post" action=""><input type="hidden" name="week_id" value="<?php echo (int) $w['id']; ?>"><input name="comment" maxlength="255" placeholder="Your comment (optional)" aria-label="Comment"><button>Sign week <?php echo (int) $w['week_no']; ?></button></form>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    <?php } ?>
</div>
</body></html>
