<?php
/* Set up fees (admin/Fees::setup): everything that decides what students owe. */
$can = function ($cat, $act) { return $this->rbac->hasPrivilege($cat, $act); };
?>
<div class="content-wrapper">
    <section class="content-header">
        <h1><i class="fa fa-cogs"></i> Set up fees <small><?php echo html_escape($session_name); ?> session</small></h1>
    </section>
    <section class="content">
        <?php $this->load->view('admin/fees/_nav', array('tab' => $tab)); ?>
        <p class="fw-muted" style="margin-top:-4px">Fees are <b>fee items</b> (Tuition, Bus, Uniform…) put on <b>classes</b> with an amount and a due date for a term. Start with Create fees; the other screens change one part.</p>
        <h4 style="margin:10px 0 10px">Class fees</h4>
        <div class="fw-cards">
            <?php if ($can('fees_master', 'can_add')) { ?>
            <div class="fw-card">
                <h4><i class="fa fa-plus-circle"></i> Create fees</h4>
                <p>Choose the items, the classes, the amounts and due dates for a term, check the preview, confirm. Students get them at once.</p>
                <a class="btn btn-primary btn-sm" href="<?php echo site_url('admin/fees/create'); ?>">Create fees</a>
            </div>
            <div class="fw-card">
                <h4><i class="fa fa-repeat"></i> Same fees next term</h4>
                <p>Copy a term's fees to the next term, change what differs, confirm.</p>
                <a class="btn btn-default btn-sm" href="<?php echo site_url('admin/fees/repeat'); ?>">Repeat fees</a>
            </div>
            <?php } ?>
            <div class="fw-card">
                <h4><i class="fa fa-pencil"></i> Change a class's fees</h4>
                <p>Open a class's fees in the Overview to change amounts or due dates, take them off the class, or remind who owes. <?php echo (int) $counts['charges']; ?> set this session.</p>
                <a class="btn btn-default btn-sm" href="<?php echo site_url('admin/fees'); ?>">Overview</a>
            </div>
        </div>
        <h4 style="margin:22px 0 10px">The parts</h4>
        <div class="fw-cards">
            <?php if ($can('fees_type', 'can_view')) { ?>
            <div class="fw-card">
                <h4><i class="fa fa-tag"></i> Fee items</h4>
                <p>The names on bills and receipts: Tuition, Development levy, PTA, Bus… (<?php echo (int) $counts['items']; ?>)</p>
                <a class="btn btn-default btn-sm" href="<?php echo site_url('admin/feetype'); ?>">Fee items</a>
            </div>
            <?php } ?>
            <?php if ($can('fees_group', 'can_view')) { ?>
            <div class="fw-card">
                <h4><i class="fa fa-folder-o"></i> Fee groups</h4>
                <p>The name a set of items goes by on a bill, such as "JSS 1 First Term Fees". Create fees makes them for you. (<?php echo (int) $counts['groups']; ?>)</p>
                <a class="btn btn-default btn-sm" href="<?php echo site_url('admin/feegroup'); ?>">Fee groups</a>
            </div>
            <?php } ?>
            <?php if ($can('fees_master', 'can_view')) { ?>
            <div class="fw-card">
                <h4><i class="fa fa-list"></i> Amounts, due dates and late fines, item by item</h4>
                <p>The detailed screen behind Create fees: one item's amount, due date or late fine in a group.</p>
                <a class="btn btn-default btn-sm" href="<?php echo site_url('admin/feemaster'); ?>">Item by item</a>
            </div>
            <?php } ?>
        </div>
        <h4 style="margin:22px 0 10px">Other fees</h4>
        <div class="fw-cards">
            <?php if ($this->module_lib->hasActive('transport')) { ?>
            <div class="fw-card">
                <h4><i class="fa fa-bus"></i> Transport fees</h4>
                <p>Bus fees by route and pick-up point, charged to the students who use them.</p>
                <a class="btn btn-default btn-sm" href="<?php echo site_url('admin/transport/feemaster'); ?>">Transport fees</a>
            </div>
            <?php } ?>
            <?php if ($this->module_lib->hasActive('hostel')) { ?>
            <div class="fw-card">
                <h4><i class="fa fa-bed"></i> Hostel fees</h4>
                <p>Room costs by hostel and room type, charged to the students given a room.</p>
                <a class="btn btn-default btn-sm" href="<?php echo site_url('admin/hostelroom'); ?>">Hostel rooms</a>
            </div>
            <?php } ?>
            <?php if ($tertiary) { ?>
            <div class="fw-card">
                <h4><i class="fa fa-university"></i> Fees by programme</h4>
                <p>Fees by programme, level, study mode and entry mode, for a higher institution.</p>
                <a class="btn btn-default btn-sm" href="<?php echo site_url('tertiary/feerules'); ?>">Fees by programme</a>
            </div>
            <?php } ?>
            <?php if ($can('fees_discount', 'can_view')) { ?>
            <div class="fw-card">
                <h4><i class="fa fa-percent"></i> Discounts</h4>
                <p>Sibling, staff-child or scholarship discounts and who gets them.</p>
                <a class="btn btn-default btn-sm" href="<?php echo site_url('admin/fees/adjust'); ?>">Discounts & adjustments</a>
            </div>
            <?php } ?>
        </div>
    </section>
</div>
