<?php
$start_val = set_value('start_date', !empty($event['start_date']) ? $this->customlib->dateformat($event['start_date']) : '');
$end_val   = set_value('end_date', !empty($event['end_date']) ? $this->customlib->dateformat($event['end_date']) : '');
$type_val  = set_value('type', !empty($event['type']) ? $event['type'] : 'event');
$aud_val   = set_value('audience', !empty($event['audience']) ? $event['audience'] : 'all');
$title_val = set_value('title', !empty($event['title']) ? $event['title'] : '');
$desc_val  = set_value('description', !empty($event['description']) ? $event['description'] : '');
?>

<?php echo $this->customlib->getCSRF(); ?>

<div class="form-group">
    <label for="title"><?php echo $this->lang->line('title') ?: 'Title'; ?></label><small class="req"> *</small>
    <input type="text" id="title" name="title" class="form-control" maxlength="200"
           value="<?php echo html_escape($title_val); ?>" autofocus>
    <span class="text-danger"><?php echo form_error('title'); ?></span>
</div>

<div class="row">
    <div class="col-sm-6">
        <div class="form-group">
            <label for="start_date"><?php echo $this->lang->line('start_date') ?: 'Start Date'; ?></label><small class="req"> *</small>
            <input type="text" id="start_date" name="start_date" class="form-control date" autocomplete="off"
                   value="<?php echo html_escape($start_val); ?>">
            <span class="text-danger"><?php echo form_error('start_date'); ?></span>
        </div>
    </div>
    <div class="col-sm-6">
        <div class="form-group">
            <label for="end_date"><?php echo $this->lang->line('end_date') ?: 'End Date'; ?></label>
            <input type="text" id="end_date" name="end_date" class="form-control date" autocomplete="off"
                   value="<?php echo html_escape($end_val); ?>">
            <span class="text-danger"><?php echo form_error('end_date'); ?></span>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-sm-6">
        <div class="form-group">
            <label for="type"><?php echo $this->lang->line('type') ?: 'Type'; ?></label><small class="req"> *</small>
            <select id="type" name="type" class="form-control">
                <?php foreach ($types as $k => $label) { ?>
                    <option value="<?php echo html_escape($k); ?>" <?php echo ($type_val === $k) ? 'selected' : ''; ?>>
                        <?php echo html_escape($label); ?>
                    </option>
                <?php } ?>
            </select>
            <span class="text-danger"><?php echo form_error('type'); ?></span>
        </div>
    </div>
    <div class="col-sm-6">
        <div class="form-group">
            <label for="audience"><?php echo $this->lang->line('audience') ?: 'Audience'; ?></label><small class="req"> *</small>
            <select id="audience" name="audience" class="form-control">
                <?php foreach ($audiences as $k => $label) { ?>
                    <option value="<?php echo html_escape($k); ?>" <?php echo ($aud_val === $k) ? 'selected' : ''; ?>>
                        <?php echo html_escape($label); ?>
                    </option>
                <?php } ?>
            </select>
            <span class="text-danger"><?php echo form_error('audience'); ?></span>
        </div>
    </div>
</div>

<div class="form-group">
    <label for="description"><?php echo $this->lang->line('description') ?: 'Description'; ?></label>
    <textarea id="description" name="description" class="form-control" rows="4"><?php echo html_escape($desc_val); ?></textarea>
    <span class="text-danger"><?php echo form_error('description'); ?></span>
</div>
