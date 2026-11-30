<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * "Front CMS" is now "School Website" in the sidebar: Roles & Permissions and the module list
 * (permission_group, permission_category, sidebar_menus rows of every school) say so too.
 * Only names left as they came are changed; the short codes and language keys stay (code uses them).
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_School_website_names extends CI_Migration
{
    const RENAMES = array(
        array('permission_group', 'short_code', 'front_cms', 'name', 'Front CMS', 'School Website'),
        array('permission_category', 'short_code', 'front_cms_setting', 'name', 'Front CMS Setting', 'Website Settings'),
        array('sidebar_menus', 'lang_key', 'front_cms', 'menu', 'Front CMS', 'School Website'),
    );

    public function up()
    {
        $this->rename(4, 5);
    }

    public function down()
    {
        $this->rename(5, 4);
    }

    private function rename($from, $to)
    {
        $this->db->without_tenant(function ($db) use ($from, $to) {
            foreach (self::RENAMES as $r) {
                if ($db->table_exists($r[0]) && $db->field_exists($r[3], $r[0])) {
                    $db->where($r[1], $r[2])->where($r[3], $r[$from])->update($r[0], array($r[3] => $r[$to]));
                }
            }
        });
    }
}
