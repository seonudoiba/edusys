<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Api_Controller.php';

/**
 * The phone's push notification token (Firebase Cloud Messaging), so the school can notify this person
 * on this phone (MOBILE_APP_PLAN.md section 5). One per signed-in phone; it goes when the phone signs out.
 *
 *   POST api/v1/devices          {push_token, platform?}  saves or replaces this phone's token
 *   POST api/v1/devices/remove                            forgets it (notifications off on this phone)
 */
class Devices extends Api_Controller
{
    public function index()
    {
        $this->need_method('POST');
        $this->need_user();
        $push = trim((string) $this->input('push_token', ''));
        if ($push === '' || strlen($push) > 255 || !preg_match('/^[A-Za-z0-9_:\-\.]+$/', $push)) {
            $this->fail(400, 'push_token', 'Send the phone\'s push notification token.');
        }
        $platform = strtolower((string) $this->input('platform', ''));
        $row = array('user_type' => $this->who['type'], 'user_id' => $this->who['id'], 'platform' => in_array($platform, array('android', 'ios', 'web'), true) ? $platform : '',
            'push_token' => $push, 'updated_at' => date('Y-m-d H:i:s'));
        // a token belongs to one phone: if someone else signed in on this phone before, it is theirs no longer
        $this->db->where('push_token', $push)->where('token_id !=', $this->who['token_id'])->delete('api_devices');
        $have = $this->db->where('token_id', $this->who['token_id'])->get('api_devices')->row();
        if ($have) {
            $this->db->where('id', (int) $have->id)->update('api_devices', $row);
        } else {
            $this->db->insert('api_devices', $row + array('token_id' => $this->who['token_id'], 'created_at' => date('Y-m-d H:i:s')));
        }
        $this->ok(array('saved' => 1));
    }

    public function remove()
    {
        $this->need_method('POST');
        $this->need_user();
        $this->db->where('token_id', $this->who['token_id'])->delete('api_devices');
        $this->ok(array('removed' => 1));
    }
}
