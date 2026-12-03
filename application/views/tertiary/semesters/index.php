<?php
/* Sessions & Semesters (tertiary/Semesters). */
$e = function ($v) { return html_escape((string) $v); };
$fmt = function ($d) { return $d ? date('j M Y', strtotime($d)) : '—'; };
$names = array_column($sessions, 'session', 'id');
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div><h1><i class="fa fa-calendar"></i> Sessions &amp; Semesters</h1>
                <p>Current semester: <b><?php echo $current_semester ? $e($current_semester['name'] . ', ' . $current_semester['session']) : 'none yet'; ?></b>.
                   The current session is set in System Settings.</p></div>
            <form method="get" class="tx-filter" style="margin:0">
                <label for="semSession" class="tx-muted" style="margin:0">Session</label>
                <select id="semSession" name="session" class="form-control" onchange="this.form.submit()">
                    <?php foreach ($sessions as $s) { ?><option value="<?php echo (int) $s['id']; ?>"<?php echo (int) $s['id'] === $session_id ? ' selected' : ''; ?>><?php echo $e($s['session'] . ((int) $s['id'] === $current_session ? ' (current)' : '')); ?></option><?php } ?>
                </select>
            </form>
        </div>

        <div class="tx-grid-2">
            <?php foreach ($semesters as $s) { ?>
                <div class="tx-card">
                    <div class="tx-card-head">
                        <div><h3><?php echo $e($s['name']); ?> <?php if ($s['is_current']) { ?><span class="tx-pill on">current</span><?php } ?></h3>
                            <div class="tx-muted"><?php echo $e(isset($names[$s['session_id']]) ? $names[$s['session_id']] : ''); ?> · semester <?php echo (int) $s['number']; ?></div></div>
                        <div class="tx-row-actions">
                            <?php if ($can_edit) { ?><button type="button" class="btn btn-default btn-xs" data-toggle="modal" data-target="#semModal" data-sem='<?php echo $e(json_encode($s)); ?>'><i class="fa fa-pencil"></i> Dates</button>
                                <?php if (!$s['is_current']) { ?><?php echo form_open('tertiary/semesters/make_current/' . (int) $s['id'], array('class' => 'tx-inline')); ?><button class="btn btn-default btn-xs">Make current</button><?php echo form_close(); ?><?php } ?><?php } ?>
                        </div>
                    </div>
                    <table class="table tx-table"><tbody>
                        <?php foreach ($dates as $k => $label) { ?><tr><td class="tx-muted"><?php echo $e($label); ?></td><td><?php echo $e($fmt($s[$k])); ?></td></tr><?php } ?>
                    </tbody></table>
                </div>
            <?php } ?>
            <?php if ($can_edit && count($semesters) < 3) { ?>
                <button type="button" class="tx-empty" style="cursor:pointer;margin:0" data-toggle="modal" data-target="#semModal" data-new="1">
                    <i class="fa fa-plus-circle"></i><b>Add a semester</b><span>To <?php echo $e(isset($names[$session_id]) ? $names[$session_id] : 'this session'); ?>.</span></button>
            <?php } ?>
        </div>
    </section>
</div>

<div class="modal fade" id="semModal" tabindex="-1" role="dialog" aria-labelledby="semTitle">
    <div class="modal-dialog" role="document"><div class="modal-content">
        <?php echo form_open('tertiary/semesters/save'); ?>
        <div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button><h4 class="modal-title" id="semTitle">Semester</h4></div>
        <div class="modal-body">
            <input type="hidden" name="id"><input type="hidden" name="session_id" value="<?php echo (int) $session_id; ?>">
            <div class="row">
                <div class="col-sm-8 form-group"><label for="semName">Name</label><input id="semName" name="name" class="form-control" maxlength="60" placeholder="First Semester"></div>
                <div class="col-sm-4 form-group"><label for="semNo">Number</label><select id="semNo" name="number" class="form-control"><option value="1">1</option><option value="2">2</option><option value="3">3 (summer)</option></select></div>
            </div>
            <div class="row">
                <?php foreach ($dates as $k => $label) { ?><div class="col-sm-6 form-group"><label for="sem_<?php echo $k; ?>"><?php echo $e($label); ?></label><input type="date" id="sem_<?php echo $k; ?>" name="<?php echo $k; ?>" class="form-control"></div><?php } ?>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
        <?php echo form_close(); ?>
    </div></div>
</div>
<script>
$(function () {
    $('#semModal').on('show.bs.modal', function (ev) {
        var b = $(ev.relatedTarget), f = $(this).find('form')[0], s = b.data('sem');
        f.reset(); $(f).find('[name=id]').val('');
        if (s) { $.each(s, function (k, v) { var el = $(f).find('[name=' + k + ']'); if (el.length && k !== 'session_id') { el.val(v || ''); } }); }
    });
});
</script>
