<div class="content-wrapper">
    <section class="content">
        <?php if ($this->session->flashdata('msg')) { echo $this->session->flashdata('msg'); } ?>
        <div class="row">
            <div class="col-md-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">
                            <?php if (!empty($topic['is_pinned'])) { ?><i class="fa fa-thumb-tack text-info"></i> <?php } ?>
                            <?php echo html_escape($topic['title']); ?>
                        </h3>
                        <div class="box-tools pull-right">
                            <a href="<?php echo site_url('admin/discuss'); ?>" class="btn btn-default btn-sm">
                                <i class="fa fa-arrow-left"></i> Back
                            </a>
                            <?php if ($this->rbac->hasPrivilege('discuss', 'can_edit')) { ?>
                                <?php if (!empty($topic['is_closed'])) { ?>
                                    <a href="<?php echo site_url('admin/discuss/reopen/' . (int) $topic['id']); ?>" class="btn btn-success btn-sm">
                                        <i class="fa fa-unlock"></i> Reopen
                                    </a>
                                <?php } else { ?>
                                    <a href="<?php echo site_url('admin/discuss/close/' . (int) $topic['id']); ?>" class="btn btn-warning btn-sm">
                                        <i class="fa fa-lock"></i> Close
                                    </a>
                                <?php } ?>
                            <?php } ?>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="discuss-topic">
                            <p><strong><?php echo html_escape($topic['created_by_name']); ?></strong>
                               <small class="text-muted"><?php echo html_escape($topic['created_at']); ?></small></p>
                            <div class="discuss-body"><?php echo nl2br(html_escape($topic['body'])); ?></div>
                        </div>
                        <hr>
                        <h4>Replies (<?php echo count($posts); ?>)</h4>
                        <?php if (empty($posts)) { ?>
                            <p class="text-muted">No replies yet.</p>
                        <?php } else { foreach ($posts as $p) { ?>
                            <div class="discuss-post" style="border-bottom:1px solid #eee;padding:8px 0;">
                                <p><strong><?php echo html_escape($p['posted_by_name']); ?></strong>
                                   <small class="text-muted"><?php echo html_escape($p['created_at']); ?></small>
                                   <?php if ($this->rbac->hasPrivilege('discuss', 'can_delete')) { ?>
                                       <a href="<?php echo site_url('admin/discuss/delete_post/' . (int) $p['id']); ?>"
                                          class="pull-right text-danger" onclick="return confirm('Delete this reply?');">
                                           <i class="fa fa-remove"></i>
                                       </a>
                                   <?php } ?>
                                </p>
                                <div><?php echo nl2br(html_escape($p['body'])); ?></div>
                            </div>
                        <?php } } ?>

                        <?php if (empty($topic['is_closed']) && $this->rbac->hasPrivilege('discuss', 'can_add')) { ?>
                            <hr>
                            <form action="<?php echo site_url('admin/discuss/post/' . (int) $topic['id']); ?>" method="post">
                                <?php echo $this->customlib->getCSRF(); ?>
                                <div class="form-group">
                                    <label>Your reply</label>
                                    <textarea name="body" rows="4" class="form-control" required></textarea>
                                </div>
                                <button type="submit" class="btn btn-info">Post reply</button>
                            </form>
                        <?php } elseif (!empty($topic['is_closed'])) { ?>
                            <p class="text-muted">This discussion is closed.</p>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>