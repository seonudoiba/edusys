<div class="content-wrapper">
    <section class="content-header">
        <h1>
            <i class="fa fa-calendar"></i> <?php echo html_escape($title); ?>
        </h1>
    </section>

    <section class="content">
        <?php if ($this->session->flashdata('msg')) { ?>
            <?php echo $this->session->flashdata('msg'); ?>
            <?php $this->session->unset_userdata('msg'); ?>
        <?php } ?>

        <div class="row">
            <div class="col-md-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-search"></i> <?php echo $this->lang->line('filter') ?: 'Filter'; ?></h3>
                        <div class="box-tools pull-right">
                            <?php if ($this->rbac->hasPrivilege('academic_calendar', 'can_add')) { ?>
                                <a href="<?php echo site_url('admin/calendar/add'); ?>" class="btn btn-primary btn-sm">
                                    <i class="fa fa-plus"></i> <?php echo $this->lang->line('add_event') ?: 'Add Event'; ?>
                                </a>
                            <?php } ?>
                        </div>
                    </div>
                    <form method="get" action="<?php echo site_url('admin/calendar'); ?>">
                        <div class="box-body">
                            <div class="row">
                                <div class="col-sm-3">
                                    <div class="form-group">
                                        <label for="filter_type"><?php echo $this->lang->line('type') ?: 'Type'; ?></label>
                                        <select name="type" id="filter_type" class="form-control">
                                            <option value=""><?php echo $this->lang->line('all') ?: 'All'; ?></option>
                                            <?php foreach ($types as $k => $label) { ?>
                                                <option value="<?php echo html_escape($k); ?>" <?php echo ($filters['type'] === $k) ? 'selected' : ''; ?>>
                                                    <?php echo html_escape($label); ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-sm-3">
                                    <div class="form-group">
                                        <label for="filter_audience"><?php echo $this->lang->line('audience') ?: 'Audience'; ?></label>
                                        <select name="audience" id="filter_audience" class="form-control">
                                            <option value=""><?php echo $this->lang->line('all') ?: 'All'; ?></option>
                                            <?php foreach ($audiences as $k => $label) { ?>
                                                <option value="<?php echo html_escape($k); ?>" <?php echo ($filters['audience'] === $k) ? 'selected' : ''; ?>>
                                                    <?php echo html_escape($label); ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-sm-2">
                                    <div class="form-group">
                                        <label for="filter_from_date"><?php echo $this->lang->line('start_date') ?: 'Start Date'; ?></label>
                                        <input type="text" name="from_date" id="filter_from_date" class="form-control date" autocomplete="off"
                                               value="<?php echo html_escape($filters['from_date_raw']); ?>">
                                    </div>
                                </div>
                                <div class="col-sm-2">
                                    <div class="form-group">
                                        <label for="filter_to_date"><?php echo $this->lang->line('end_date') ?: 'End Date'; ?></label>
                                        <input type="text" name="to_date" id="filter_to_date" class="form-control date" autocomplete="off"
                                               value="<?php echo html_escape($filters['to_date_raw']); ?>">
                                    </div>
                                </div>
                                <div class="col-sm-2">
                                    <div class="form-group">
                                        <label class="displayblock">&nbsp;</label>
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            <i class="fa fa-search"></i> <?php echo $this->lang->line('filter') ?: 'Filter'; ?>
                                        </button>
                                        <a href="<?php echo site_url('admin/calendar'); ?>" class="btn btn-default btn-sm">
                                            <?php echo $this->lang->line('reset') ?: 'Reset'; ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-5">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-calendar"></i> <?php echo html_escape($title); ?></h3>
                    </div>
                    <div class="box-body">
                        <div id="academic_calendar_grid"></div>
                    </div>
                </div>
            </div>

            <div class="col-md-7">
                <div class="box box-primary">
                    <div class="box-header ptbnull">
                        <h3 class="box-title titlefix"><?php echo $this->lang->line('event_list') ?: 'Event List'; ?></h3>
                    </div>
                    <div class="box-body">
                        <div class="download_label"><?php echo html_escape($title); ?></div>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered table-hover example">
                                <thead>
                                    <tr>
                                        <th><?php echo $this->lang->line('title') ?: 'Title'; ?></th>
                                        <th><?php echo $this->lang->line('type') ?: 'Type'; ?></th>
                                        <th><?php echo $this->lang->line('audience') ?: 'Audience'; ?></th>
                                        <th><?php echo $this->lang->line('start_date') ?: 'Start Date'; ?></th>
                                        <th><?php echo $this->lang->line('end_date') ?: 'End Date'; ?></th>
                                        <th class="text-right noExport"><?php echo $this->lang->line('action') ?: 'Action'; ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($events as $ev) {
                                        $color = isset($type_colors[$ev['type']]) ? $type_colors[$ev['type']] : '#3c8dbc';
                                        $type_label = isset($types[$ev['type']]) ? $types[$ev['type']] : $ev['type'];
                                        $aud_label = isset($audiences[$ev['audience']]) ? $audiences[$ev['audience']] : $ev['audience'];
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo html_escape($ev['title']); ?></strong>
                                                <?php if (!empty($ev['description'])) { ?>
                                                    <br><small class="text-muted"><?php echo html_escape(mb_strimwidth($ev['description'], 0, 90, '...')); ?></small>
                                                <?php } ?>
                                            </td>
                                            <td>
                                                <span class="label" style="background-color: <?php echo html_escape($color); ?>;">
                                                    <?php echo html_escape($type_label); ?>
                                                </span>
                                            </td>
                                            <td><?php echo html_escape($aud_label); ?></td>
                                            <td><?php echo html_escape($this->customlib->dateformat($ev['start_date'])); ?></td>
                                            <td><?php echo html_escape($this->customlib->dateformat($ev['end_date'])); ?></td>
                                            <td class="mailbox-date pull-right no-print">
                                                <?php if ($this->rbac->hasPrivilege('academic_calendar', 'can_edit')) { ?>
                                                    <a href="<?php echo site_url('admin/calendar/edit/' . (int) $ev['id']); ?>"
                                                       class="btn btn-default btn-xs" data-toggle="tooltip"
                                                       title="<?php echo $this->lang->line('edit') ?: 'Edit'; ?>">
                                                        <i class="fa fa-pencil"></i>
                                                    </a>
                                                <?php } ?>
                                                <?php if ($this->rbac->hasPrivilege('academic_calendar', 'can_delete')) { ?>
                                                    <a href="<?php echo site_url('admin/calendar/delete/' . (int) $ev['id']); ?>"
                                                       class="btn btn-default btn-xs" data-toggle="tooltip"
                                                       title="<?php echo $this->lang->line('delete') ?: 'Delete'; ?>"
                                                       onclick="return confirm('<?php echo html_escape($this->lang->line('delete_confirm') ?: 'Are you sure you want to delete this item?'); ?>');">
                                                        <i class="fa fa-remove"></i>
                                                    </a>
                                                <?php } ?>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script type="text/javascript">
$(document).ready(function () {
    $('#academic_calendar_grid').fullCalendar({
        header: {
            left: 'prev,next today',
            center: 'title',
            right: 'month,agendaWeek'
        },
        firstDay: typeof start_week !== 'undefined' ? start_week : 1,
        defaultView: 'month',
        editable: false,
        eventLimit: true,
        events: {
            url: '<?php echo site_url('admin/calendar/events_json'); ?>',
            data: function () {
                return {
                    type: $('#filter_type').val(),
                    audience: $('#filter_audience').val()
                };
            }
        },
        eventRender: function (event, element) {
            if (event.description) {
                element.attr('title', event.title + ' - ' + event.description);
                element.attr('data-toggle', 'tooltip');
            }
        }
    });
});
</script>
