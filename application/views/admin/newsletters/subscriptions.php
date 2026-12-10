<div class="content-wrapper">
    <section class="content">
        <?php if ($this->session->flashdata('msg')) { echo $this->session->flashdata('msg'); } ?>
        <div class="row">
            <div class="col-md-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">Newsletter Subscribers</h3>
                        <div class="box-tools pull-right">
                            <a href="<?php echo site_url('admin/newsletters'); ?>" class="btn btn-default btn-sm">
                                <i class="fa fa-arrow-left"></i> Back to Newsletters
                            </a>
                        </div>
                    </div>
                    <div class="box-body">
                        <?php if ($this->rbac->hasPrivilege('newsletters', 'can_add')) { ?>
                            <form action="<?php echo site_url('admin/newsletters/add_subscriber'); ?>" method="post"
                                  class="form-inline" style="margin-bottom:15px;">
                                <?php echo $this->customlib->getCSRF(); ?>
                                <input type="email" name="email" class="form-control" placeholder="subscriber@example.com" required>
                                <button type="submit" class="btn btn-info"><i class="fa fa-plus"></i> Add subscriber</button>
                            </form>
                        <?php } ?>
                        <table class="table table-striped table-bordered table-hover example">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Email</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th class="text-right noExport">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($list)) { ?>
                                    <tr><td colspan="6" class="text-center">No subscribers yet.</td></tr>
                                <?php } else { $i = 1; foreach ($list as $row) { ?>
                                    <tr>
                                        <td><?php echo $i++; ?></td>
                                        <td><?php echo html_escape($row['email']); ?></td>
                                        <td><?php echo html_escape($row['user_type']); ?></td>
                                        <td>
                                            <?php if ((int) $row['subscribed'] === 1) { ?>
                                                <span class="label label-success">Subscribed</span>
                                            <?php } else { ?>
                                                <span class="label label-default">Unsubscribed</span>
                                            <?php } ?>
                                        </td>
                                        <td><?php echo html_escape($row['created_at']); ?></td>
                                        <td class="text-right">
                                            <?php if ($this->rbac->hasPrivilege('newsletters', 'can_edit')) { ?>
                                                <a href="<?php echo site_url('admin/newsletters/toggle_subscription/' . (int) $row['id']); ?>"
                                                   class="btn btn-default btn-xs" title="Toggle">
                                                    <i class="fa fa-refresh"></i>
                                                </a>
                                            <?php } ?>
                                            <?php if ($this->rbac->hasPrivilege('newsletters', 'can_delete')) { ?>
                                                <a href="<?php echo site_url('admin/newsletters/delete_subscriber/' . (int) $row['id']); ?>"
                                                   class="btn btn-danger btn-xs" title="Delete"
                                                   onclick="return confirm('Remove this subscriber?');">
                                                    <i class="fa fa-remove"></i>
                                                </a>
                                            <?php } ?>
                                        </td>
                                    </tr>
                                <?php } } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>