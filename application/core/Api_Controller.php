<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Base of the mobile app API (controllers/api/v1, MOBILE_APP_PLAN.md section 4).
 *
 * JSON in and out. A school's host (jena.edusys.ng) serves its own people: the token's row is this
 * school's (api_tokens is filtered by school like every school table), so a token can't be used at
 * another school. The platform host (edusys.ng) only answers the school lookup.
 *
 * Answers: {"ok": true, "data": ...} or {"ok": false, "error": "code", "message": "text"} with an HTTP
 * status (400 wrong input, 401 not signed in, 403 not allowed, 404 not found, 429 too many tries,
 * 503 school closed for maintenance).
 *
 * The website's session is not used: a session the framework starts for the request is thrown away.
 */
abstract class Api_Controller extends MY_Controller
{
    /** The signed-in person: ['token_id', 'type' => staff|student|parent, 'id'] (users.id, or staff.id). */
    protected $who = null;

    /** POST body: JSON or form fields. */
    private $body = null;

    public function __construct()
    {
        parent::__construct();
        $this->output->set_content_type('application/json');
        $this->output->set_header('Cache-Control: no-store');
        $this->load->library('Api_auth');
    }

    /** Throws away the session the framework started; the app signs in with its token. */
    public function _output($output)
    {
        if (isset($this->session) && session_status() === PHP_SESSION_ACTIVE) {
            $this->session->sess_destroy();
        }
        echo $output;
    }

    // ------------------------------------------------------------------ answers

