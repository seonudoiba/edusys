<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Who someone is, for the mobile app API: the signed-in person and, for parents, their children.
 * Only this school's rows (the tenant filter applies to every query here).
 */
class Api_people
{
    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        require_once APPPATH . 'libraries/Institution.php';
    }

    /** The school's kind for the app: k12 (nursery, primary, secondary) or higher. */
    public function kind()
    {
        return Institution::is_tertiary() ? 'higher' : 'k12';
    }

    /**
     * The person, as api/v1/me answers:
     *   type (staff|student|parent), app_role (teacher|lecturer|admin|staff|student|parent), name, photo,
     *   must_change_password, school {name, kind}; staff: role, designation, employee_id;
     *   student: the student; parent: children.
     */
    public function describe($type, $id)
    {
        $CI = $this->CI;
        $setting = $CI->setting_model->getSetting();
        $out = array('type' => $type, 'id' => (int) $id, 'school' => array('name' => $setting->name, 'kind' => $this->kind(), 'session' => $setting->session));
        if ($type === 'staff') {
            $s = $CI->db->select('staff.id, staff.name, staff.surname, staff.employee_id, staff.image, staff.gender, staff.must_change_password, roles.name AS role, staff_designation.designation')
                ->from('staff')->join('staff_roles', 'staff_roles.staff_id = staff.id', 'left')->join('roles', 'roles.id = staff_roles.role_id', 'left')
                ->join('staff_designation', 'staff_designation.id = staff.designation', 'left')
                ->where('staff.id', (int) $id)->get()->row_array();
            $role = (string) $s['role'];
            $teaching = stripos($role, 'teacher') !== false || stripos($role, 'lecturer') !== false || stripos($role, 'instructor') !== false;
            if (!$teaching && $this->kind() === 'higher') {
                // an HOD or Dean who also teaches: courses allocated to them this semester
                $teaching = (bool) $CI->db->from('tx_course_allocations a')->join('tx_semesters sem', 'sem.id = a.semester_id')
                    ->where('sem.is_current', 1)->where('a.staff_id', (int) $id)->count_all_results();
            }
            $out += array(
                'app_role' => $teaching ? ($this->kind() === 'higher' ? 'lecturer' : 'teacher') : (in_array(strtolower($role), array('super admin', 'admin'), true) ? 'admin' : 'staff'),
                'name' => trim($s['name'] . ' ' . $s['surname']),
                'photo' => $this->picture($s['image'] ? 'uploads/staff_images/' . $s['image'] : '', 'uploads/staff_images/no_image.png'),
                'role' => $role, 'designation' => (string) $s['designation'], 'employee_id' => (string) $s['employee_id'],
                'must_change_password' => (int) $s['must_change_password'] === 1,
            );
            return $out;
        }
        $u = $CI->db->select('id, username, user_id, must_change_password')->where('id', (int) $id)->get('users')->row_array();
        $out['must_change_password'] = $u && (int) $u['must_change_password'] === 1;
        if ($type === 'student') {
            $kids = $this->children(null, (int) $u['user_id']);
            $me = $kids ? $kids[0] : null;
            $out += array('app_role' => 'student', 'name' => $me ? $me['name'] : (string) $u['username'], 'photo' => $me ? $me['photo'] : null, 'student' => $me);
            return $out;
        }
        $kids = $this->children((int) $id);
        $g = $CI->db->select('guardian_name, guardian_is, father_name, mother_name, father_pic, mother_pic, guardian_pic')->where('parent_id', (int) $id)->limit(1)->get('students')->row_array();
        $pic = '';
        if ($g) {
            $pic = $g['guardian_is'] === 'father' ? $g['father_pic'] : ($g['guardian_is'] === 'mother' ? $g['mother_pic'] : $g['guardian_pic']);
        }
        $out += array('app_role' => 'parent', 'name' => $g && trim((string) $g['guardian_name']) !== '' ? $g['guardian_name'] : (string) $u['username'],
            'photo' => $this->picture((string) $pic), 'children' => $kids);
        return $out;
    }

    /**
     * Children of a parent (users.id), or one student (students.id), in the current session:
     * id, name, admission_no (matric number in higher institutions), class, section, student_session_id, photo.
     */
    public function children($parent_user_id = null, $student_id = null)
    {
        $CI = $this->CI;
        $setting = $CI->setting_model->getSetting();
        $CI->db->select('students.id, students.firstname, students.middlename, students.lastname, students.admission_no, students.image, students.gender,
            student_session.id AS student_session_id, student_session.class_id, student_session.section_id, classes.class, sections.section')
            ->from('students')
            ->join('student_session', 'student_session.student_id = students.id')
            ->join('classes', 'classes.id = student_session.class_id')
            ->join('sections', 'sections.id = student_session.section_id')
            ->where('student_session.session_id', (int) $setting->session_id)
            ->where('students.is_active', 'yes');
        if ($parent_user_id !== null) {
            $CI->db->where('students.parent_id', (int) $parent_user_id);
        } else {
            $CI->db->where('students.id', (int) $student_id);
        }
        $rows = $CI->db->order_by('student_session.default_login', 'desc')->order_by('student_session.class_id')->get()->result_array();
        $out = array();
        foreach ($rows as $r) {
            $out[] = array(
                'id' => (int) $r['id'],
                'name' => $CI->customlib->getFullName($r['firstname'], $r['middlename'], $r['lastname'], $setting->middlename, $setting->lastname),
                'admission_no' => (string) $r['admission_no'],
                'class' => (string) $r['class'], 'section' => (string) $r['section'],
                'class_id' => (int) $r['class_id'], 'section_id' => (int) $r['section_id'],
                'student_session_id' => (int) $r['student_session_id'],
                'photo' => $this->picture((string) $r['image'], strtolower((string) $r['gender']) === 'female' ? 'uploads/student_images/default_female.jpg' : 'uploads/student_images/default_male.jpg'),
            );
        }
        return $out;
    }

    /** A picture's full address on this school's host, or null. */
    public function picture($path, $fallback = '')
    {
        $path = (string) $path !== '' ? (string) $path : (string) $fallback;
        if ($path === '') {
            return null;
        }
        return preg_match('~^https?://~i', $path) ? $path : base_url(ltrim($path, '/'));
    }
}
