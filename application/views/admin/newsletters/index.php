<div class="content-wrapper">
    <section class="content">
        <?php if ($this->session->flashdata('msg')) { echo $this->session->flashdata('msg'); } ?>
        <div class="row">
            <div class="col-md-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">Newsletters</h3>
                        <div class="box-tools pull-right">
                            <a href="<?php echo site_url('admin/newsletters/subscriptions'); ?>" class="btn btn-default btn-sm">
                                <i class="fa fa-users"></i> Subscribers
                            </a>
                            <?php if ($this->rbac->hasPrivilege('newsletters', 'can_add')) { ?>
                                <a href="<?php echo site_url('admin/newsletters/compose'); ?>" class="btn btn-info btn-sm">
                                    <i class="fa fa-plus"></i> Compose
                                </a>
                            <?php } ?>
                        </div>
                    </div>
                    <div class="box-body">
                        <table class="table table-striped table-bordered table-hover example">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Subject</th>
                                    <th>Created</th>
                                    <th>Sent</th>
                                    <th class="text-right noExport">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($list)) { ?>
                                    <tr><td colspan="5" class="text-center">No newsletters yet.</td></tr>
                                <?php } else { $i = 1; foreach ($list as $row) { ?>
                                    <tr>
                                        <td><?php echo $i++; ?></td>
                                        <td><?php echo html_escape($row['subject']); ?></td>
                                        <td><?php echo html_escape($row['created_at']); ?></td>
                                        <td>
                                            <?php if (!empty($row['sent_at'])) { ?>
                                                <span class="label label-success">Sent <?php echo html_escape($row['sent_at']); ?></span>
                                            <?php } else { ?>
                                                <span class="label label-default">Draft</span>
                                            <?php } ?>
                                        </td>
                                        <td class="text-right">
                                            <?php if ($this->rbac->hasPrivilege('newsletters', 'can_edit')) { ?>
                                                <a href="<?php echo site_url('admin/newsletters/compose/' . (int) $row['id']); ?>" class="btn btn-default btn-xs" title="Edit">
                                                    <i class="fa fa-pencil"></i>
                                                </a>
                                                <?php if (empty($row['sent_at'])) { ?>
                                                    <a href="<?php echo site_url('admin/newsletters/send/' . (int) $row['id']); ?>" class="btn btn-info btn-xs" title="Send now"
                                                       onclick="return confirm('Send this newsletter to all subscribers now?');">
                                                        <i class="fa fa-paper-plane"></i>
                                                    </a>
                                                <?php } ?>
                                            <?php } ?>
                                            <?php if ($this->rbac->hasPrivilege('newsletters', 'can_delete')) { ?>
                                                <a href="<?php echo site_url('admin/newsletters/delete/' . (int) $row['id']); ?>" class="btn btn-danger btn-xs" title="Delete"
                                                   onclick="return confirm('Delete this newsletter?');">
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