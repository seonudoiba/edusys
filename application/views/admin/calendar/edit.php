<div class="content-wrapper">
    <section class="content-header">
        <h1>
            <i class="fa fa-calendar"></i> <?php echo $this->lang->line('academic_calendar') ?: 'Academic Calendar'; ?>
        </h1>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-md-8">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title"><?php echo html_escape($title); ?></h3>
                        <div class="box-tools pull-right">
                            <a href="<?php echo site_url('admin/calendar'); ?>" class="btn btn-default btn-sm">
                                <i class="fa fa-arrow-left"></i> <?php echo $this->lang->line('back') ?: 'Back'; ?>
                            </a>
                        </div>
                    </div>
                    <form action="<?php echo site_url('admin/calendar/edit/' . (int) $event['id']); ?>" method="post" accept-charset="utf-8">
                        <div class="box-body">
                            <?php $this->load->view('admin/calendar/_form'); ?>
                        </div>
                        <div class="box-footer">
                            <button type="submit" class="btn btn-info pull-right">
                                <?php echo $this->lang->line('save') ?: 'Save'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>
