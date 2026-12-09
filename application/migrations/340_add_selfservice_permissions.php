<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Self-service & community modules — Phase 1 (structure only).
 *
 * Adds, for every non-platform school:
 *   - permission group `community` (new) and `academic_calendar` (new)
 *   - 14 permission categories for the new modules
 *   - 2 new top-level sidebar menus: Academic Calendar, Community
 *   - 14 sidebar sub-menus
 *   - Admin role grants for every new category
 *
 * Every new menu row is inserted hidden (sidebar_display = 0, is_active = 0), so the
 * school sees no change until the matching Phase 2 feature ships. Roles & Permissions
 * can be wired immediately, because the permission categories exist as soon as this runs.
 *
 * Tertiary-only entries (Thesis, Course Change, OMR) are inserted for every school but
 * never activated automatically — Phase 2 will gate them by institution type.
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Add_selfservice_permissions extends CI_Migration
{
    /** short_code => [name, view, add, edit, delete] */
    private $categories = array(
        'academic_calendar'  => array('Academic Calendar', 1, 1, 1, 1),
        'tx_thesis'          => array('Thesis / Dissertation', 1, 1, 1, 0),
        'tx_course_change'   => array('Course Change Requests', 1, 1, 1, 0),
        'omr_exam'           => array('OMR Exams', 1, 1, 1, 0),
        'asset_requests'     => array('Asset Requests', 1, 1, 1, 0),
        'dms'                => array('Document Management (DMS)', 1, 1, 1, 1),
        'digital_library'    => array('Digital Library', 1, 1, 1, 0),
        'your_orders'        => array('Your Orders', 1, 0, 0, 0),
        'alumni_jobs'        => array('Alumni Jobs', 1, 1, 1, 0),
        'addresses'          => array('Addresses', 1, 1, 1, 1),
        'discuss'            => array('Discuss (Forums)', 1, 1, 0, 1),
        'newsletters'        => array('Newsletters', 1, 0, 1, 0),
        'student_timeoff'    => array('Student Time Off', 1, 1, 0, 0),
        'student_grievance'  => array('Student Grievances', 1, 1, 0, 0),
    );

    /** lang_key => [group_short_code, group_name, icon, level, access_permissions] */
    private $menus = array(
        'academic_calendar' => array('academic_calendar', 'Academic Calendar', 'fa fa-calendar', 3,
            "('academic_calendar', 'can_view')"),
        'community' => array('community', 'Community', 'fa fa-users', 27,
            "('student_grievance', 'can_view') || ('alumni_jobs', 'can_view')"),
    );

    /** url => [label, permission, controller, methods, parent_menu_lang_key, permission_group_short_code, tertiary_only] */
    private $submenus = array(
        'admin/calendar'          => array('Academic Calendar',  "('academic_calendar', 'can_view')",  'calendar',      'index,edit',   'academic_calendar',   'academic_calendar',   false),
        'tertiary/thesis'         => array('Thesis',              "('tx_thesis', 'can_view')",          'thesis',        'index,edit',   'tertiary_academics',  'tertiary_academics',  true),
        'tertiary/course_change'  => array('Course Change Requests', "('tx_course_change', 'can_view')", 'course_change', 'index,edit',   'tertiary_academics',  'tertiary_academics',  true),
        'tertiary/omr'            => array('OMR Exams',           "('omr_exam', 'can_view')",           'omr',           'index,edit',   'tertiary_results',    'tertiary_results',    true),
        'admin/asset_requests'    => array('Asset Requests',      "('asset_requests', 'can_view')",     'asset_requests','index,edit',   'inventory',           'inventory',           false),
        'admin/dms'               => array('Document Management', "('dms', 'can_view')",                'dms',           'index,edit',   'download_center',     'download_center',     false),
        'admin/digital_library'   => array('Digital Library',     "('digital_library', 'can_view')",    'digital_library','index,edit',  'library',             'library',             false),
        'admin/orders'            => array('Your Orders',         "('your_orders', 'can_view')",        'orders',        'index',        'fees_collection',     'fees_collection',     false),
        'admin/alumni_jobs'       => array('Alumni Jobs',         "('alumni_jobs', 'can_view')",        'alumni_jobs',   'index,edit',   'community',           'community',           false),
        'user/addresses'          => array('Addresses',           "('addresses', 'can_view')",          'addresses',     'index,edit',   'system_setting',      'general_setting',     false),
        'admin/discuss'           => array('Discuss',             "('discuss', 'can_view')",            'discuss',       'index,edit',   'communicate',         'communicate',         false),
        'admin/newsletters'       => array('Subscribed Newsletters', "('newsletters', 'can_view')",     'newsletters',   'index,edit',   'communicate',         'communicate',         false),
        'admin/student_leave'     => array('Student Time Off',    "('student_timeoff', 'can_view')",    'student_leave', 'index,edit',   'community',           'community',           false),
        'admin/grievances'        => array('Grievances',          "('student_grievance', 'can_view')",  'grievances',    'index,edit',   'community',           'community',           false),
    );

    /** Map a new category to the group it lives in (used only when inserting). */
    private function group_for_category($code)
    {
        switch ($code) {
            case 'academic_calendar':  return 'academic_calendar';
            case 'tx_thesis':
            case 'tx_course_change':   return 'tertiary_academics';
            case 'omr_exam':           return 'tertiary_results';
            case 'asset_requests':     return 'inventory';
            case 'dms':                return 'download_center';
            case 'digital_library':    return 'library';
            case 'your_orders':        return 'fees_collection';
            case 'addresses':          return 'general_setting';
            case 'discuss':
            case 'newsletters':        return 'communicate';
            case 'alumni_jobs':
            case 'student_timeoff':
            case 'student_grievance':  return 'community';
        }
        return null;
    }

    public function up()
    {
        $cats  = $this->categories;
        $menus = $this->menus;
        $subs  = $this->submenus;
        $self  = $this;
        $this->db->without_tenant(function ($db) use ($cats, $menus, $subs, $self) {

            $schools = $db->select('id, institution_type')->where('is_platform', 0)->get('school')->result_array();

            foreach ($schools as $school) {
                $sid  = (int) $school['id'];
                $type = isset($school['institution_type']) ? (string) $school['institution_type'] : 'secondary';
                $is_tertiary = ($type !== 'secondary');

                // 1a. Ensure the two new permission groups
                $group_ids = array();
                foreach ($menus as $lang_key => $m) {
                    $existing = $db->select('id')->where(array('school_id' => $sid, 'short_code' => $m[0]))
                        ->get('permission_group')->row_array();
                    if ($existing) {
                        $group_ids[$lang_key] = (int) $existing['id'];
                        $db->where('id', $group_ids[$lang_key])->update('permission_group', array('is_active' => 1));
                    } else {
                        $db->insert('permission_group', array(
                            'school_id'  => $sid,
                            'name'       => $m[1],
                            'short_code' => $m[0],
                            'is_active'  => 1,
                            'system'     => 0,
                        ));
                        $group_ids[$lang_key] = (int) $db->insert_id();
                    }
                }
                // Groups the submenus piggyback on
                foreach (array('tertiary_academics','tertiary_results','inventory','download_center','library',
                               'fees_collection','general_setting','communicate') as $sc) {
                    if (isset($group_ids[$sc])) {
                        continue;
                    }
                    $g = $db->select('id')->where(array('school_id' => $sid, 'short_code' => $sc))
                        ->get('permission_group')->row_array();
                    if ($g) {
                        $group_ids[$sc] = (int) $g['id'];
                    }
                }

                // 1b. Ensure the 14 categories
                $cat_ids = array();
                foreach ($cats as $code => $c) {
                    $existing = $db->select('id')->where(array('school_id' => $sid, 'short_code' => $code))
                        ->get('permission_category')->row_array();
                    if ($existing) {
                        $cat_ids[$code] = (int) $existing['id'];
                        continue;
                    }
                    $gkey = $self->group_for_category($code);
                    if ($gkey === null || !isset($group_ids[$gkey])) {
                        continue;
                    }
                    $db->insert('permission_category', array(
                        'school_id'     => $sid,
                        'perm_group_id' => $group_ids[$gkey],
                        'name'          => $c[0],
                        'short_code'    => $code,
                        'enable_view'   => $c[1],
                        'enable_add'    => $c[2],
                        'enable_edit'   => $c[3],
                        'enable_delete' => $c[4],
                    ));
                    $cat_ids[$code] = (int) $db->insert_id();
                }

                // 1c. Admin role grants
                foreach ($cat_ids as $code => $cat_id) {
                    $c = $cats[$code];
                    $has = $db->where(array('school_id' => $sid, 'role_id' => 1, 'perm_cat_id' => $cat_id))
                        ->count_all_results('roles_permissions');
                    if (!$has) {
                        $db->insert('roles_permissions', array(
                            'school_id'   => $sid,
                            'role_id'     => 1,
                            'perm_cat_id' => $cat_id,
                            'can_view'    => $c[1],
                            'can_add'     => $c[2],
                            'can_edit'    => $c[3],
                            'can_delete'  => $c[4],
                        ));
                    }
                }

                // 1d. Two new top-level menus (hidden)
                $menu_ids = array();
                foreach ($menus as $lang_key => $m) {
                    $existing = $db->select('id')->where(array('school_id' => $sid, 'lang_key' => $lang_key))
                        ->get('sidebar_menus')->row_array();
                    $data = array(
                        'permission_group_id' => $group_ids[$lang_key],
                        'icon'                => $m[2],
                        'menu'                => $m[1],
                        'activate_menu'       => $lang_key,
                        'lang_key'            => $lang_key,
                        'level'               => $m[3],
                        'sidebar_display'     => 0, // hidden until Phase 2
                        'access_permissions'  => $m[4],
                        'is_active'           => 1,
                    );
                    if ($existing) {
                        $menu_ids[$lang_key] = (int) $existing['id'];
                        $db->where('id', $menu_ids[$lang_key])->update('sidebar_menus', $data);
                    } else {
                        $db->insert('sidebar_menus', $data + array('school_id' => $sid, 'system_level' => 0));
                        $menu_ids[$lang_key] = (int) $db->insert_id();
                    }
                }

                // 1e. Submenus
                $parent_ids = array();
                foreach ($subs as $url => $s) {
                    $parent_key = $s[4];
                    if (!isset($parent_ids[$parent_key])) {
                        if (isset($menu_ids[$parent_key])) {
                            $parent_ids[$parent_key] = $menu_ids[$parent_key];
                        } else {
                            $row = $db->select('id')->where(array('school_id' => $sid, 'lang_key' => $parent_key))
                                ->get('sidebar_menus')->row_array();
                            $parent_ids[$parent_key] = $row ? (int) $row['id'] : null;
                        }
                    }
                    if ($parent_ids[$parent_key] === null) {
                        continue;
                    }
                    $key = 'tx_' . str_replace('tertiary/', '', $url);
                    $pgroup_id = isset($group_ids[$s[5]]) ? $group_ids[$s[5]] : null;
                    $existing = $db->select('id')->where(array('school_id' => $sid, 'url' => $url))
                        ->get('sidebar_sub_menus')->row_array();
                    $data = array(
                        'sidebar_menu_id'     => $parent_ids[$parent_key],
                        'menu'                => $s[0],
                        'key'                 => $key,
                        'lang_key'            => $key,
                        'url'                 => $url,
                        'level'               => 999,
                        'access_permissions'  => $s[1],
                        'permission_group_id' => $pgroup_id,
                        'activate_controller' => $s[2],
                        'activate_methods'    => $s[3],
                        'addon_permission'    => '',
                        'is_active'           => 0, // hidden until Phase 2
                    );
                    if ($existing) {
                        $db->where('id', (int) $existing['id'])->update('sidebar_sub_menus', $data);
                    } else {
                        $db->insert('sidebar_sub_menus', $data + array('school_id' => $sid));
                    }
                }
            }
        });
    }

    public function down()
    {
        $cats  = array_keys($this->categories);
        $menus = array_keys($this->menus);
        $subs  = array_keys($this->submenus);
        $this->db->without_tenant(function ($db) use ($cats, $menus, $subs) {
            foreach ($db->select('id')->where('is_platform', 0)->get('school')->result_array() as $school) {
                $sid = (int) $school['id'];
                $db->where('school_id', $sid)->where_in('url', $subs)->delete('sidebar_sub_menus');
                $db->where('school_id', $sid)->where_in('lang_key', $menus)->delete('sidebar_menus');
                $cat_ids = array_column(
                    $db->select('id')->where('school_id', $sid)->where_in('short_code', $cats)
                        ->get('permission_category')->result_array(),
                    'id'
                );
                if ($cat_ids) {
                    $db->where('school_id', $sid)->where_in('perm_cat_id', $cat_ids)->delete('roles_permissions');
                    $db->where('school_id', $sid)->where_in('id', $cat_ids)->delete('permission_category');
                }
                $db->where('school_id', $sid)
                   ->where_in('short_code', array('community', 'academic_calendar'))
                   ->delete('permission_group');
            }
        });
    }
}