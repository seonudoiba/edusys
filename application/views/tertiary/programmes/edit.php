<?php
/* Add or edit a programme (tertiary/Programmes::edit). */
$e = function ($v) { return html_escape((string) $v); };
$entry = array_filter(array_map('intval', explode(',', (string) $p['entry_level_ids'])));
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-graduation-cap"></i> <?php echo $e($title); ?></h1>
            <p><a href="<?php echo site_url('tertiary/programmes'); ?>"><i class="fa fa-arrow-left"></i> <?php echo $e(Institution::term('programmes')); ?></a></p></div></div>
        <div class="tx-card" style="max-width:860px">
            <?php echo form_open('tertiary/programmes/edit/' . (int) $id); ?>
            <div class="tx-card-body">
                <div class="row">
                    <div class="col-md-6 form-group"><label for="pDept">Department</label>
                        <select id="pDept" name="department_id" class="form-control" required>
                            <option value="">Choose…</option>
                            <?php foreach ($departments as $did => $label) { ?><option value="<?php echo (int) $did; ?>"<?php echo (int) $p['department_id'] === $did ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?>
                        </select></div>
                    <div class="col-md-6 form-group"><label for="pName">Name</label>
                        <input id="pName" name="name" class="form-control" required maxlength="150" value="<?php echo $e($p['name']); ?>" placeholder="B.Sc Computer Science"></div>
                </div>
                <div class="row">
                    <div class="col-md-3 form-group"><label for="pCode">Code</label>
                        <input id="pCode" name="code" class="form-control" required maxlength="20" value="<?php echo $e($p['code']); ?>" placeholder="BSC-CSC"></div>
                    <div class="col-md-3 form-group"><label for="pAward">Award</label>
                        <select id="pAward" name="award" class="form-control"><option value="">—</option>
                            <?php foreach ($awards as $a) { ?><option<?php echo $p['award'] === $a ? ' selected' : ''; ?>><?php echo $e($a); ?></option><?php } ?></select></div>
                    <div class="col-md-6 form-group"><label for="pTitle">Full title of the award</label>
                        <?php if (!empty($award_titles_enabled)) { ?>
                            <div class="input-group">
                                <select id="pTitle" name="award_title_id" class="form-control">
                                    <option value="">—</option>
                                    <?php foreach ($award_titles as $at) { ?>
                                        <option value="<?php echo (int) $at['id']; ?>"<?php echo (int) ($p['award_title_id'] ?? 0) === (int) $at['id'] ? ' selected' : ''; ?>><?php echo $e($at['title']); ?></option>
                                    <?php } ?>
                                </select>
                                <?php if (!empty($can_add_award_title)) { ?>
                                    <span class="input-group-btn">
                                        <button type="button" class="btn btn-default" data-toggle="modal" data-target="#txAwardTitleModal" title="Create a new full title of the award"><i class="fa fa-plus"></i> New</button>
                                    </span>
                                <?php } ?>
                            </div>
                        <?php } else { ?>
                            <input id="pTitle" name="award_title" class="form-control" maxlength="200" value="<?php echo $e($p['award_title']); ?>" placeholder="Bachelor of Science (Computer Science)">
                        <?php } ?>
                        <span class="help-block">As printed on results, the notification of result and the transcript.</span></div>
                </div>
                <div class="row">
                    <div class="col-md-3 form-group"><label for="pMode">Study mode</label>
                        <select id="pMode" name="study_mode" class="form-control"><?php foreach ($modes as $k => $label) { ?><option value="<?php echo $e($k); ?>"<?php echo $p['study_mode'] === $k ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?></select></div>
                    <div class="col-md-3 form-group"><label for="pYears">Duration (years)</label>
                        <input id="pYears" name="duration_years" type="number" min="1" max="8" class="form-control" value="<?php echo (int) $p['duration_years']; ?>"></div>
                    <div class="col-md-3 form-group"><label for="pFirst">First level</label>
                        <select id="pFirst" name="first_level_id" class="form-control"><?php foreach ($levels as $l) { ?><option value="<?php echo (int) $l['id']; ?>"<?php echo (int) $p['first_level_id'] === (int) $l['id'] ? ' selected' : ''; ?>><?php echo $e($l['name']); ?></option><?php } ?></select></div>
                    <div class="col-md-3 form-group"><label for="pCredits">Units to graduate</label>
                        <input id="pCredits" name="min_credits" type="number" min="0" class="form-control" value="<?php echo (int) $p['min_credits']; ?>"><span class="help-block">0 = not checked.</span></div>
                </div>
                <div class="form-group"><label>Students can be admitted into</label>
                    <div style="display:flex;flex-wrap:wrap;gap:6px 14px">
                        <?php foreach ($levels as $l) { ?><label style="font-weight:500;margin:0"><input type="checkbox" name="entry_level_ids[]" value="<?php echo (int) $l['id']; ?>"<?php echo in_array((int) $l['id'], $entry, true) ? ' checked' : ''; ?>> <?php echo $e($l['name']); ?></label><?php } ?>
                    </div>
                    <span class="help-block">The first level for normal entry; tick 200 Level too if the programme takes direct entry students.</span></div>
                <?php if ($scales) { ?>
                <div class="form-group"><label for="pScale">Grading scale</label>
                    <select id="pScale" name="grading_scale_id" class="form-control" style="max-width:420px"><option value="">The school's default</option>
                        <?php foreach ($scales as $s) { ?><option value="<?php echo (int) $s['id']; ?>"<?php echo (int) ($p['grading_scale_id'] ?? 0) === (int) $s['id'] ? ' selected' : ''; ?>><?php echo $e($s['name'] . ($s['is_default'] ? ' (default)' : '')); ?></option><?php } ?></select></div>
                <?php } ?>
                <div class="row">
                    <div class="col-md-6 form-group"><label for="pVer">Curriculum version</label>
                        <input id="pVer" name="curriculum_version" class="form-control" maxlength="20" value="<?php echo $e($p['curriculum_version']); ?>" placeholder="e.g. 2024 (CCMAS)">
                        <span class="help-block">New students follow this version; students already admitted stay on theirs.</span></div>
                    <div class="col-md-6 form-group"><label>&nbsp;</label><div class="checkbox" style="margin:6px 0 0"><label><input type="checkbox" name="active" value="1"<?php echo $p['active'] ? ' checked' : ''; ?>> Active (open for new students)</label></div></div>
                </div>
            </div>
            <div class="tx-card-head" style="border-top:1px solid #eef1f5;border-bottom:0;justify-content:flex-end">
                <a class="btn btn-default" href="<?php echo site_url('tertiary/programmes'); ?>">Cancel</a>
                <button class="btn btn-primary"><i class="fa fa-check"></i> Save programme</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </section>
</div>
<?php if (!empty($award_titles_enabled) && !empty($can_add_award_title)) { ?>
<div class="modal fade" id="txAwardTitleModal" tabindex="-1" role="dialog" aria-labelledby="txAwardTitleModalLabel">
    <div class="modal-dialog" role="document"><div class="modal-content">
        <form id="txAwardTitleForm">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
                <h4 class="modal-title" id="txAwardTitleModalLabel">New full title of the award</h4>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger" id="txAwardTitleErr" style="display:none"></div>
                <div class="form-group" style="margin-bottom:0">
                    <label for="txNewAwardTitle">Full title of the award</label>
                    <input id="txNewAwardTitle" name="title" class="form-control" required maxlength="200" placeholder="Bachelor of Science (Computer Science)">
                    <span class="help-block" style="margin-bottom:0">Saved to the school's list and selected for this programme.</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="txAwardTitleSaveBtn"><i class="fa fa-check"></i> Save &amp; select</button>
            </div>
        </form>
    </div></div>
</div>
<script>
$(function () {
    var saveUrl = <?php echo json_encode(site_url('tertiary/programmes/save_award_title')); ?>;
    var csrfName = <?php echo json_encode($this->security->get_csrf_token_name()); ?>;
    var csrfHash = <?php echo json_encode($this->security->get_csrf_hash()); ?>;
    var $modal = $('#txAwardTitleModal'), $form = $('#txAwardTitleForm'), $input = $('#txNewAwardTitle'),
        $err = $('#txAwardTitleErr'), $btn = $('#txAwardTitleSaveBtn'), $select = $('#pTitle');

    function syncCsrf(res) {
        if (res && res.csrf_name && res.csrf_hash) {
            csrfName = res.csrf_name;
            csrfHash = res.csrf_hash;
            $('input[name="' + csrfName + '"]').val(csrfHash);
        }
    }

    function insertAndSelect(id, title) {
        var val = String(id), $existing = $select.find('option').filter(function () { return this.value === val; });
        if (!$existing.length) {
            $select.append($('<option></option>').val(val).text(title));
            var $first = $select.find('option[value=""]').detach();
            var $opts = $select.find('option').sort(function (a, b) {
                return a.text.localeCompare(b.text, undefined, { sensitivity: 'base' });
            });
            $select.empty().append($first).append($opts);
        } else {
            $existing.text(title);
        }
        $select.val(val).trigger('change');
    }

    $modal.on('shown.bs.modal', function () {
        $err.hide().empty();
        $form[0].reset();
        $input.trigger('focus');
    });

    $form.on('submit', function (ev) {
        ev.preventDefault();
        var title = $.trim($input.val());
        if (!title) {
            $err.text('Enter the full title of the award.').show();
            $input.trigger('focus');
            return;
        }
        $err.hide().empty();
        $btn.prop('disabled', true);
        var data = { title: title };
        if (csrfName) { data[csrfName] = csrfHash; }
        $.ajax({
            url: saveUrl,
            type: 'POST',
            dataType: 'json',
            data: data
        }).done(function (res) {
            syncCsrf(res);
            if (res && res.ok) {
                insertAndSelect(res.id, res.title);
                $modal.modal('hide');
            } else {
                $err.text((res && res.error) || 'Could not save award title.').show();
            }
        }).fail(function (xhr) {
            var res = xhr.responseJSON;
            syncCsrf(res);
            if (res && res.existing && res.existing.id) {
                var $use = $('<button type="button" class="btn btn-link btn-xs" style="padding:0 0 0 6px;font-weight:700">Select it</button>');
                $use.on('click', function () {
                    insertAndSelect(res.existing.id, res.existing.title);
                    $modal.modal('hide');
                });
                $err.text(res.error + ' ').append($use).show();
            } else {
                $err.text((res && res.error) || 'Could not save award title.').show();
            }
        }).always(function () {
            $btn.prop('disabled', false);
        });
    });
});
</script>
<?php } ?>
