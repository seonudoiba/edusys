<?php
/* Lecture Timetable (tertiary/Timetable): the week by day, filters, add or change a slot with clash checks. */
$e = function ($v) { return html_escape((string) $v); };
$by_day = array();
foreach ($slots as $s) {
    $by_day[(int) $s['day']][] = $s;
}
$days = Tx_timetable::DAYS;
foreach (array(6, 7) as $weekend) { // Saturday and Sunday only when something is on
    if (empty($by_day[$weekend])) {
        unset($days[$weekend]);
    }
}
$q = array_filter(array('semester' => $sem['id'] ?? null, 'level' => $f['level'], 'programme' => $f['programme'], 'staff' => $f['staff'], 'venue' => $f['venue']));
$x = $edit ?: array('id' => 0, 'course_id' => 0, 'day' => 1, 'start_time' => '08:00', 'end_time' => '10:00', 'venue_id' => 0, 'staff_id' => 0, 'kind' => 'lecture', 'note' => '');
$this_sem = array_flip(array_map('intval', array_column($courses, 'id')));
?>
<?php $this->load->view('tertiary/_style'); ?>
<style>
.tt-week{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:16px}
.tt-day{background:#fff;border:1px solid #e5e9f0;border-radius:12px;padding:10px;min-height:120px}
.tt-day h4{margin:0 0 8px;font-size:13px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:#475569}
.tt-slot{border-left:4px solid #2563eb;background:#f8fafc;border-radius:8px;padding:7px 9px;margin-bottom:7px;font-size:12.5px;line-height:1.35}
.tt-slot.tutorial{border-color:#16a34a}.tt-slot.practical{border-color:#d97706}
.tt-slot b{display:block;font-size:13px}
.tt-slot .tm{font-weight:700;color:#0f172a}
.tt-slot a{font-size:11.5px}
</style>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <?php if ($warnings) { ?><div class="alert alert-warning"><ul style="margin:0;padding-left:18px"><?php foreach ($warnings as $w) { ?><li><?php echo $e($w); ?></li><?php } ?></ul></div><?php } ?>
        <div class="tx-head">
            <div><h1><i class="fa fa-calendar"></i> Lecture Timetable</h1><p><?php echo $sem ? $e($sem['session'] . ' · ' . $sem['name']) : 'No current semester: set one in Sessions & Semesters.'; ?></p></div>
            <div class="tx-actions"><a class="btn btn-default" href="<?php echo site_url('tertiary/timetable?' . http_build_query(array('semester' => $sem['id'] ?? null, 'staff' => 'me'))); ?>">My teaching</a>
                <?php if ($sem) { ?><a class="btn btn-default" target="_blank" rel="noopener" href="<?php echo site_url('tertiary/timetable/printable?' . http_build_query($q)); ?>"><i class="fa fa-print"></i> Print</a><?php } ?></div>
        </div>
        <form method="get" class="tx-filter">
            <select name="semester" class="form-control" aria-label="Semester"><?php foreach ($semesters as $s) { ?><option value="<?php echo (int) $s['id']; ?>"<?php echo (int) $s['id'] === (int) ($sem['id'] ?? 0) ? ' selected' : ''; ?>><?php echo $e($s['session'] . ' · ' . $s['name']); ?></option><?php } ?></select>
            <select name="level" class="form-control" aria-label="Level"><option value="">All levels</option><?php foreach ($levels as $l) { ?><option value="<?php echo (int) $l['id']; ?>"<?php echo (int) $l['id'] === $f['level'] ? ' selected' : ''; ?>><?php echo $e($l['name']); ?></option><?php } ?></select>
            <select name="programme" class="form-control" aria-label="Programme"><option value="">All programmes</option><?php foreach ($programmes as $p) { ?><option value="<?php echo (int) $p['id']; ?>"<?php echo (int) $p['id'] === $f['programme'] ? ' selected' : ''; ?>><?php echo $e($p['name']); ?></option><?php } ?></select>
            <select name="staff" class="form-control" aria-label="Lecturer"><option value="">All lecturers</option><?php foreach ($staff as $id => $name) { ?><option value="<?php echo (int) $id; ?>"<?php echo (int) $id === $f['staff'] ? ' selected' : ''; ?>><?php echo $e($name); ?></option><?php } ?></select>
            <select name="venue" class="form-control" aria-label="Venue"><option value="">All venues</option><?php foreach ($venues as $v) { ?><option value="<?php echo (int) $v['id']; ?>"<?php echo (int) $v['id'] === $f['venue'] ? ' selected' : ''; ?>><?php echo $e($v['name']); ?></option><?php } ?></select>
            <button class="btn btn-default"><i class="fa fa-filter"></i> Show</button>
        </form>
        <?php if ($sem && !$slots) { ?><div class="tx-empty"><i class="fa fa-calendar"></i><b>Nothing on the timetable<?php echo array_filter(array($f['level'], $f['programme'], $f['staff'], $f['venue'])) ? ' for this choice' : ' yet'; ?></b><span>Add lectures below. Levels and programmes show the courses of their curriculum this semester.</span></div><?php } ?>
        <?php if ($slots) { ?>
        <div class="tt-week">
            <?php foreach ($days as $d => $dname) { ?>
                <div class="tt-day"><h4><?php echo $e($dname); ?></h4>
                    <?php foreach ($by_day[$d] ?? array() as $s) { ?>
                        <div class="tt-slot <?php echo $e($s['kind']); ?>"><span class="tm"><?php echo $e(Tx_timetable::hm($s['start_time']) . '–' . Tx_timetable::hm($s['end_time'])); ?></span>
                            <b><?php echo $e($s['code']); ?><?php echo $s['kind'] !== 'lecture' ? ' · ' . $e(Tx_timetable::KINDS[$s['kind']]) : ''; ?></b>
                            <?php echo $e($s['venue'] ?: 'No venue'); ?><br><span class="tx-muted"><?php echo $e(trim($s['staff_name'] . ' ' . $s['staff_surname'])); ?></span>
                            <?php if ($can_edit || $can_delete) { ?><div>
                                <?php if ($can_edit) { ?><a href="<?php echo site_url('tertiary/timetable?' . http_build_query($q + array('edit' => (int) $s['id']))); ?>#ttForm">Change</a><?php } ?>
                                <?php if ($can_delete) { echo form_open('tertiary/timetable/delete/' . (int) $s['id'], array('class' => 'tx-inline', 'onsubmit' => "return confirm('Remove this from the timetable?')")); ?> · <button class="btn btn-link btn-xs" style="padding:0;font-size:11.5px">Remove</button><?php echo form_close(); } ?>
                            </div><?php } ?>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
        <?php } ?>
        <?php if ($sem && ($x['id'] ? $can_edit : $can_add)) { ?>
        <div class="tx-card" id="ttForm"><div class="tx-card-head"><h3><?php echo $x['id'] ? 'Change this slot' : 'Add to the timetable'; ?></h3></div>
            <?php echo form_open('tertiary/timetable/save', array('class' => 'tx-card-body')); ?>
                <input type="hidden" name="id" value="<?php echo (int) $x['id']; ?>"><input type="hidden" name="semester" value="<?php echo (int) $sem['id']; ?>">
                <div class="row">
                    <div class="col-md-4 form-group"><label for="ttC">Course</label>
                        <select id="ttC" name="course_id" class="form-control" required><option value="">Choose…</option>
                            <optgroup label="<?php echo $e($sem['name']); ?> courses"><?php foreach ($courses as $c) { ?><option value="<?php echo (int) $c['id']; ?>"<?php echo (int) $c['id'] === (int) $x['course_id'] ? ' selected' : ''; ?>><?php echo $e($c['code'] . ' · ' . $c['title']); ?></option><?php } ?></optgroup>
                            <optgroup label="Other courses"><?php foreach ($all_courses as $c) { if (isset($this_sem[(int) $c['id']])) { continue; } ?><option value="<?php echo (int) $c['id']; ?>"<?php echo (int) $c['id'] === (int) $x['course_id'] ? ' selected' : ''; ?>><?php echo $e($c['code'] . ' · ' . $c['title']); ?></option><?php } ?></optgroup>
                        </select></div>
                    <div class="col-md-2 form-group"><label for="ttD">Day</label><select id="ttD" name="day" class="form-control"><?php foreach (Tx_timetable::DAYS as $d => $dname) { ?><option value="<?php echo $d; ?>"<?php echo $d === (int) $x['day'] ? ' selected' : ''; ?>><?php echo $e($dname); ?></option><?php } ?></select></div>
                    <div class="col-md-2 col-xs-6 form-group"><label for="ttS">Start</label><input id="ttS" type="time" name="start_time" class="form-control" required value="<?php echo $e(substr($x['start_time'], 0, 5)); ?>"></div>
                    <div class="col-md-2 col-xs-6 form-group"><label for="ttE">End</label><input id="ttE" type="time" name="end_time" class="form-control" required value="<?php echo $e(substr($x['end_time'], 0, 5)); ?>"></div>
                    <div class="col-md-2 form-group"><label for="ttK">Kind</label><select id="ttK" name="kind" class="form-control"><?php foreach (Tx_timetable::KINDS as $k => $label) { ?><option value="<?php echo $e($k); ?>"<?php echo $k === $x['kind'] ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?></select></div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group"><label for="ttV">Venue</label><select id="ttV" name="venue_id" class="form-control"><option value="">No venue yet</option><?php foreach ($venues as $v) { ?><option value="<?php echo (int) $v['id']; ?>"<?php echo (int) $v['id'] === (int) $x['venue_id'] ? ' selected' : ''; ?>><?php echo $e($v['name'] . ' (' . (int) $v['capacity'] . ')'); ?></option><?php } ?></select></div>
                    <div class="col-md-4 form-group"><label for="ttL">Lecturer</label><select id="ttL" name="staff_id" class="form-control"><option value="">Choose…</option><?php foreach ($staff as $id => $name) { ?><option value="<?php echo (int) $id; ?>"<?php echo (int) $id === (int) $x['staff_id'] ? ' selected' : ''; ?>><?php echo $e($name); ?></option><?php } ?></select><span class="help-block">Filled in from Course Allocation when you choose the course.</span></div>
                    <div class="col-md-4 form-group"><label for="ttN">Note</label><input id="ttN" name="note" class="form-control" maxlength="150" value="<?php echo $e($x['note']); ?>" placeholder="e.g. Group A"></div>
                </div>
                <button class="btn btn-primary"><?php echo $x['id'] ? 'Save' : 'Add'; ?></button> <?php if ($x['id']) { ?><a class="btn btn-link" href="<?php echo site_url('tertiary/timetable?' . http_build_query($q)); ?>">Cancel</a><?php } ?>
                <span class="tx-muted">A venue or lecturer already busy then is refused; students taking both courses is a warning.</span>
            <?php echo form_close(); ?></div>
        <script>
        (function () {
            var leads = <?php echo json_encode((object) $leads); ?>, c = document.getElementById('ttC'), l = document.getElementById('ttL');
            c.addEventListener('change', function () { if (leads[c.value] && !l.value) { l.value = leads[c.value]; } });
        }());
        </script>
        <?php } ?>
    </section>
</div>
