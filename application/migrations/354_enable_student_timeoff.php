<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Student Time Off — Phase 2, feature 5/14 (enable-only).
 *
 * The `student_applyleave` table, the `Apply_leave` controller (student side) and
 * the `Approve_leave` controller (admin side) already exist. The student side was
 * disabled by a redirect at the top of Apply_leave::__construct(), and the
 * `admin/student_leave` sidebar row points at a controller (`student_leave`) that
 * doesn't exist.
 *
 * This migration:
 *   1. Repoints the hidden `admin/student_leave` row at `admin/approve_leave`
 *      (the working admin page), and unhides it.
 *   2. No tables. `student_applyleave` is already tenant-scoped.
 *
 * The other two edits are code, not data (see Apply_leave.php and the student panel
 * sidebar) — they are applied manually with this migration.
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Enable_student_timeoff extends CI_Migration
{
    public function up()
    {
        $this->db->without_tenant(function ($db) {
            $db->where('url', 'admin/student_leave')->update('sidebar_sub_menus', array(
                'url'                 => 'admin/approve_leave',
                'menu'                => 'Student Time Off',
                'key'                 => 'tx_student_timeoff',
                'lang_key'            => 'tx_student_timeoff',
                'activate_controller' => 'approve_leave',
                'activate_methods'    => 'index,get_details,add,status,remove_leave,download',
                'is_active'           => 1,
            ));
        });
    }

    public function down()
    {
        $this->db->without_tenant(function ($db) {
            $db->where('url', 'admin/approve_leave')->update('sidebar_sub_menus', array(
                'url'                 => 'admin/student_leave',
                'menu'                => 'Student Time Off',
                'key'                 => 'tx_student_timeoff',
                'lang_key'            => 'tx_student_timeoff',
                'activate_controller' => 'student_leave',
                'activate_methods'    => 'index,edit',
                'is_active'           => 0,
            ));
        });
    }
}