<div class="content-wrapper" style="min-height: 348px;">
    <section class="content">
        <div class="row">
            <?php $this->load->view('setting/_settingmenu'); ?>
            <div class="col-md-10">
                <div class="box box-primary">
                    <div class="box-header ptbnull">
                        <h3 class="box-title titlefix"><i class="fa fa-bell"></i> App Notifications</h3>
                    </div>
                    <form role="form" id="appnotifications_form" action="<?php echo site_url('schsettings/save_appnotifications'); ?>" method="post">
                        <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
                        <div class="box-body">
                            <p class="text-muted">
                                What the EduSYS app tells parents, students and staff on their phones. Each notification also stays in the
                                app's inbox. Only people signed in to the app get them<?php echo $app_users ? ' (' . $app_users . ' ' . ($app_users === 1 ? 'person' : 'people') . ' now)' : ''; ?>;
                                they are free for the school, unlike text messages.
                            </p>
                            <?php foreach ($kinds as $key => $label) { ?>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="on[]" value="<?php echo html_escape($key); ?>" <?php echo in_array($key, $off, true) ? '' : 'checked'; ?>>
                                        <?php echo html_escape($label); ?>
                                    </label>
                                </div>
                            <?php } ?>
                        </div>
                        <div class="box-footer">
                            <?php if ($this->rbac->hasPrivilege('general_setting', 'can_edit')) { ?>
                                <button type="submit" class="btn btn-primary pull-right" data-loading-text="<i class='fa fa-circle-o-notch fa-spin'></i> <?php echo $this->lang->line('processing'); ?>"><?php echo $this->lang->line('save'); ?></button>
                            <?php } ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>

<script type="text/javascript">
    $(document).on('submit', '#appnotifications_form', function (e) {
        e.preventDefault();
        var form = $(this), btn = $("button[type=submit]", this);
        $.ajax({
            type: 'POST', url: form.attr('action'), data: form.serialize(), dataType: 'json',
            beforeSend: function () { btn.button('loading'); },
            success: function (data) {
                if (data.status == 'fail') {
                    errorMsg($.map(data.error, function (v) { return v; }).join(' '));
                } else {
                    successMsg(data.message);
                }
            },
            error: function () { errorMsg('Could not save. Try again.'); },
            complete: function () { btn.button('reset'); }
        });
    });
</script>
