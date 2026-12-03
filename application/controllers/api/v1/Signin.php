<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Api_Controller.php';

/**
 * Signing in and out of the app, on the school's host (routed from api/v1/auth/*: a class named Auth would
 * clash with the website's auth library).
 *
 *   POST api/v1/auth/login        {as: "staff"|"user", username, password, code?, device?, platform?, app_version?}
 *                                 "user" is a student or a parent (one form on the website too).
 *                                 -> {token, user: (as api/v1/me)}
 *                                 401 invalid | code_required | code_wrong; 403 disabled | portal_off | portal_closed;
 *                                 429 too many tries
 *   POST api/v1/auth/logout       signs out this phone
 *   POST api/v1/auth/logout_all   signs out every phone of this person
 */
class Signin extends Api_Controller
{
    public function login()
    {
        $this->need_method('POST');
        $this->need_school();
        $as = $this->input('as', 'user') === 'staff' ? 'staff' : 'user';
        $username = trim((string) $this->input('username', ''));
        $password = (string) $this->input('password', '');
        if ($username === '' || $password === '') {
            $this->fail(400, 'missing', 'Type your username and password.');
        }
        if ($this->api_auth->throttled($username)) {
            $this->fail(429, 'too_many', 'Too many tries. Wait 15 minutes, then try again.');
        }
        $r = $this->api_auth->check($as, $username, $password);
        if (!$r['ok']) {
            if ($r['error'] === 'invalid') {
                $this->api_auth->failed($username);
                $this->fail(401, 'invalid', $r['message']);
            }
            $this->fail(403, $r['error'], $r['message']);
        }
        if ($r['gauth'] !== null) {
            $code = (string) $this->input('code', '');
            if ($code === '') {
                $this->fail(401, 'code_required', 'Type the 6-digit code from your authenticator app.');
            }
            if (!$this->api_auth->verify_code($r['gauth'], $code)) {
                $this->api_auth->failed($username);
                $this->fail(401, 'code_wrong', 'That code is not right. Type the current 6-digit code from your authenticator app.');
            }
        }
        if ($r['type'] !== 'staff') {
            $this->need_portal_open($r['type']);
        }
        $token = $this->api_auth->issue($r['type'], $r['id'], $this->input('device', ''), strtolower((string) $this->input('platform', '')), $this->input('app_version', ''));
        $this->load->library('Api_people');
        $this->ok(array('token' => $token, 'user' => $this->api_people->describe($r['type'], $r['id'])), 201);
    }

    public function logout()
    {
        $this->need_method('POST');
        $this->need_user();
        $this->api_auth->revoke($this->who['token_id']);
        $this->ok(array('signed_out' => 1));
    }

    public function logout_all()
    {
        $this->need_method('POST');
        $this->need_user();
        $this->ok(array('signed_out' => $this->api_auth->revoke_all($this->who['type'], $this->who['id'])));
    }
}
