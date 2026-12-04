<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Fees, phase 1 (FEES_PLAN.md): the Fees menu becomes seven entries (Overview, Students, Payments, Set up fees,
 * Discounts & adjustments, Reminders & reports, Settings); the classic screens are hidden from the sidebar and
 * reached from those pages (libraries/Fees_menu.php). sch_settings.fees_part_payment: whether a fee may be paid in
 * part (1, as today) or only in full.
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Fees_menu_seven extends CI_Migration
{
    public function up()
    {
        $this->db->without_tenant(function ($db) {
            if (!$db->field_exists('fees_part_payment', 'sch_settings')) {
                $db->query('ALTER TABLE `sch_settings` ADD `fees_part_payment` TINYINT(1) NOT NULL DEFAULT 1'); // tenancy-lint: ok schema change
            }
            $this->load->library('Fees_menu');
            foreach ($db->select('id')->where('is_platform', 0)->get('school')->result_array() as $school) {
                $this->fees_menu->install((int) $school['id']);
            }
        });
    }

    public function down()
    {
        $this->db->without_tenant(function ($db) {
            $db->where_in('url', array('admin/fees/payments', 'admin/fees/setup', 'admin/fees/followup', 'admin/fees/settings'))->delete('sidebar_sub_menus');
            $db->where_in('url', array('admin/fees/create', 'admin/offlinepayment', 'studentfee/searchpayment', 'studentfee/feesearch', 'admin/feemaster', 'admin/feegroup',
                'admin/feetype', 'admin/feesforward', 'admin/feereminder/setting'))->update('sidebar_sub_menus', array('is_active' => 1));
            if ($db->field_exists('fees_part_payment', 'sch_settings')) {
                $db->query('ALTER TABLE `sch_settings` DROP `fees_part_payment`'); // tenancy-lint: ok schema change
            }
        });
    }
}
