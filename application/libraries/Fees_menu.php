<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * The Fees menu in a school's sidebar (FEES_PLAN.md phase 1): seven entries, organised around what staff do.
 *
 *   Overview                 admin/fees
 *   Students                 admin/fees/collections   find a student, their fees, record a payment
 *   Payments                 admin/fees/payments      transfers to approve, online payments, takings, find a receipt
 *   Set up fees              admin/fees/setup         fee items, class fees, amounts, due dates, transport and hostel
 *   Discounts & adjustments  admin/fees/adjust        discounts, late admissions, carry forward
 *   Reminders & reports      admin/fees/followup
 *   Settings                 admin/fees/settings      part payments, bank transfers, payment methods
 *
 * The classic screens (Fees Type, Group, Master, Collect Fees, Search Payment, Offline Bank Payments…) stay and are
 * reached from these pages; they are hidden from the sidebar and light up the entry they belong to. Migrations
 * 293, 294 and 335 for existing schools, School_provisioner for new ones. Running it again changes nothing.
 */
class Fees_menu
{
    const ENTRIES = array(
        // url => [label, permission, activate_methods (methods of the fees controller, or other pages by address), lang_key]
        'admin/fees' => array('Overview', "('collect_fees', 'can_view')", 'index,charge,edit,remove,remind,term', 'fees_overview'),
        'admin/fees/collections' => array('Students', "('collect_fees', 'can_view')",
            'collections,studentfee/index,studentfee/addfee,studentfee/getProcessingfees,studentfee/feegroupmodal', 'collect_fees'),
        'admin/fees/payments' => array('Payments', "('collect_fees', 'can_view') || ('offline_bank_payments', 'can_view') || ('search_fees_payment', 'can_view')",
            'payments,takings,admin/offlinepayment,studentfee/searchpayment,studentfee/printFeesByGroup', 'fees_payments'),
        'admin/fees/setup' => array('Set up fees', "('fees_master', 'can_view') || ('fees_type', 'can_view') || ('fees_group', 'can_view')",
            'setup,create,repeat,admin/feemaster,admin/feegroup,admin/feetype', 'fees_setup'),
        'admin/fees/adjust' => array('Discounts & adjustments', "('fees_discount', 'can_view') || ('fees_carry_forward', 'can_view')",
            'adjust,discounts,carryforward,catchup,admin/feediscount,admin/feesforward', 'fees_discounts_balances'),
        'admin/fees/followup' => array('Reminders & reports', "('collect_fees', 'can_view') || ('search_due_fees', 'can_view')",
            'followup,admin/feereminder,studentfee/feesearch', 'fees_followup'),
        'admin/fees/settings' => array('Settings', "('fees_master', 'can_edit')", 'settings', 'fees_settings'),
    );

    /** Classic entries reached from the pages above: hidden from the sidebar (their pages stay). */
    const RETIRED = array('studentfee', 'admin/feediscount', 'admin/fees/create', 'admin/offlinepayment', 'studentfee/searchpayment', 'studentfee/feesearch',
        'admin/feemaster', 'admin/feegroup', 'admin/feetype', 'admin/feesforward', 'admin/feereminder/setting');

    /** Kept for migrations 293/294: arranging is all install() does now. */
    public function refresh()
    {
        $db = get_instance()->db;
        foreach ($db->select('school_id')->where('lang_key', 'fees_collection')->get('sidebar_menus')->result_array() as $m) {
            $this->install((int) $m['school_id']);
        }
    }

    /** Arranges a school's Fees menu (call inside without_tenant, or with the school as tenant). @return int entries added */
    public function install($school_id)
    {
        $db = get_instance()->db;
        $sid = (int) $school_id;
        $menu = $db->select('id, permission_group_id')->where(array('school_id' => $sid, 'lang_key' => 'fees_collection'))->get('sidebar_menus')->row();
        if (!$menu) {
            return 0;
        }
        $added = 0;
        $level = 1;
        foreach (self::ENTRIES as $url => $e) {
            $row = array('menu' => $e[0], 'key' => $e[3], 'lang_key' => $e[3], 'level' => $level, 'access_permissions' => $e[1], 'activate_controller' => 'fees',
                'activate_methods' => $e[2], 'is_active' => 1, 'sidebar_menu_id' => (int) $menu->id);
            $have = $db->select('id')->where(array('school_id' => $sid, 'url' => $url))->get('sidebar_sub_menus')->row();
            if ($have) {
                $db->where('id', (int) $have->id)->update('sidebar_sub_menus', $row);
            } else {
                $db->insert('sidebar_sub_menus', $row + array('school_id' => $sid, 'url' => $url, 'permission_group_id' => $menu->permission_group_id, 'addon_permission' => null));
                $added++;
            }
            $level++;
        }
        // the classic entries after them, hidden
        foreach ($db->select('id')->where(array('school_id' => $sid, 'sidebar_menu_id' => (int) $menu->id))->where_not_in('url', array_keys(self::ENTRIES))
            ->order_by('level')->get('sidebar_sub_menus')->result_array() as $r) {
            $db->where('id', (int) $r['id'])->update('sidebar_sub_menus', array('level' => $level++));
        }
        $db->where('school_id', $sid)->where_in('url', self::RETIRED)->update('sidebar_sub_menus', array('is_active' => 0));
        return $added;
    }
}
