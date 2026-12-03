<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Api_Controller.php';

/**
 * The app's first screen: which school? Asked of the platform host (edusys.ng), before signing in.
 *
 *   GET api/v1/schools/lookup?code=jena    one school by its code (the subdomain)
 *   GET api/v1/schools/lookup?q=jena aca   up to 10 schools whose name or code contains the words (3+ letters)
 *
 * Each school: name, code, its address for the API, logo, colour, kind (k12 or higher), who may sign in.
 * Only schools that are open, set up and whose plan includes the app.
 */
class Schools extends Api_Controller
{
    public function lookup()
    {
        if (!Tenant::is_platform()) {
            $this->fail(404, 'use_platform', 'Ask the main EduSYS address for this.');
        }
        $code = strtolower(trim((string) $this->input('code', '')));
        $q = trim((string) $this->input('q', ''));
        if ($code === '' && mb_strlen($q) < 3) {
            $this->fail(400, 'too_short', 'Type the school\'s code, or at least 3 letters of its name.');
        }
        $this->load->library('Plan_limits');
        $rows = $this->db->without_tenant(function ($db) use ($code, $q) {
            $db->select('id, school_name, subdomain, institution_type')->from('school')
                ->where(array('status' => 1, 'is_platform' => 0, 'cron_flag' => 1));
            if ($code !== '') {
                $db->where('subdomain', $code);
            } else {
                $db->group_start();
                foreach (preg_split('/\s+/', mb_substr($q, 0, 60)) as $word) {
                    $db->group_start()->like('school_name', $word)->or_like('subdomain', $word)->group_end();
                }
                $db->group_end();
            }
            return $db->order_by('school_name')->limit($code !== '' ? 1 : 10)->get()->result_array();
        });
        $out = array();
        foreach ($rows as $r) {
            if (!$this->plan_limits->app_allowed((int) $r['id'])) {
                continue;
            }
            $out[] = $this->describe($r);
        }
        if ($code !== '' && !$out) {
            $this->fail(404, 'not_found', 'No school uses that code. Check it with the school.');
        }
        $this->ok($code !== '' ? $out[0] : $out);
    }

    private function describe(array $r)
    {
        $id = (int) $r['id'];
        $base = $this->school_address($r['subdomain']);
        $info = $this->db->without_tenant(function ($db) use ($id) {
            return array(
                'set' => $db->select('admin_logo, app_logo, app_primary_color_code, student_panel_login, parent_panel_login')->where('school_id', $id)->get('sch_settings')->row_array(),
                'front' => $db->select('theme, theme_options')->where('school_id', $id)->get('front_cms_settings')->row(),
            );
        });
        $set = $info['set'] ?: array();
        $color = !empty($set['app_primary_color_code']) && preg_match('/^#[0-9a-f]{6}$/i', $set['app_primary_color_code']) ? $set['app_primary_color_code'] : null;
        if ($color === null) {
            $this->load->library('Site_theme');
            $o = $this->site_theme->options($info['front']);
            $color = isset($o['primary']) ? $o['primary'] : '#1e4f8c';
        }
        $logo = !empty($set['admin_logo']) ? $base . 'uploads/school_content/admin_logo/' . rawurlencode($set['admin_logo']) : null;
        require_once APPPATH . 'libraries/Institution.php';
        $type = isset(Institution::TYPES[$r['institution_type']]) ? $r['institution_type'] : 'secondary';
        return array(
            'name' => $r['school_name'],
            'code' => $r['subdomain'],
            'api' => $base . 'api/v1/',
            'website' => $base,
            'logo' => $logo,
            'color' => $color,
            'kind' => $type === 'secondary' ? 'k12' : 'higher', // 'secondary' is every nursery, primary and secondary school
            'institution_type' => $type,
            'sign_in' => array('staff' => true, 'students' => !empty($set['student_panel_login']), 'parents' => !empty($set['student_panel_login']) && !empty($set['parent_panel_login'])),
        );
    }

    /** https://<code>.<base domain>/ (with this request's port, for local test servers). */
    private function school_address($subdomain)
    {
        $domain = (string) $this->config->item('tenancy_base_domain'); // loaded by the Tenant hook
        $https = is_https() || $this->config->item('tenancy_force_https');
        $host = (string) $this->input->server('HTTP_HOST');
        $port = preg_match('/:(\d+)$/', $host, $m) ? (int) $m[1] : null;
        $show = $port !== null && !($https ? $port === 443 : $port === 80);
        return ($https ? 'https' : 'http') . '://' . $subdomain . '.' . $domain . ($show ? ':' . $port : '') . '/';
    }
}
