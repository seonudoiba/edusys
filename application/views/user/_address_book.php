<?php
$is_editing  = !empty($edit_address);
$show_form   = $is_editing ? !empty($can_edit) : !empty($can_add);
$id_val      = $is_editing ? (int) $edit_address['id'] : (int) set_value('id', 0);
$label_val   = set_value('label', $is_editing ? $edit_address['label'] : '');
$line1_val   = set_value('line1', $is_editing ? $edit_address['line1'] : '');
$line2_val   = set_value('line2', $is_editing ? $edit_address['line2'] : '');
$city_val    = set_value('city', $is_editing ? $edit_address['city'] : '');
$state_val   = set_value('state', $is_editing ? $edit_address['state'] : '');
$postal_val  = set_value('postal_code', $is_editing ? $edit_address['postal_code'] : '');
$country_val = set_value('country', $is_editing ? $edit_address['country'] : 'NG');
$phone_val   = set_value('phone', $is_editing ? $edit_address['phone'] : '');
$def_val     = (int) set_value('is_default', $is_editing ? $edit_address['is_default'] : 0);
?>

<div class="content-wrapper">
    <section class="content-header">
        <h1>
            <i class="fa fa-map-marker"></i> <?php echo html_escape($title); ?>
        </h1>
    </section>

    <section class="content">
        <?php if ($this->session->flashdata('msg')) { ?>
            <?php echo $this->session->flashdata('msg'); ?>
            <?php $this->session->unset_userdata('msg'); ?>
        <?php } ?>

        <div class="row">
            <?php if ($show_form) { ?>
                <div class="col-md-4">
                    <div class="box box-primary">
                        <div class="box-header with-border">
                            <h3 class="box-title">
                                <?php echo $is_editing ? ($this->lang->line('edit') ?: 'Edit') : ($this->lang->line('add') ?: 'Add'); ?>
                                <?php echo html_escape($title); ?>
                            </h3>
                            <?php if ($is_editing) { ?>
                                <div class="box-tools pull-right">
                                    <a href="<?php echo site_url($action_base); ?>" class="btn btn-default btn-xs">
                                        <?php echo $this->lang->line('cancel') ?: 'Cancel'; ?>
                                    </a>
                                </div>
                            <?php } ?>
                        </div>
                        <form action="<?php echo site_url($save_url); ?>" method="post" accept-charset="utf-8">
                            <div class="box-body">
                                <?php echo $this->customlib->getCSRF(); ?>
                                <input type="hidden" name="id" value="<?php echo $id_val > 0 ? $id_val : ''; ?>">

                                <div class="form-group">
                                    <label for="addr_label"><?php echo $this->lang->line('address_label') ?: 'Label'; ?></label><small class="req"> *</small>
                                    <input type="text" id="addr_label" name="label" class="form-control" maxlength="50"
                                           placeholder="Home, Work, Campus..." value="<?php echo html_escape($label_val); ?>">
                                    <span class="text-danger"><?php echo form_error('label'); ?></span>
                                </div>

                                <div class="form-group">
                                    <label for="addr_line1"><?php echo $this->lang->line('address_line_1') ?: 'Address Line 1'; ?></label><small class="req"> *</small>
                                    <input type="text" id="addr_line1" name="line1" class="form-control" maxlength="255"
                                           value="<?php echo html_escape($line1_val); ?>">
                                    <span class="text-danger"><?php echo form_error('line1'); ?></span>
                                </div>

                                <div class="form-group">
                                    <label for="addr_line2"><?php echo $this->lang->line('address_line_2') ?: 'Address Line 2'; ?></label>
                                    <input type="text" id="addr_line2" name="line2" class="form-control" maxlength="255"
                                           value="<?php echo html_escape($line2_val); ?>">
                                    <span class="text-danger"><?php echo form_error('line2'); ?></span>
                                </div>

                                <div class="row">
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label for="addr_city"><?php echo $this->lang->line('city') ?: 'City'; ?></label><small class="req"> *</small>
                                            <input type="text" id="addr_city" name="city" class="form-control" maxlength="100"
                                                   value="<?php echo html_escape($city_val); ?>">
                                            <span class="text-danger"><?php echo form_error('city'); ?></span>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label for="addr_state"><?php echo $this->lang->line('state') ?: 'State'; ?></label>
                                            <input type="text" id="addr_state" name="state" class="form-control" maxlength="100"
                                                   value="<?php echo html_escape($state_val); ?>">
                                            <span class="text-danger"><?php echo form_error('state'); ?></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label for="addr_postal"><?php echo $this->lang->line('postal_code') ?: 'Postal Code'; ?></label>
                                            <input type="text" id="addr_postal" name="postal_code" class="form-control" maxlength="30"
                                                   value="<?php echo html_escape($postal_val); ?>">
                                            <span class="text-danger"><?php echo form_error('postal_code'); ?></span>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label for="addr_country"><?php echo $this->lang->line('country') ?: 'Country'; ?></label><small class="req"> *</small>
                                            <input type="text" id="addr_country" name="country" class="form-control" maxlength="2"
                                                   placeholder="NG" value="<?php echo html_escape($country_val); ?>">
                                            <span class="text-danger"><?php echo form_error('country'); ?></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="addr_phone"><?php echo $this->lang->line('phone') ?: 'Phone'; ?></label>
                                    <input type="text" id="addr_phone" name="phone" class="form-control" maxlength="30"
                                           value="<?php echo html_escape($phone_val); ?>">
                                    <span class="text-danger"><?php echo form_error('phone'); ?></span>
                                </div>

                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="is_default" value="1" <?php echo $def_val ? 'checked' : ''; ?>>
                                        <?php echo $this->lang->line('set_default') ?: 'Set Default'; ?>
                                    </label>
                                </div>
                            </div>
                            <div class="box-footer">
                                <button type="submit" class="btn btn-info pull-right">
                                    <?php echo $this->lang->line('save') ?: 'Save'; ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php } ?>

            <div class="col-md-<?php echo $show_form ? '8' : '12'; ?>">
                <div class="box box-primary">
                    <div class="box-header ptbnull">
                        <h3 class="box-title titlefix"><?php echo html_escape($title); ?></h3>
                    </div>
                    <div class="box-body">
                        <?php if (empty($addresses)) { ?>
                            <div class="alert alert-info"><?php echo $this->lang->line('no_record_found') ?: 'No Record Found'; ?></div>
                        <?php } else { ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover">
                                    <thead>
                                        <tr>
                                            <th><?php echo $this->lang->line('address_label') ?: 'Label'; ?></th>
                                            <th><?php echo $this->lang->line('address') ?: 'Address'; ?></th>
                                            <th><?php echo $this->lang->line('phone') ?: 'Phone'; ?></th>
                                            <th class="text-right noExport"><?php echo $this->lang->line('action') ?: 'Action'; ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($addresses as $addr) { ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo html_escape($addr['label']); ?></strong>
                                                    <?php if (!empty($addr['is_default'])) { ?>
                                                        <span class="label label-success">Default</span>
                                                    <?php } ?>
                                                </td>
                                                <td>
                                                    <?php echo html_escape($addr['line1']); ?>
                                                    <?php if (!empty($addr['line2'])) { ?>, <?php echo html_escape($addr['line2']); ?><?php } ?>
                                                    <br>
                                                    <small class="text-muted">
                                                        <?php
                                                        $parts = array_filter(array($addr['city'], $addr['state'], $addr['postal_code'], $addr['country']));
                                                        echo html_escape(implode(', ', $parts));
                                                        ?>
                                                    </small>
                                                </td>
                                                <td><?php echo html_escape((string) $addr['phone']); ?></td>
                                                <td class="text-right">
                                                    <?php if (!empty($can_edit) && empty($addr['is_default'])) { ?>
                                                        <a href="<?php echo site_url($default_base . '/' . (int) $addr['id']); ?>"
                                                           class="btn btn-default btn-xs" data-toggle="tooltip"
                                                           title="<?php echo $this->lang->line('set_default') ?: 'Set Default'; ?>">
                                                            <i class="fa fa-star-o"></i>
                                                        </a>
                                                    <?php } ?>
                                                    <?php if (!empty($can_edit)) { ?>
                                                        <a href="<?php echo site_url($edit_base . '/' . (int) $addr['id']); ?>"
                                                           class="btn btn-default btn-xs" data-toggle="tooltip"
                                                           title="<?php echo $this->lang->line('edit') ?: 'Edit'; ?>">
                                                            <i class="fa fa-pencil"></i>
                                                        </a>
                                                    <?php } ?>
                                                    <?php if (!empty($can_delete)) { ?>
                                                        <a href="<?php echo site_url($delete_base . '/' . (int) $addr['id']); ?>"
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
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
