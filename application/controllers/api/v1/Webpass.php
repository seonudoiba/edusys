<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Api_Controller.php';

/**
 * A one-use link that opens a page of the website's portal signed in (libraries/Api_web.php).
 *
 *   POST api/v1/webpass {to, student_id?}   to: a portal page, a name below or a path under user/
 *        -> {url, expires_in}               open url in an in-app browser within 60 seconds
 *
 * Names: fees (fees and Pay all dues), idcard, profile, reportcards, timetable, homework.
 */
class Webpass extends Api_Controller
{
    const PAGES = array(
        'fees' => 'user/user/getfees',
        'idcard' => 'user/idcard',
        'profile' => 'user/user/profile',
        'reportcards' => 'user/cbse/exam/reportcards',
        'timetable' => 'user/timetable',
        'homework' => 'user/homework',
    );

    public function index()
    {
        $this->need_method('POST');
        $this->need_user(array('student', 'parent'));
        $to = (string) $this->input('to', '');
        $this->load->library('Api_web');
        $target = isset(self::PAGES[$to]) ? self::PAGES[$to] : Api_web::clean_target($to);
        if ($target === null) {
            $this->fail(400, 'page', 'That page can\'t be opened from the app.');
        }
        $student = $this->student();
        if (!$student) {
            $this->fail(404, 'no_student', 'No student is linked to this account for the current session.');
        }
        $code = $this->api_web->create($this->who, $student['id'], $target);
        $this->ok(array('url' => site_url('api/v1/web/open/' . $code), 'expires_in' => Api_web::SECONDS));
    }
}
