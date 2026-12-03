<?php /* The message after a save (Tx_Controller::done): [kind, text]. */ ?>
<?php if (!empty($tx_msg) && is_array($tx_msg)) { ?>
    <div class="alert alert-<?php echo html_escape($tx_msg[0]); ?> alert-dismissible" role="status"><button type="button" class="close" data-dismiss="alert" aria-label="Close">&times;</button><?php echo html_escape($tx_msg[1]); ?></div>
<?php } ?>
