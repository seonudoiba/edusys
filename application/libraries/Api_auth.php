<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Sign-in for the mobile app API (controllers/api/v1, MOBILE_APP_PLAN.md section 2).
 *
 * The same accounts and checks as the website (Site::login for staff, Site::userlogin for students and
 * parents, two-factor codes where the school uses them), then a token for the phone: 48 random bytes,
 * given once, stored only as its SHA-256 in api_tokens (this school's rows). A token lasts 180 days from
 * its last use. Too many failed sign-ins from one address or for one username are refused for a while.
 */
class Api_auth
{
    const TOKEN_DAYS = 180;
    const FAIL_WINDOW = 900;     // seconds
    const FAIL_PER_IP = 20;
    const FAIL_PER_USER = 8;

    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
    }

    /** Whether this address or username has failed too often lately. */
    public function throttled($username)
    {
        $since = date('Y-m-d H:i:s', time() - self::FAIL_WINDOW);
        $ip = $this->ip();
        $by_ip = $this->CI->db->where('ip', $ip)->where('created_at >=', $since)->count_all_results('api_login_failures');
        $by_user = $username === '' ? 0 : $this->CI->db->where('username', mb_substr($username, 0, 120))->where('created_at >=', $since)->count_all_results('api_login_failures');
        return $by_ip >= self::FAIL_PER_IP || $by_user >= self::FAIL_PER_USER;
    }

    public function failed($username)
    {
        $this->CI->db->insert('api_login_failures', array('ip' => $this->ip(), 'username' => mb_substr((string) $username, 0, 120), 'created_at' => date('Y-m-d H:i:s')));
        // old rows are of no use
        $this->CI->db->where('created_at <', date('Y-m-d H:i:s', time() - 86400))->delete('api_login_failures');
    }

    /**
     * Checks a username and password the way the website does.
     * @param string $side 'staff' or 'user' (student or parent)
     * @return array ['ok' => true, 'type' => staff|student|parent, 'id' => staff.id|users.id, 'gauth' => secret|null]
     *               or ['ok' => false, 'error' => code, 'message' => text]
     */
    public function check($side, $username, $password)
    {
        $CI = $this->CI;
        if ($side === 'staff') {
            $staff = $CI->staff_model->checkLogin(array('email' => $username, 'password' => $password));
            if (!$staff) {
                return $this->no('invalid', 'The username or password is not right.');
            }
            if (!$staff->is_active) {
                return $this->no('disabled', 'This account is switched off. Contact the school.');
            }
            return array('ok' => true, 'type' => 'staff', 'id' => (int) $staff->id, 'gauth' => $this->gauth_secret('staff', (int) $staff->id));
        }
        $school = $CI->setting_model->get();
        $school = $school[0];
        if (empty($school['student_panel_login'])) {
            return $this->no('portal_off', 'The school has not opened sign-in for students and parents.');
        }
        $found = $CI->user_model->checkLogin(array('username' => $username, 'password' => $password));
        if (empty($found)) {
            return $this->no('invalid', 'The username or password is not right.');
        }
        $user = $found[0];
        if ($user->is_active !== 'yes') {
            return $this->no('disabled', 'This account is switched off. Contact the school.');
        }
        if ($user->role === 'parent' && empty($school['parent_panel_login'])) {
            return $this->no('portal_off', 'The school has not opened sign-in for parents.');
        }
        if (!in_array($user->role, array('student', 'parent'), true)) {
            return $this->no('invalid', 'The username or password is not right.');
        }
        return array('ok' => true, 'type' => $user->role, 'id' => (int) $user->id, 'gauth' => $this->gauth_secret('user', (int) $user->id));
    }

    /** The person's two-factor secret when the school uses two-factor sign-in and they have set it up. */
    private function gauth_secret($type, $id)
    {
        $CI = $this->CI;
        if (!$CI->module_lib->hasModule('google_authenticator') || !$CI->module_lib->hasActive('google_authenticator')) {
            return null;
        }
        $CI->load->model('google_authenticator/gauthuser_model');
        $g = $CI->gauthuser_model->getByUser($type, $id);
        return $g && !empty($g->secret_code) ? $g->secret_code : null;
    }

    public function verify_code($secret, $code)
    {
        $this->CI->load->library('Google_authenticator');
        $code = preg_replace('/\D+/', '', (string) $code);
        return $code !== '' && $this->CI->google_authenticator->verifyQR($secret, $code);
    }

    /** A new token for the person on this phone. @return string the token (shown once) */
    public function issue($type, $id, $device = '', $platform = '', $app_version = '')
    {
        $token = 'eds_' . bin2hex(random_bytes(24));
        $now = date('Y-m-d H:i:s');
        $this->CI->db->insert('api_tokens', array(
            'token_hash' => hash('sha256', $token), 'user_type' => $type, 'user_id' => (int) $id,
            'device' => mb_substr(trim((string) $device), 0, 120), 'platform' => in_array($platform, array('android', 'ios', 'web'), true) ? $platform : '',
            'app_version' => mb_substr(trim((string) $app_version), 0, 20), 'ip' => $this->ip(),
            'created_at' => $now, 'last_used_at' => $now, 'expires_at' => date('Y-m-d H:i:s', time() + self::TOKEN_DAYS * 86400),
        ));
        return $token;
    }

    /** The token row for an Authorization header, still valid; its life is extended. @return array|null */
    public function find($header)
    {
        if (!preg_match('/^Bearer\s+(eds_[a-f0-9]{48})$/i', trim((string) $header), $m)) {
            return null;
        }
        $row = $this->CI->db->where('token_hash', hash('sha256', strtolower($m[1])))->get('api_tokens')->row_array();
        if (!$row || strtotime($row['expires_at']) < time()) {
            return null;
        }
        // record the use at most every 10 minutes
        if (!$row['last_used_at'] || strtotime($row['last_used_at']) < time() - 600) {
            $this->CI->db->where('id', (int) $row['id'])->update('api_tokens', array('last_used_at' => date('Y-m-d H:i:s'),
                'expires_at' => date('Y-m-d H:i:s', time() + self::TOKEN_DAYS * 86400)));
        }
        return $row;
    }

    /** Signs out one phone (and forgets its push token). */
    public function revoke($token_id)
    {
        $this->CI->db->where('token_id', (int) $token_id)->delete('api_devices');
        $this->CI->db->where('id', (int) $token_id)->delete('api_tokens');
    }

    /** Signs out every phone of a person (a password change, "sign out everywhere"). @return int phones signed out */
    public function revoke_all($type, $id)
    {
        $this->CI->db->where(array('user_type' => $type, 'user_id' => (int) $id))->delete('api_devices');
        $this->CI->db->where(array('user_type' => $type, 'user_id' => (int) $id))->delete('api_tokens');
        return $this->CI->db->affected_rows();
    }

    private function no($code, $message)
    {
        return array('ok' => false, 'error' => $code, 'message' => $message);
    }

    private function ip()
    {
        return mb_substr((string) $this->CI->input->ip_address(), 0, 45);
    }
}
