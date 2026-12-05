<?php
$currency_symbol = $this->customlib->getSchoolCurrencyFormat();
$cert = $editcertificate[0];
?>
<div class="content-wrapper">
    <section class="content-header">
        <h1><i class="fa fa-newspaper-o"></i> <?php echo $this->lang->line('certificate'); ?></h1>
    </section>
    <section class="content">
        <div class="row">
            <?php if ($this->rbac->hasPrivilege('student_certificate', 'can_add') || $this->rbac->hasPrivilege('student_certificate', 'can_edit')) { ?>
                <div class="col-md-4">
                    <div class="box box-primary">
                        <div class="box-header with-border">
                            <h3 class="box-title"><?php echo $this->lang->line('edit_student_certificate'); ?></h3>
                        </div>
                        <form action="<?php echo site_url('admin/certificate/edit/' . $cert->id) ?>" id="certificateform" enctype="multipart/form-data" name="certificateform" method="post" accept-charset="utf-8">
                            <div class="box-body">
                                <?php if ($this->session->flashdata('msg')) { echo $this->session->flashdata('msg'); $this->session->unset_userdata('msg'); } ?>
                                <?php if (isset($error_message)) { echo "<div class='alert alert-danger'>" . $error_message . "</div>"; } ?>
                                <?php echo $this->customlib->getCSRF(); ?>
                                <input type="hidden" name="id" value="<?php echo set_value('id', $cert->id); ?>">

                                <div class="form-group">
                                    <label><?php echo $this->lang->line('certificate_name'); ?></label><small class="req"> *</small>
                                    <input autofocus id="certificate_name" name="certificate_name" type="text" class="form-control" value="<?php echo set_value('certificate_name', $cert->certificate_name); ?>" />
                                    <span class="text-danger"><?php echo form_error('certificate_name'); ?></span>
                                </div>

                                <div class="form-group">
                                    <label><?php echo $this->lang->line('header_left_text'); ?></label>
                                    <input id="left_header" name="left_header" type="text" class="form-control" value="<?php echo set_value('left_header', $cert->left_header); ?>" />
                                </div>
                                <div class="form-group">
                                    <label><?php echo $this->lang->line('header_center_text'); ?></label>
                                    <input id="center_header" name="center_header" type="text" class="form-control" value="<?php echo set_value('center_header', $cert->center_header); ?>" />
                                </div>
                                <div class="form-group">
                                    <label><?php echo $this->lang->line('header_right_text'); ?></label>
                                    <input id="right_header" name="right_header" type="text" class="form-control" value="<?php echo set_value('right_header', $cert->right_header); ?>" />
                                </div>

                                <div class="form-group">
                                    <label><?php echo $this->lang->line('body_text'); ?></label><small class="req"> *</small>
                                    <textarea class="form-control" id="certificate_text" name="certificate_text" rows="3"><?php echo set_value('certificate_text', $cert->certificate_text); ?></textarea>
                                    <span class="text-primary">[name] [dob] [present_address] [guardian] [created_at] [admission_no] [roll_no] [class] [section] [gender] [admission_date] [category] [cast] [father_name] [mother_name] [religion] [email] [phone]
                                        <?php if (!empty($custom_fields)) { foreach ($custom_fields as $field_value) { echo " [" . $field_value->name . "]"; } } ?>
                                    </span>
                                    <span class="text-danger"><?php echo form_error('certificate_text'); ?></span>
                                </div>

                                <div class="form-group">
                                    <label><?php echo $this->lang->line('footer_left_text'); ?></label>
                                    <input id="left_footer" name="left_footer" type="text" class="form-control" value="<?php echo set_value('left_footer', $cert->left_footer); ?>" />
                                </div>
                                <div class="form-group">
                                    <label><?php echo $this->lang->line('footer_center_text'); ?></label>
                                    <input id="center_footer" name="center_footer" type="text" class="form-control" value="<?php echo set_value('center_footer', $cert->center_footer); ?>" />
                                </div>
                                <div class="form-group">
                                    <label><?php echo $this->lang->line('footer_right_text'); ?></label>
                                    <input id="right_footer" name="right_footer" type="text" class="form-control" value="<?php echo set_value('right_footer', $cert->right_footer); ?>" />
                                </div>

                                <div class="mediarow">
                                    <div class="row">
                                        <div class="img_div_modal"><label><?php echo $this->lang->line('certificate_design'); ?></label></div>
                                        <div class="col-md-6 col-sm-6 img_div_modal">
                                            <div class="form-group">
                                                <input id="header_height" name="header_height" placeholder="<?php echo $this->lang->line('header_height'); ?>" type="number" class="form-control" min="0" value="<?php echo set_value('header_height', $cert->header_height); ?>" />
                                            </div>
                                        </div>
                                        <div class="col-md-6 col-sm-6 img_div_modal">
                                            <div class="form-group">
                                                <input id="footer_height" name="footer_height" placeholder="<?php echo $this->lang->line('footer_height'); ?>" type="number" class="form-control" min="0" value="<?php echo set_value('footer_height', $cert->footer_height); ?>" />
                                            </div>
                                        </div>
                                        <div class="col-md-6 col-sm-6 img_div_modal">
                                            <div class="form-group">
                                                <input id="content_height" name="content_height" placeholder="<?php echo $this->lang->line('body_height'); ?>" type="number" class="form-control" min="0" value="<?php echo set_value('content_height', $cert->content_height); ?>" />
                                            </div>
                                        </div>
                                        <div class="col-md-6 col-sm-6 img_div_modal">
                                            <div class="form-group">
                                                <input id="content_width" name="content_width" placeholder="<?php echo $this->lang->line('body_width'); ?>" type="number" class="form-control" min="0" value="<?php echo set_value('content_width', $cert->content_width); ?>" />
                                            </div>
                                        </div>
                                        <div class="col-md-6 col-sm-6 img_div_modal minh45">
                                            <div class="form-group switch-inline">
                                                <label><?php echo $this->lang->line('student_photo'); ?></label>
                                                <div class="material-switch switchcheck">
                                                    <input id="enable_student_img" name="is_active_student_img" type="checkbox" class="chk" value="1" onclick="valueChanged()" <?php echo set_checkbox('is_active_student_img', '1', (set_value('is_active_student_img', $cert->enable_student_image) == 1) ? TRUE : FALSE); ?>>
                                                    <label for="enable_student_img" class="label-success"></label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6 col-sm-6 img_div_modal">
                                            <div class="form-group" id="enableImageDiv" <?php echo ((int) set_value('is_active_student_img', $cert->enable_student_image) === 1) ? '' : 'style="display:none;"'; ?>>
                                                <input id="image_height" name="image_height" placeholder="<?php echo $this->lang->line('photo_height'); ?>" type="number" value="<?php echo set_value('image_height', $cert->enable_image_height); ?>" class="form-control" min="0" />
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label><?php echo $this->lang->line('background_image'); ?></label>
                                    <input id="documents" type="file" class="filestyle form-control" data-height="40" name="background_image">
                                    <input type="hidden" name="old_background_image" id="old_background_image" value="<?php echo html_escape($cert->background_image); ?>">
                                    <span class="text-danger"><?php echo form_error('background_image'); ?></span>
                                    <?php if (!empty($cert->background_image)) { ?>
                                        <div class="background_image" id="current_bg_wrap">
                                            <div class="fadeheight-sms">
                                                <p>
                                                    <a class="uploadclosebtn" title="<?php echo $this->lang->line('delete_background_image'); ?>" href="javascript:void(0)" onclick="removebackground_image()">
                                                        <i class="fa fa-trash-o"></i>
                                                    </a>
                                                    <?php echo html_escape($cert->background_image); ?>
                                                </p>
                                            </div>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                            <div class="box-footer">
                                <button type="submit" class="btn btn-info pull-right"><?php echo $this->lang->line('save'); ?></button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php } ?>

            <div class="col-md-<?php echo $this->rbac->hasPrivilege('student_certificate', 'can_add') ? '8' : '12'; ?>">
                <div class="box box-primary" id="hroom">
                    <div class="box-header ptbnull">
                        <h3 class="box-title titlefix"><?php echo $this->lang->line('student_certificate_list'); ?></h3>
                    </div>
                    <div class="box-body">
                        <div class="table-responsive mailbox-messages overflow-visible">
                            <div class="download_label"><?php echo $this->lang->line('student_certificate_list'); ?></div>
                            <table class="table table-striped table-bordered table-hover example">
                                <thead>
                                    <tr>
                                        <th><?php echo $this->lang->line('certificate_name'); ?></th>
                                        <th><?php echo $this->lang->line('background_image'); ?></th>
                                        <th class="text-right noExport"><?php echo $this->lang->line('action'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($certificateList)) {
                                        foreach ($certificateList as $certificate) { ?>
                                            <tr>
                                                <td class="mailbox-name">
                                                    <a style="cursor:pointer;" class="view_data" id="<?php echo (int) $certificate->id; ?>" data-toggle="popover"><?php echo html_escape($certificate->certificate_name); ?></a>
                                                </td>
                                                <td class="mailbox-name">
                                                    <?php if (!empty($certificate->background_image)) { ?>
                                                        <img src="<?php echo $this->media_storage->getImageURL('uploads/certificate/' . $certificate->background_image); ?>" width="40" height="40" class="object-fit-cover fit-image-40">
                                                    <?php } else { ?>
                                                        <i class="fa fa-picture-o fa-3x" aria-hidden="true"></i>
                                                    <?php } ?>
                                                </td>
                                                <td class="mailbox-date text-right no-print white-space-nowrap">
                                                    <a data-toggle="tooltip" id="<?php echo (int) $certificate->id; ?>" class="btn btn-default btn-xs view_data" title="<?php echo $this->lang->line('view'); ?>"><i class="fa fa-reorder"></i></a>
                                                    <?php if ($this->rbac->hasPrivilege('student_certificate', 'can_edit')) { ?>
                                                        <a href="<?php echo base_url(); ?>admin/certificate/edit/<?php echo (int) $certificate->id; ?>" class="btn btn-default btn-xs" data-toggle="tooltip" title="<?php echo $this->lang->line('edit'); ?>"><i class="fa fa-pencil"></i></a>
                                                    <?php } ?>
                                                    <?php if ($this->rbac->hasPrivilege('student_certificate', 'can_delete')) { ?>
                                                        <a href="<?php echo base_url(); ?>admin/certificate/delete/<?php echo (int) $certificate->id; ?>" class="btn btn-default btn-xs" data-toggle="tooltip" title="<?php echo $this->lang->line('delete'); ?>" onclick="return confirm('<?php echo $this->lang->line('delete_confirm') ?>');"><i class="fa fa-remove"></i></a>
                                                    <?php } ?>
                                                </td>
                                            </tr>
                                        <?php }
                                    } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<div class="modal fade" id="myModal" role="dialog" style="width:100%;">
    <div class="modal-dialog modal-lg" style="width:90%;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><?php echo $this->lang->line('view_certificate'); ?></h4>
            </div>
            <div class="modal-body" id="certificate_detail"></div>
        </div>
    </div>
</div>

<script type="text/javascript">
    function valueChanged() {
        if ($('#enable_student_img').is(':checked')) {
            $('#enableImageDiv').show();
        } else {
            $('#enableImageDiv').hide();
        }
    }

    function removebackground_image() {
        // Clear the file input, blank the old-value hidden field, remove the preview row.
        $('#documents').val('');
        $('#old_background_image').val('');
        $('#current_bg_wrap').remove();
    }

    $(document).ready(function () {
        valueChanged(); // sync the image-height field with the checkbox state

        // The shared print helper (see §2) is loaded globally; nothing else needed here.
        $('.view_data').on('click', function () {
            var certificateid = $(this).attr('id');
            $.ajax({
                url: "<?php echo base_url('admin/certificate/view') ?>",
                method: "post",
                data: {certificateid: certificateid},
                success: function (data) {
                    $('#certificate_detail').html(data);
                    $('#myModal').modal('show');
                }
            });
        });
    });
</script>