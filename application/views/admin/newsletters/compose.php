<?php $is_edit = !empty($newsletter); ?>
<div class="content-wrapper">
    <section class="content">
        <div class="row">
            <div class="col-md-10 col-md-offset-1">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title"><?php echo $is_edit ? 'Edit Newsletter' : 'Compose Newsletter'; ?></h3>
                    </div>
                    <form action="<?php echo site_url('admin/newsletters/compose' . ($is_edit ? '/' . (int) $newsletter['id'] : '')); ?>"
                          method="post" accept-charset="utf-8">
                        <div class="box-body">
                            <?php echo $this->customlib->getCSRF(); ?>
                            <div class="form-group">
                                <label for="subject">Subject <span class="text-danger">*</span></label>
                                <input type="text" name="subject" id="subject" class="form-control"
                                       value="<?php echo set_value('subject', $is_edit ? $newsletter['subject'] : ''); ?>" required maxlength="200">
                                <span class="text-danger"><?php echo form_error('subject'); ?></span>
                            </div>
                            <div class="form-group">
                                <label for="body">Body <span class="text-danger">*</span></label>
                                <textarea name="body" id="body" rows="14" class="form-control" required><?php
                                    echo set_value('body', $is_edit ? $newsletter['body'] : '');
                                ?></textarea>
                                <span class="text-danger"><?php echo form_error('body'); ?></span>
                            </div>
                            <?php if (!$is_edit) { ?>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="send_now" value="1"> Send immediately to all active subscribers
                                    </label>
                                </div>
                            <?php } ?>
                        </div>
                        <div class="box-footer">
                            <a href="<?php echo site_url('admin/newsletters'); ?>" class="btn btn-default">Cancel</a>
                            <button type="submit" class="btn btn-info pull-right">
                                <?php echo $is_edit ? 'Save' : 'Save &amp; Continue'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>