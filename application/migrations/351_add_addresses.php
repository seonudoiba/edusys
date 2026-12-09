<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Addresses — Phase 2 module 2/14.
 *
 * Creates `user_addresses` table and unhides the `user/addresses` sidebar entry
 * under System Settings.
 */
class Migration_Add_addresses extends CI_Migration
{
    public function up()
    {
        if (!$this->db->table_exists('user_addresses')) {
            $this->db->query("CREATE TABLE `user_addresses` (
                `id` int NOT NULL AUTO_INCREMENT,
                `school_id` int NOT NULL,
                `user_type` enum('student','parent','staff') NOT NULL,
                `user_id` int NOT NULL,
                `label` varchar(50) NOT NULL,
                `line1` varchar(255) NOT NULL,
                `line2` varchar(255) NULL,
                `city` varchar(100) NOT NULL,
                `state` varchar(100) NULL,
                `postal_code` varchar(30) NULL,
                `country` varchar(2) NOT NULL DEFAULT 'NG',
                `phone` varchar(30) NULL,
                `is_default` tinyint(1) NOT NULL DEFAULT 0,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_user_addresses_label` (`school_id`, `user_type`, `user_id`, `label`),
                KEY `idx_user_addresses_owner` (`school_id`, `user_type`, `user_id`),
                CONSTRAINT `fk_user_addresses_school` FOREIGN KEY (`school_id`) REFERENCES `school` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); // tenancy-lint: ok schema change
        }

        $this->db->data_cache = array();
        $this->db->without_tenant(function ($db) {
            // Phase 1 (340) looked up 'general_setting' instead of 'system_settings', so ensure
            // the 'addresses' category, Admin grant, and submenu permission_group_id exist.
            $schools = $db->select('id')->where('is_platform', 0)->get('school')->result_array();
            foreach ($schools as $school) {
                $sid = (int) $school['id'];
                $grp = $db->select('id')->where(array('school_id' => $sid, 'short_code' => 'system_settings'))
                    ->get('permission_group')->row_array();
                if ($grp) {
                    $gid = (int) $grp['id'];
                    $cat = $db->select('id')->where(array('school_id' => $sid, 'short_code' => 'addresses'))
                        ->get('permission_category')->row_array();
                    if ($cat) {
                        $cid = (int) $cat['id'];
                    } else {
                        $db->insert('permission_category', array(
                            'school_id'     => $sid,
                            'perm_group_id' => $gid,
                            'name'          => 'Addresses',
                            'short_code'    => 'addresses',
                            'enable_view'   => 1,
                            'enable_add'    => 1,
                            'enable_edit'   => 1,
                            'enable_delete' => 1,
                        ));
                        $cid = (int) $db->insert_id();
                    }
                    $has_rp = $db->where(array('school_id' => $sid, 'role_id' => 1, 'perm_cat_id' => $cid))
                        ->count_all_results('roles_permissions');
                    if (!$has_rp) {
                        $db->insert('roles_permissions', array(
                            'school_id'   => $sid,
                            'role_id'     => 1,
                            'perm_cat_id' => $cid,
                            'can_view'    => 1,
                            'can_add'     => 1,
                            'can_edit'    => 1,
                            'can_delete'  => 1,
                        ));
                    }
                    $db->where(array('school_id' => $sid, 'url' => 'user/addresses'))
                        ->update('sidebar_sub_menus', array('is_active' => 1, 'permission_group_id' => $gid));
                } else {
                    $db->where(array('school_id' => $sid, 'url' => 'user/addresses'))
                        ->update('sidebar_sub_menus', array('is_active' => 1));
                }
            }
        });
    }

    public function down()
    {
        $this->db->without_tenant(function ($db) {
            $db->where('url', 'user/addresses')->update('sidebar_sub_menus', array('is_active' => 0));
        });

        if ($this->db->table_exists('user_addresses')) {
            $this->db->query('DROP TABLE `user_addresses`'); // tenancy-lint: ok schema change
        }
    }
}
