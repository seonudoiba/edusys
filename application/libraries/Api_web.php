<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Opening a page of the website's portal from the app, signed in as the same person
 * (MOBILE_APP_PLAN.md section 4: paying fees, a report card's PDF, anything not yet in the app).
 *
 * The app asks for a pass (api/v1/webpass, with its token) and opens the link it gets in an in-app
 * browser: api/v1/web/open/<code>. The code is random, used once and good for 60 seconds; only its
 * SHA-256 is stored. Opening it starts a website session as Site::userlogin and user/user/choose do
 * (the child chosen in the app is the current student), then goes to the page.
 * Students and parents only, and only portal pages (user/...).
 */
class Api_web
{
    const SECONDS = 60;

    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
    }

    /** A portal page the pass may open: a path under user/ (and its query), nothing else. */
    public static function clean_target($to)
    {
        $to = ltrim(trim((string) $to), '/');
        if ($to === '' || strlen($to) > 250 || !preg_match('~^user/[A-Za-z0-9_/\-]*(\?[A-Za-z0-9_=&%.\-]*)?$~', $to) || strpos($to, '//') !== false || strpos($to, '..') !== false) {
            return null;
        }
        return $to;
    }

    /** @return string the code for api/v1/web/open/<code> */
    public function create(array $who, $student_id, $target)
    {
        $code = bin2hex(random_bytes(24));
        $now = time();
        $this->CI->db->insert('api_webpasses', array(
            'code_hash' => hash('sha256', $code), 'token_id' => (int) $who['token_id'], 'user_type' => $who['type'], 'user_id' => (int) $who['id'],
            'student_id' => $student_id ? (int) $student_id : null, 'target' => $target,
            'created_at' => date('Y-m-d H:i:s', $now), 'expires_at' => date('Y-m-d H:i:s', $now + self::SECONDS),
        ));
        // passes are of no use after a minute
        $this->CI->db->where('expires_at <', date('Y-m-d H:i:s', $now - 3600))->delete('api_webpasses');
        return $code;
    }

    /** Uses up a code. @return array|null the pass, when it is valid, unused and its phone still signed in */
    public function take($code)
    {
        if (!preg_match('/^[a-f0-9]{48}$/', (string) $code)) {
            return null;
        }
        $row = $this->CI->db->where('code_hash', hash('sha256', $code))->get('api_webpasses')->row_array();
        if (!$row || $row['used_at'] !== null || strtotime($row['expires_at']) < time()) {
            return null;
        }
        $this->CI->db->where('id', (int) $row['id'])->where('used_at IS NULL', null, false)->update('api_webpasses', array('used_at' => date('Y-m-d H:i:s')));
        if ($this->CI->db->affected_rows() !== 1) {
            return null; // opened twice at once
        }
        $signed_in = $this->CI->db->where('id', (int) $row['token_id'])->count_all_results('api_tokens');
        return $signed_in ? $row : null;
    }

    /**
     * Starts the website session of a student or parent (users.id), as Site::userlogin does, with
     * $student_id (students.id) as the current student (user/user/choose). @return bool
     */
    public function start_session($type, $user_id, $student_id)
    {
        $CI = $this->CI;
        $setting = $CI->setting_model->get();
        $setting = $setting[0];
        $CI->db->select('users.*, languages.language, languages.is_rtl, students.firstname, students.middlename, students.lastname, students.image, students.gender,
            students.guardian_name, students.guardian_is, students.father_pic, students.mother_pic, students.guardian_pic,
            IFNULL(currencies.short_name, 0) AS currency_name, IFNULL(currencies.symbol, 0) AS symbol, IFNULL(currencies.base_price, 0) AS base_price, IFNULL(currencies.id, 0) AS currency', false)
            ->from('users')
            ->join('students', $type === 'parent' ? 'students.parent_id = users.id' : 'students.id = users.user_id')
            ->join('languages', 'languages.id = users.lang_id', 'left')
            ->join('currencies', 'currencies.id = users.currency_id', 'left')
            ->where('users.id', (int) $user_id)->where('users.is_active', 'yes')->limit(1);
        $u = $CI->db->get()->row();
        if (!$u || $u->role !== $type) {
            return false;
        }
        $session_id = (int) $CI->setting_model->getCurrentSession(); // its own query: before the next one is built
        $ss = $CI->db->select('student_session.id, student_session.session_id, student_session.class_id, student_session.section_id, student_session.student_id')
            ->from('student_session')->join('students', 'students.id = student_session.student_id')
            ->where('student_session.student_id', (int) $student_id)->where('student_session.session_id', $session_id)
            ->where($type === 'parent' ? 'students.parent_id' : 'students.id', $type === 'parent' ? (int) $user_id : (int) $u->user_id)
            ->get()->row_array();
        if (!$ss) {
            return false;
        }
        if ((int) $u->lang_id === 0) {
            $language = array('lang_id' => $setting['lang_id'], 'language' => $setting['language']);
        } else {
            $language = array('lang_id' => $u->lang_id, 'language' => $u->language);
        }
        if ($type === 'parent') {
            $username = $u->guardian_name;
            $image = $u->guardian_is === 'father' ? $u->father_pic : ($u->guardian_is === 'mother' ? $u->mother_pic : $u->guardian_pic);
        } else {
            $username = $CI->customlib->getFullName($u->firstname, $u->middlename, $u->lastname, $CI->setting_model->getSetting()->middlename, $CI->setting_model->getSetting()->lastname);
            $image = $u->image;
        }
        $CI->session->sess_regenerate(true);
        $CI->session->set_userdata('student', array(
            'id' => $u->id,
            'login_username' => $u->username,
            'student_id' => (int) $ss['student_id'],
            'role' => $u->role,
            'username' => $username,
            'currency' => ($u->currency == 0) ? $setting['currency_id'] : $u->currency,
            'currency_base_price' => ($u->base_price == 0) ? $setting['base_price'] : $u->base_price,
            'currency_format' => $setting['currency_format'],
            'currency_symbol' => ($u->symbol == '0') ? $setting['currency_symbol'] : $u->symbol,
            'currency_name' => ($u->currency_name == '0') ? $setting['currency'] : $u->currency_name,
            'currency_place' => $setting['currency_place'],
            'date_format' => $setting['date_format'],
            'start_week' => date('w', strtotime($setting['start_week'])),
            'timezone' => $setting['timezone'],
            'sch_name' => $setting['name'],
            'language' => $language,
            'is_rtl' => $setting['is_rtl'] == 1 ? 'enabled' : 'disabled',
            'theme' => $setting['theme'],
            'image' => $image,
            'gender' => $u->gender,
            'db_array' => array('base_url' => $setting['base_url'], 'folder_path' => $setting['folder_path'], 'db_group' => 'default'),
            'superadmin_restriction' => $setting['superadmin_restriction'],
            'from_app' => 1,
        ));
        $CI->session->set_userdata('current_class', array('session_id' => (int) $ss['session_id'], 'class_id' => (int) $ss['class_id'],
            'section_id' => (int) $ss['section_id'], 'student_session_id' => (int) $ss['id']));
        return true;
    }
}
