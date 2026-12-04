<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Api_Controller.php';
require_once APPPATH . 'libraries/Institution.php';

/**
 * A student's semester at a higher institution (students and parents): what My Timetable and Course
 * Registration show in the portal.
 *
 *   GET api/v1/semester[?student_id=]
 *     -> semester {id, name, session, number, starts, ends, exams_start}, min_percent (attendance for the exam),
 *        registration {status (none|draft|submitted|adviser_approved|approved|returned), label, return_reason,
 *          total_units, courses [id, code, title, units, kind], window {state, words}, programme, page, form_page},
 *        week [day (1 Monday), start, end, course_id, code, title, kind, kind_label, venue, lecturer, note],
 *        exams [course_id, code, title, date, start, end, minutes, venue, seat, note],
 *        courses [id, code, title, units, attended, held, percent, barred, may_sit]
 *   Registering stays on the website (page: for api/v1/webpass).
 *
 * Primary and secondary schools: 404 not_here.
 */
class Semester extends Api_Controller
{
    public function index()
    {
        $this->need_user(array('student', 'parent'));
        if (!Institution::is_tertiary()) {
            $this->fail(404, 'not_here', 'Semesters are for universities, polytechnics and colleges.');
        }
        $student = $this->student_unlocked();
        $this->load->library('Api_campus');
        $this->ok(array('student' => $student) + $this->api_campus->student_semester((int) $student['id']));
    }
}
