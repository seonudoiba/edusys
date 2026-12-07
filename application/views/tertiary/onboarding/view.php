<?php
/* One newly admitted student's registrations & clearance (tertiary/Onboarding::view). */
$e = function ($v) { return html_escape((string) $v); };
$name = strtoupper($student['lastname']) . ', ' . trim($student['firstname'] . ' ' . $student['middlename']);
$pill = array('pending' => '', 'submitted' => 'warn', 'returned' => 'off', 'cleared' => 'on');
?>
<?php $this->load->view('tertiary/_style'); ?>
<style>
.tx-pill.warn{background:#fef3c7;color:#92400e}
.ob-unit{margin-bottom:14px}
.ob-kv{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:8px 16px;margin-bottom:10px}
.ob-kv div b{display:block;font-size:11.5px;text-transform:uppercase;color:#64748b}
</style>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div>
                <h1><i class="fa fa-user"></i> <?php echo $e($name); ?></h1>
                <p>
                    <a href="<?php echo site_url('tertiary/onboarding'); ?>"><i class="fa fa-arrow-left"></i> Freshers Registration</a>
                    · <span class="tx-code"><?php echo $e($student['admission_no']); ?></span>
                    · <?php echo $e(trim(($student['programme'] ?: '') . ' ' . ($student['level'] ? '(' . $student['level'] . ')' : ''))); ?>
                    <?php if (!empty($student['jamb_no'])) { ?> · JAMB <?php echo $e($student['jamb_no']); ?><?php } ?>
                </p>
            </div>
            <div class="tx-actions">
                <span class="tx-pill <?php echo $summary['complete'] ? 'on' : ($summary['submitted'] ? 'warn' : ''); ?>" style="font-size:13px;align-self:center">
                    <?php echo (int) $summary['cleared']; ?> / <?php echo (int) $summary['total']; ?> cleared
                </span>
                <a class="btn btn-default" href="<?php echo site_url('tertiary/onboarding/slip/' . (int) $student['id']); ?>" target="_blank" rel="noopener"><i class="fa fa-print"></i> Clearance slip</a>
                <a class="btn btn-default" href="<?php echo site_url('student/view/' . (int) $student['id']); ?>"><i class="fa fa-id-badge"></i> Student profile</a>
            </div>
        </div>

        <?php if ($can_edit && !$summary['complete'] && $units) { ?>
            <div class="tx-card" style="margin-bottom:14px">
                <?php echo form_open('tertiary/onboarding/review/' . (int) $student['id'], array('class' => 'tx-card-body', 'style' => 'display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between')); ?>
                    <input type="hidden" name="mode" value="bulk_clear">
                    <div>
                        <b>Quick bulk clear</b>
                        <span class="tx-muted"> — tick units completed in person and clear them together:</span>
                        <div style="display:flex;flex-wrap:wrap;gap:6px 14px;margin-top:6px">
                            <?php foreach ($units as $u) {
                                $rec = $records[(int) $u['id']] ?? null;
                                if ($rec && $rec['status'] === 'cleared') { continue; }
                            ?>
                                <label style="font-weight:500;margin:0">
                                    <input type="checkbox" name="unit_ids[]" value="<?php echo (int) $u['id']; ?>"> <?php echo $e($u['name']); ?>
                                </label>
                            <?php } ?>
                        </div>
                    </div>
                    <button class="btn btn-success btn-sm"><i class="fa fa-check"></i> Clear selected</button>
                <?php echo form_close(); ?>
            </div>
        <?php } ?>

        <?php foreach ($units as $u) {
            $uid = (int) $u['id'];
            $rec = $records[$uid] ?? null;
            $st = $rec ? $rec['status'] : 'pending';
            $d = $rec ? $rec['data'] : array();
        ?>
            <div class="tx-card ob-unit">
                <div class="tx-card-head">
                    <div>
                        <h3>
                            <?php echo $e($u['name']); ?>
                            <?php if ($u['kind'] === 'medical') { ?><span class="tx-pill" style="margin-left:6px">Medical form</span><?php } ?>
                            <?php if ($u['requires_upload']) { ?><span class="tx-pill" style="margin-left:4px">Upload required</span><?php } ?>
                        </h3>
                        <?php if ($u['description'] !== '') { ?><div class="tx-muted"><?php echo $e($u['description']); ?></div><?php } ?>
                    </div>
                    <span class="tx-pill <?php echo $pill[$st] ?? ''; ?>"><?php echo $e($statuses[$st] ?? $st); ?></span>
                </div>
                <div class="tx-card-body">
                    <?php if ($rec && ($d || !empty($rec['attachment']))) { ?>
                        <div class="ob-kv">
                            <?php if ($u['kind'] === 'medical') { ?>
                                <div><b>Blood group</b><?php echo $e($d['blood_group'] ?? '—'); ?></div>
                                <div><b>Genotype</b><?php echo $e($d['genotype'] ?? '—'); ?></div>
                                <div><b>Emergency contact</b><?php echo $e(trim(($d['emergency_name'] ?? '') . (!empty($d['emergency_phone']) ? ' (' . $d['emergency_phone'] . ')' : '')) ?: '—'); ?></div>
                                <div><b>Allergies</b><?php echo $e(($d['allergies'] ?? '') !== '' ? $d['allergies'] : 'None reported'); ?></div>
                                <div><b>Chronic conditions</b><?php echo $e(($d['conditions'] ?? '') !== '' ? $d['conditions'] : 'None reported'); ?></div>
                            <?php } else { ?>
                                <?php if (!empty($d['ref_no'])) { ?><div><b>Student reference / receipt</b><?php echo $e($d['ref_no']); ?></div><?php } ?>
                            <?php } ?>
                            <?php if (!empty($d['student_note'])) { ?><div><b>Student note</b><?php echo $e($d['student_note']); ?></div><?php } ?>
                            <?php if (!empty($rec['submitted_at'])) { ?><div><b>Submitted</b><?php echo $e(date('j M Y, g:ia', strtotime($rec['submitted_at']))); ?></div><?php } ?>
                            <?php if (!empty($rec['attachment'])) { ?>
                                <div><b>Attachment</b>
                                    <a class="btn btn-default btn-xs" href="<?php echo site_url('tertiary/onboarding/download/' . (int) $rec['id']); ?>"><i class="fa fa-download"></i> Download document</a>
                                </div>
                            <?php } ?>
                        </div>
                    <?php } else { ?>
                        <p class="tx-muted" style="margin:0 0 10px">No student submission yet.</p>
                    <?php } ?>

                    <?php if ($rec && ($rec['staff_ref'] || $rec['staff_note'] || $rec['reviewed_at'])) { ?>
                        <div class="tx-muted" style="margin-bottom:10px">
                            <?php if ($rec['staff_ref']) { ?><b>Official / clinic ref:</b> <span class="tx-code"><?php echo $e($rec['staff_ref']); ?></span> · <?php } ?>
                            <?php if ($rec['staff_note']) { ?><b>Staff note:</b> <?php echo $e($rec['staff_note']); ?> · <?php } ?>
                            <?php if ($rec['reviewed_at']) { ?>
                                <?php echo $e(trim(($rec['staff_name'] ?? '') . ' ' . ($rec['staff_surname'] ?? ''))); ?> on <?php echo $e(date('j M Y, g:ia', strtotime($rec['reviewed_at']))); ?>
                            <?php } ?>
                        </div>
                    <?php } ?>

                    <?php if ($can_edit) { ?>
                        <?php echo form_open('tertiary/onboarding/review/' . (int) $student['id'], array('style' => 'display:flex;flex-wrap:wrap;gap:8px;align-items:center;border-top:1px solid #eef1f5;padding-top:10px')); ?>
                            <input type="hidden" name="unit_id" value="<?php echo $uid; ?>">
                            <input name="staff_ref" class="form-control input-sm" style="max-width:200px" maxlength="80" value="<?php echo $e($rec['staff_ref'] ?? ''); ?>" placeholder="<?php echo $u['kind'] === 'medical' ? 'Clinic / Medical No.' : 'Clearance / Receipt Ref'; ?>" aria-label="Official reference">
                            <input name="staff_note" class="form-control input-sm" style="flex:1;min-width:220px" maxlength="255" value="<?php echo $e($rec['staff_note'] ?? ''); ?>" placeholder="Note or reason for returning (required if returning)" aria-label="Staff note">
                            <button name="decision" value="cleared" class="btn btn-success btn-sm"><i class="fa fa-check"></i> Clear</button>
                            <button name="decision" value="returned" class="btn btn-warning btn-sm"><i class="fa fa-undo"></i> Return</button>
                            <?php if ($st !== 'pending') { ?>
                                <button name="decision" value="pending" class="btn btn-default btn-sm">Reset</button>
                            <?php } ?>
                        <?php echo form_close(); ?>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>
    </section>
</div>
