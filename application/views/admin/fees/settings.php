<?php
/* Fee settings (admin/Fees::settings). */
$e = function ($v) { return html_escape((string) $v); };
?>
<div class="content-wrapper">
    <section class="content-header">
        <h1><i class="fa fa-wrench"></i> Fee settings</h1>
    </section>
    <section class="content">
        <?php $this->load->view('admin/fees/_nav', array('tab' => $tab)); ?>
        <div class="row">
            <div class="col-md-7">
                <div class="box box-primary">
                    <?php echo form_open('admin/fees/save_settings', array('class' => 'box-body')); ?>
                        <div class="form-group">
                            <div class="checkbox" style="margin-top:0"><label><input type="checkbox" name="fees_part_payment" value="1"<?php echo $part ? ' checked' : ''; ?>> <b>Allow part payments</b></label></div>
                            <p class="fw-muted" style="margin:0 0 0 20px">At the bursary, in the parent portal and the app. When off, a fee is paid in full: the amount must be what is owed.</p>
                        </div>
                        <hr>
                        <div class="form-group">
                            <div class="checkbox" style="margin-top:0"><label><input type="checkbox" name="is_offline_fee_payment" value="1"<?php echo (int) $s->is_offline_fee_payment === 1 ? ' checked' : ''; ?>> <b>Parents can send bank transfer slips from the portal</b></label></div>
                            <p class="fw-muted" style="margin:0 0 0 20px">They appear in Payments, to approve.</p>
                        </div>
                        <div class="form-group">
                            <label for="fsI">What parents see: the school's bank account and how to pay</label>
                            <textarea id="fsI" name="offline_bank_payment_instruction" class="form-control" rows="4" placeholder="Bank, account name, account number, and what to write as the narration"><?php echo $e(html_entity_decode(strip_tags(preg_replace('#(<br\s*/?>|</p>)\r?\n?#i', "\n", (string) $s->offline_bank_payment_instruction)), ENT_QUOTES)); ?></textarea>
                        </div>
                        <hr>
                        <div class="form-group">
                            <div class="checkbox" style="margin-top:0"><label><input type="checkbox" name="collect_back_date_fees" value="1"<?php echo (int) $s->collect_back_date_fees === 1 ? ' checked' : ''; ?>> <b>Payments can be recorded with an earlier date</b></label></div>
                            <p class="fw-muted" style="margin:0 0 0 20px">For money received on a day it wasn't entered. When off, payments are recorded with today's date.</p>
                        </div>
                        <button class="btn btn-primary">Save</button>
                    <?php echo form_close(); ?>
                </div>
            </div>
            <div class="col-md-5">
                <div class="fw-cards" style="grid-template-columns:1fr">
                    <?php if ($this->rbac->hasPrivilege('payment_methods', 'can_view')) { ?>
                    <div class="fw-card"><h4><i class="fa fa-credit-card"></i> Online payment</h4><p>Paystack, Flutterwave, Monnify, Interswitch or Remita, with the school's keys or only its bank account.</p>
                        <a class="btn btn-default btn-sm" href="<?php echo site_url('admin/paymentsettings'); ?>">Payment methods</a></div>
                    <?php } ?>
                    <div class="fw-card"><h4><i class="fa fa-bell"></i> Reminders</h4><p>Email and SMS before and after fees are due.</p>
                        <a class="btn btn-default btn-sm" href="<?php echo site_url('admin/feereminder/setting'); ?>">Reminder settings</a></div>
                    <div class="fw-card"><h4><i class="fa fa-print"></i> Receipts, portal lock, carry forward</h4><p>Receipt copies, locking the portal until fees are paid, and the due date of balances carried forward.</p>
                        <a class="btn btn-default btn-sm" href="<?php echo site_url('schsettings/fees'); ?>">More fee settings</a></div>
                </div>
            </div>
        </div>
    </section>
</div>
