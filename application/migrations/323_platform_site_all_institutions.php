<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * The platform website (edusys.ng) speaks to every kind of school, not only primary and secondary:
 *   - About: "every term" becomes "every session";
 *   - Privacy Policy: the payment companies are no longer named ("our licensed payment providers").
 *   - the "Features" menu item is removed: it opened the Product page too (/features redirects to
 *     /product), so the menu showed the same page twice. Undoing this migration doesn't bring it back.
 * Only exact old sentences are replaced, so text changed by hand is left alone. The homepage slider
 * (Website Design) is not touched. Only the platform school changes; school websites are untouched.
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Platform_site_all_institutions extends CI_Migration
{
    /** slug => old sentence => new sentence. */
    const PAGES = array(
        'about-us' => array(
            'A school\'s administration is the same work every term:' => 'A school\'s administration is the same work every session:',
        ),
        'privacy-policy' => array(
            'Card and bank details are entered with our payment providers (Paystack, Flutterwave, Monnify, Interswitch or Remita) and are not stored by EduSYS.'
                => 'Card and bank details are entered with our licensed payment providers and are not stored by EduSYS.',
        ),
    );

    public function up()
    {
        $this->apply(false);
    }

    public function down()
    {
        $this->apply(true);
    }

    private function apply($reverse)
    {
        $this->db->without_tenant(function ($db) use ($reverse) {
            $school = $db->select('id')->where('is_platform', 1)->get('school')->row();
            if (!$school) {
                return; // a fresh install: the content seed already has the new text
            }
            if (!$reverse) {
                // "Features" in the menus opened the same page as "Product" (/features redirects to /product).
                foreach ($db->select('id, ext_url_link')->where(array('school_id' => (int) $school->id, 'ext_url' => 1))->get('front_cms_menu_items')->result_array() as $m) {
                    $link = rtrim(strtolower(trim((string) $m['ext_url_link'])), '/');
                    if ($link === 'features' || preg_match('~^(https?://[^/]+)?/features$~', $link)) {
                        $db->where('id', (int) $m['id'])->delete('front_cms_menu_items');
                    }
                }
            }
            foreach (self::PAGES as $slug => $map) {
                $map = $reverse ? array_flip($map) : $map;
                foreach ($db->select('id, description')->where(array('school_id' => (int) $school->id, 'slug' => $slug))->get('front_cms_pages')->result_array() as $p) {
                    $new = strtr((string) $p['description'], $map);
                    if ($new !== (string) $p['description']) {
                        $db->where('id', (int) $p['id'])->update('front_cms_pages', array('description' => $new));
                    }
                }
            }
        });
    }
}
