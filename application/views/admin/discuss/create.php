<div class="content-wrapper">
    <section class="content">
        <div class="row">
            <div class="col-md-10 col-md-offset-1">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">New discussion</h3>
                    </div>
                    <form action="<?php echo site_url('admin/discuss/create'); ?>" method="post">
                        <div class="box-body">
                            <?php echo $this->customlib->getCSRF(); ?>
                            <div class="form-group">
                                <label>Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control" required maxlength="200"
                                       value="<?php echo set_value('title'); ?>">
                                <span class="text-danger"><?php echo form_error('title'); ?></span>
                            </div>
                            <div class="form-group">
                                <label>Body <span class="text-danger">*</span></label>
                                <textarea name="body" rows="8" class="form-control" required><?php echo set_value('body'); ?></textarea>
                                <span class="text-danger"><?php echo form_error('body'); ?></span>
                            </div>
                        </div>
                        <div class="box-footer">
                            <a href="<?php echo site_url('admin/discuss'); ?>" class="btn btn-default">Cancel</a>
                            <button type="submit" class="btn btn-info pull-right">Start discussion</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>