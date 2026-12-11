<div class="content-wrapper">
    <section class="content">
        <?php if ($this->session->flashdata('msg')) { echo $this->session->flashdata('msg'); } ?>
        <div class="row">
            <div class="col-md-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">Discuss</h3>
                        <div class="box-tools pull-right">
                            <?php if ($this->rbac->hasPrivilege('discuss', 'can_add')) { ?>
                                <a href="<?php echo site_url('admin/discuss/create'); ?>" class="btn btn-info btn-sm">
                                    <i class="fa fa-plus"></i> New discussion
                                </a>
                            <?php } ?>
                        </div>
                    </div>
                    <div class="box-body">
                        <table class="table table-striped table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th style="width:40%">Topic</th>
                                    <th>Started by</th>
                                    <th>Replies</th>
                                    <th>Views</th>
                                    <th>Last activity</th>
                                    <th class="text-right noExport">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($topics)) { ?>
                                    <tr><td colspan="6" class="text-center">No discussions yet.</td></tr>
                                <?php } else { foreach ($topics as $t) { ?>
                                    <tr>
                                        <td>
                                            <?php if (!empty($t['is_pinned'])) { ?><i class="fa fa-thumb-tack text-info" title="Pinned"></i> <?php } ?>
                                            <?php if (!empty($t['is_closed'])) { ?><i class="fa fa-lock text-muted" title="Closed"></i> <?php } ?>
                                            <a href="<?php echo site_url('admin/discuss/view/' . (int) $t['id']); ?>"><?php echo html_escape($t['title']); ?></a>
                                        </td>
                                        <td><?php echo html_escape($t['created_by_name']); ?></td>
                                        <td><?php echo (int) $t['post_count']; ?></td>
                                        <td><?php echo (int) $t['views']; ?></td>
                                        <td><?php echo html_escape($t['updated_at']); ?></td>
                                        <td class="text-right">
                                            <?php if ($this->rbac->hasPrivilege('discuss', 'can_edit')) { ?>
                                                <a href="<?php echo site_url('admin/discuss/pin/' . (int) $t['id']); ?>" class="btn btn-default btn-xs" title="Pin / unpin">
                                                    <i class="fa fa-thumb-tack"></i>
                                                </a>
                                            <?php } ?>
                                            <?php if ($this->rbac->hasPrivilege('discuss', 'can_delete')) { ?>
                                                <a href="<?php echo site_url('admin/discuss/delete_topic/' . (int) $t['id']); ?>" class="btn btn-danger btn-xs"
                                                   onclick="return confirm('Delete this discussion and all its replies?');" title="Delete">
                                                    <i class="fa fa-remove"></i>
                                                </a>
                                            <?php } ?>
                                        </td>
                                    </tr>
                                <?php } } ?>
                            </tbody>
                        </table>
                        <?php
                        $pages = (int) ceil($total / $per);
                        if ($pages > 1) {
                            echo '<ul class="pagination pagination-sm no-margin">';
                            for ($p = 1; $p <= $pages; $p++) {
                                $cls = ($p === $page) ? 'active' : '';
                                echo '<li class="' . $cls . '"><a href="' . site_url('admin/discuss?page=' . $p) . '">' . $p . '</a></li>';
                            }
                            echo '</ul>';
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>