<?php
/* Levels (tertiary/Levels). */
$e = function ($v) { return html_escape((string) $v); };
$next = $levels ? (int) end($levels)['rank'] + 1 : 1;
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-signal"></i> Levels</h1>
            <p>The years of study, in order. Each level is also a class everywhere else in the system (attendance, fees, CBT, ID cards).</p></div></div>
        <div class="tx-grid-2" style="grid-template-columns:minmax(0,2fr) minmax(280px,1fr);align-items:start">
            <div class="tx-card">
                <table class="table tx-table">
                    <thead><tr><th>Order</th><th>Level</th><th>Students</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($levels as $l) { $n = isset($students[(int) $l['id']]) ? $students[(int) $l['id']] : 0; ?>
                        <tr>
                            <td><?php echo (int) $l['rank']; ?></td>
                            <td><b><?php echo $e($l['name']); ?></b></td>
                            <td><?php echo $n; ?></td>
                            <td class="text-right"><div class="tx-row-actions" style="justify-content:flex-end">
                                <?php if ($can_edit) { ?><button type="button" class="btn btn-default btn-xs tx-edit-level" data-id="<?php echo (int) $l['id']; ?>" data-name="<?php echo $e($l['name']); ?>" data-rank="<?php echo (int) $l['rank']; ?>"><i class="fa fa-pencil"></i> Rename</button><?php } ?>
                                <?php if ($can_delete && !$n) { ?><?php echo form_open('tertiary/levels/delete/' . (int) $l['id'], array('class' => 'tx-inline', 'onsubmit' => "return confirm('Delete this level?')")); ?><button class="btn btn-link btn-xs text-danger">Delete</button><?php echo form_close(); ?><?php } ?>
                            </div></td>
                        </tr>
                    <?php } ?>
                    <?php if (!$levels) { ?><tr><td colspan="4" class="tx-muted">No levels yet.</td></tr><?php } ?>
                    </tbody>
                </table>
            </div>
            <?php if ($can_add || $can_edit) { ?>
            <div class="tx-card">
                <div class="tx-card-head"><h3 id="lvTitle">Add a level</h3></div>
                <?php echo form_open('tertiary/levels/save', array('id' => 'lvForm')); ?>
                <div class="tx-card-body">
                    <input type="hidden" name="id" value="">
                    <div class="form-group"><label for="lvName">Name</label><input id="lvName" name="name" class="form-control" required maxlength="40" placeholder="e.g. 500 Level, HND II, Spill-over"></div>
                    <div class="form-group"><label for="lvRank">Order</label><input id="lvRank" name="rank" type="number" min="1" max="20" class="form-control" value="<?php echo $next; ?>"></div>
                    <button class="btn btn-primary"><i class="fa fa-check"></i> Save</button>
                    <button type="button" class="btn btn-link" id="lvNew" hidden>Add a new one instead</button>
                </div>
                <?php echo form_close(); ?>
            </div>
            <?php } ?>
        </div>
    </section>
</div>
<script>
$(function () {
    var f = $('#lvForm');
    $('.tx-edit-level').on('click', function () {
        f.find('[name=id]').val($(this).data('id'));
        f.find('[name=name]').val($(this).data('name')).focus();
        f.find('[name=rank]').val($(this).data('rank'));
        $('#lvTitle').text('Rename level'); $('#lvNew').prop('hidden', false);
    });
    $('#lvNew').on('click', function () { f[0].reset(); f.find('[name=id]').val(''); $('#lvTitle').text('Add a level'); $(this).prop('hidden', true); });
});
</script>
