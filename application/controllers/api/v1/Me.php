<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Api_Controller.php';

/**
 * The signed-in person.
 *
 *   GET api/v1/me                    who they are (Api_people::describe): role, name, photo, school, children
 *   GET api/v1/me/home[?student_id=] the home screen in one call (with unread_notifications):
 *        student or parent: the student, today's attendance, fees owed, latest notices
 *        staff: latest notices, the classes they are class teacher of; at a primary or secondary school also
 *        today's periods and their own classes with today's attendance progress (Api_teacher); at a higher
 *        institution semester, lectures_today and my_courses (Api_campus)
 *        a student at a higher institution also gets campus: semester, lectures_today, next_exam, registration,
 *        below_minimum (courses under the attendance minimum for the exam), min_percent
 */
class Me extends Api_Controller
{
    public function index()
    {
        $this->need_user();
        $this->load->library('Api_people');
        $this->ok($this->api_people->describe($this->who['type'], $this->who['id']));
    }

    public function home()
    {
        $this->need_user();
        $setting = $this->setting_model->getSetting();
        $today = date('Y-m-d');
        $out = array('date' => $today, 'currency_symbol' => (string) $setting->currency_symbol,
            'unread_notifications' => (int) $this->db->where('user_type', $this->who['type'])->where('user_id', $this->who['id'])
                ->where('read_at IS NULL', null, false)->count_all_results('api_notifications'));
        if ($this->who['type'] === 'staff') {
            $out['notices'] = $this->notices('staff', 3);
            $out['class_teacher_of'] = $this->db->select('classes.id AS class_id, classes.class, sections.id AS section_id, sections.section')
                ->from('class_teacher')->join('classes', 'classes.id = class_teacher.class_id')->join('sections', 'sections.id = class_teacher.section_id')
                ->where('class_teacher.staff_id', $this->who['id'])->where('class_teacher.session_id', (int) $setting->session_id)
                ->get()->result_array();
            $this->load->library('Api_people');
            if ($this->api_people->kind() === 'higher') {
                // a lecturer: today's lectures with venue, and their courses this semester
                $this->load->library('Api_campus');
                $sem = $this->api_campus->semester();
                $out['semester'] = Api_campus::semester_out($sem);
                $out['lectures_today'] = $sem ? $this->api_campus->lecturer_today($this->who['id'], $sem) : array();
                $out['my_courses'] = $sem && ($this->staff_can('tx_attendance') || $this->staff_can('tx_my_courses'))
                    ? $this->api_campus->lecturer_courses($this->who['id'], $sem) : array();
            } else {
                $this->load->library('Api_teacher');
                $out['periods'] = $this->api_teacher->periods($this->who['id']);
                $out['my_classes'] = $this->staff_can('student_attendance', 'can_view')
                    ? array_values(array_filter($this->api_teacher->classes($this->who['id'], $this->staff_role(), true), function ($c) { return $c['mine']; }))
                    : array();
            }
            $this->ok($out);
            return;
        }
        $student = $this->student();
        $out['student'] = $student;
        $out['notices'] = $this->notices($this->who['type'], 3);
        if (!$student) {
            $this->ok($out);
            return;
        }
        $this->load->library('Api_people');
        if ($this->api_people->kind() === 'higher' && !$this->fees_locked($student)) {
            // a student at a higher institution: today's lectures, the next exam, registration, courses below the minimum
            $this->load->library('Api_campus');
            $out['campus'] = $this->api_campus->student_today((int) $student['id']);
        }
        // today's attendance, by the school's own attendance types
        $att = $this->stuattendence_model->studentattendance($today, (int) $student['student_session_id']);
        $out['attendance_today'] = $att ? array('type' => (string) $att['att_type'], 'remark' => (string) $att['remark']) : null;
        // fees still owed (the "Pay all dues" sum of the portal)
        $this->load->library('Portal_dues');
        $route = $this->db->select('route_pickup_point_id')->where('id', (int) $student['student_session_id'])->get('student_session')->row('route_pickup_point_id');
        $owing = $this->portal_dues->owing((int) $student['student_session_id'], $route);
        list($amount, $fine) = Portal_dues::total($owing);
        $next = null;
        foreach ($owing as $f) {
            if (!empty($f['due_date'])) {
                $next = $f['due_date'];
                break;
            }
        }
        $out['fees'] = array('owing' => round($amount, 2), 'fine' => round($fine, 2), 'total' => round($amount + $fine, 2), 'items' => count($owing), 'next_due' => $next);
        // the school locks everything but fees until overdue fees are paid (the app shows only Fees then)
        $out['locked'] = $this->fees_locked($student);
        $this->ok($out);
    }

    /** The latest notices published for this kind of person (staff: their role's, or all for a super admin). */
    private function notices($type, $limit)
    {
        $today = date('Y-m-d');
        $role = null;
        if ($type === 'staff') { // looked up first: the notice query below is built in one go
            $role = $this->db->select('staff_roles.role_id, roles.is_superadmin')->from('staff_roles')->join('roles', 'roles.id = staff_roles.role_id')
                ->where('staff_roles.staff_id', $this->who['id'])->get()->row_array();
        }
        $this->db->select('send_notification.id, send_notification.title, send_notification.publish_date, send_notification.message')
            ->from('send_notification')->where('send_notification.publish_date <=', $today);
        if ($type === 'staff') {
            $this->db->where('send_notification.visible_staff', 'Yes');
            if (!$role || empty($role['is_superadmin'])) {
                $this->db->where('send_notification.id IN (SELECT send_notification_id FROM notification_roles WHERE ' . $this->db->school_filter('notification_roles') . ' AND role_id = ' . (int) ($role ? $role['role_id'] : 0) . ')', null, false);
            }
        } else {
            $this->db->where($type === 'parent' ? 'send_notification.visible_parent' : 'send_notification.visible_student', 'Yes');
        }
        $rows = $this->db->order_by('send_notification.publish_date', 'desc')->order_by('send_notification.id', 'desc')->limit($limit)->get()->result_array();
        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $text = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $r['message']), ENT_QUOTES, 'UTF-8')));
            $r['summary'] = mb_strlen($text) > 160 ? rtrim(mb_substr($text, 0, 157)) . '…' : $text;
            unset($r['message']);
        }
        return $rows;
    }
}
