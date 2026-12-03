<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * api/v1/web/open/<code>: opened in the app's in-app browser. Uses up the pass (libraries/Api_web.php),
 * starts the website session of the same person and goes to the page. A used or old pass goes to the
 * sign-in page. A website page (HTML), not JSON: so not an Api_Controller, and its session is kept.
 */
class Web extends MY_Controller
{
    public function open($code = '')
    {
        $this->load->library('Api_web');
        $pass = $this->api_web->take($code);
        if (!$pass || !$this->api_web->start_session($pass['user_type'], (int) $pass['user_id'], (int) $pass['student_id'])) {
            $this->session->set_flashdata('disable_message', 'That link from the app has expired. Go back to the app and try again.');
            redirect('site/login');
        }
        redirect($pass['target']);
    }
}