    protected function ok($data = array(), $status = 200)
    {
        $this->output->set_status_header($status)->set_output(json_encode(array('ok' => true, 'data' => $data), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /** Answers with an error and stops. */
    protected function fail($status, $code, $message)
    {
        $this->output->set_status_header($status)->set_output(json_encode(array('ok' => false, 'error' => $code, 'message' => $message), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $this->output->_display();
        if (session_status() === PHP_SESSION_ACTIVE) {
            $this->session->sess_destroy();
        }
        exit;
    }

    // ------------------------------------------------------------------ input

    protected function input($key, $default = null)
    {
        if ($this->body === null) {
            $this->body = array();
            $type = (string) $this->input->server('CONTENT_TYPE');
            if (stripos($type, 'application/json') !== false) {
                $json = json_decode((string) $this->input->raw_input_stream, true);
                $this->body = is_array($json) ? $json : array();
            } else {
                $this->body = (array) $this->input->post(null, true);
            }
        }
        if (array_key_exists($key, $this->body)) {
            return $this->body[$key];
        }
        $get = $this->input->get($key, true);
        return $get !== null ? $get : $default;
    }

    protected function need_method($method)
    {
        if (strtoupper($this->input->method()) !== strtoupper($method)) {
            $this->fail(405, 'method', 'Use ' . strtoupper($method) . ' for this address.');
        }
    }

    // ------------------------------------------------------------------ the school and the person

    /** A school's host, open, its plan including the app; otherwise an error. */
    protected function need_school()
    {
        if (!class_exists('Tenant', false) || !Tenant::has() || Tenant::is_platform()) {
            $this->fail(404, 'no_school', 'Use the school\'s own address for this.');
        }
        $detail = $this->setting_model->getSchoolDetail();
        if ($detail && !empty($detail->maintenance_mode)) {
            $this->fail(503, 'maintenance', 'The school\'s site is closed for maintenance. Try again later.');
        }
        $this->load->library('Plan_limits');
        if (!$this->plan_limits->app_allowed(Tenant::id())) {
            $this->fail(403, 'app_off', 'The app is not part of this school\'s plan. Use the website.');
        }
    }

    /**
     * The signed-in person from the Authorization header, or 401.
     * @param array $types the kinds of people this answer is for
     */
    protected function need_user(array $types = array('staff', 'student', 'parent'))
    {
        $this->need_school();
        $row = $this->api_auth->find($this->input->get_request_header('Authorization', true));
        if (!$row) {
            $this->fail(401, 'signed_out', 'Sign in again.');
        }
        $this->who = array('token_id' => (int) $row['id'], 'type' => $row['user_type'], 'id' => (int) $row['user_id']);
        // still allowed in? (an account switched off, the portal closed since signing in)
        if ($row['user_type'] === 'staff') {
            $s = $this->db->select('is_active')->where('id', $this->who['id'])->get('staff')->row();
            if (!$s || !(int) $s->is_active) {
                $this->api_auth->revoke($this->who['token_id']);
                $this->fail(401, 'disabled', 'This account is switched off. Contact the school.');
            }
        } else {
            $u = $this->db->select('is_active')->where('id', $this->who['id'])->get('users')->row();
            if (!$u || $u->is_active !== 'yes') {
                $this->api_auth->revoke($this->who['token_id']);
                $this->fail(401, 'disabled', 'This account is switched off. Contact the school.');
            }
            $this->need_portal_open($row['user_type']);
        }
        if (!in_array($row['user_type'], $types, true)) {
            $this->fail(403, 'not_for_you', 'This is not available to you.');
        }
        return $this->who;
    }

    // ------------------------------------------------------------------ staff: role and permissions

    /** The staff member's role: ['id', 'name', 'is_superadmin'], or null (no role). */
    protected function staff_role()
    {
        static $role = false;
        if ($role === false) {
            $role = $this->db->select('roles.id, roles.name, roles.is_superadmin')->from('staff_roles')->join('roles', 'roles.id = staff_roles.role_id')
                ->where('staff_roles.staff_id', $this->who['id'])->get()->row_array() ?: null;
        }
        return $role;
    }

    /** What the website's Rbac::hasPrivilege answers for this staff member (a super admin may do everything). */
    protected function staff_can($category, $permission = 'can_view')
    {
        $role = $this->staff_role();
        if (!$role) {
            return false;
        }
        if (!empty($role['is_superadmin']) || $role['name'] === 'Super Admin') {
            return true;
        }
        $row = $this->db->select('roles_permissions.' . $permission . ' AS allowed')->from('roles_permissions')
            ->join('permission_category', 'permission_category.id = roles_permissions.perm_cat_id')
            ->where('roles_permissions.role_id', (int) $role['id'])->where('permission_category.short_code', $category)->get()->row();
        return $row && (int) $row->allowed === 1;
    }

    /** 403 unless the staff member has the permission. */
    protected function need_permission($category, $permission = 'can_view')
    {
        if (!$this->staff_can($category, $permission)) {
            $this->fail(403, 'no_permission', 'Your role does not allow this. Ask the school\'s admin.');
        }
    }

    /** Students and parents: the school lets them in (as the website: setup fee only, not paid, portal switched off). */
    protected function need_portal_open($type)
    {
        if ($this->plan_limits->onboarding(Tenant::id())) {
            $this->fail(403, 'portal_closed', 'The school is still being set up. Student and parent sign-in opens once it is ready.');
        }
        $school = $this->setting_model->get();
        if (empty($school[0]['student_panel_login']) || ($type === 'parent' && empty($school[0]['parent_panel_login']))) {
            $this->fail(403, 'portal_off', 'The school has not opened sign-in for ' . ($type === 'parent' ? 'parents' : 'students') . '.');
        }
    }

    /**
     * The school locks the portal until overdue fees are paid (General Setting: lock student panel, after
     * the grace days), as the website does (check_lock_enabled): only fees and paying stay open.
     * @return bool
     */
    protected function fees_locked(array $student)
    {
        $s = $this->db->select('is_student_feature_lock, lock_grace_period')->get('sch_settings')->row();
        if (!$s || empty($s->is_student_feature_lock)) {
            return false;
        }
        $limit = date('Y-m-d', time() - 86400 * (int) $s->lock_grace_period);
        $this->load->library('Portal_dues');
        foreach ($this->portal_dues->owing((int) $student['student_session_id']) as $f) {
            if ($f['due_date'] && $f['due_date'] < $limit && $f['amount_balance'] > 0.004) {
                return true;
            }
        }
        return false;
    }

    /** The student of the answer, with 403 fees_locked when the school locks the portal over unpaid fees. */
    protected function student_unlocked()
    {
        $student = $this->student();
        if (!$student) {
            $this->fail(404, 'no_student', 'No student is linked to this account for the current session.');
        }
        if ($this->fees_locked($student)) {
            $this->fail(403, 'fees_locked', 'The school has locked this until overdue fees are paid. Open Fees to pay.');
        }
        return $student;
    }

    /**
     * The student an answer is about: a student's own record, or for a parent the child asked for
     * (?student_id=, students.id) or else the first child. 404 when it is not theirs.
     * @return array|null as Api_people::children()
     */
    protected function student()
    {
        $this->load->library('Api_people');
        if ($this->who['type'] === 'student') {
            $sid = (int) $this->db->select('user_id')->where('id', $this->who['id'])->get('users')->row('user_id');
            $kids = $this->api_people->children(null, $sid);
        } elseif ($this->who['type'] === 'parent') {
            $kids = $this->api_people->children($this->who['id']);
            $want = (int) $this->input('student_id', 0);
            if ($want) {
                $kids = array_values(array_filter($kids, function ($k) use ($want) { return $k['id'] === $want; }));
                if (!$kids) {
                    $this->fail(404, 'no_child', 'That student is not linked to your account.');
                }
            }
        } else {
            return null;
        }
        return $kids ? $kids[0] : null;
    }
}
