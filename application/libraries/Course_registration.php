<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Course registration for a higher institution (TERTIARY_PLAN.md section 4).
 *
 * A student registers once per semester (tx_registrations): the courses of their programme's curriculum
 * (the version they entered under) for their level and the semester's number, core ones compulsory,
 * electives chosen; carry-overs added automatically (from results, phase 3); unit total within the
 * programme's limits; prerequisites and co-requisites checked. Draft → submitted → approved by the level
 * adviser → approved by the HOD (or straight to approved when the school has one step); either may return
 * it with a reason. During add/drop a student changes an approved registration, which goes back for
 * approval; a dropped course keeps its row (dropped_at).
 */
class Course_registration
{
    const STATUSES = array('draft' => 'Not submitted', 'submitted' => 'Waiting for the level adviser', 'adviser_approved' => 'Waiting for the HOD',
        'approved' => 'Approved', 'returned' => 'Returned for changes');
    const SETTINGS = array(
        'pay_before_registration' => '0',   // 1: no registration while fees that are due are owing
        'two_step_approval' => '1',         // 1: level adviser then HOD; 0: one approval
        'lecturer_max_units' => '0',        // workload warning above this many units a semester (0: none)
        'cgpa_mode' => 'all',               // all: every attempt counts in the CGPA; latest: a retaken course counts once
        'results_need_fees' => '0',         // 1: students see results only when the fees that are due are paid
        // admissions (Tx_admissions)
        'adm_utme_weight' => '0.125',       // aggregate = UTME x this + post-UTME x the next (UTME/8 + post-UTME/2)
        'adm_post_weight' => '0.5',
        'adm_min_credits' => '5',           // O'Level credits needed (C6 or better), at most two sittings
        'adm_required_subjects' => 'English Language|Mathematics',
        'adm_clearance_items' => "JAMB result slip|O'Level result(s)|Birth certificate or age declaration|Local government letter|Passport photograph",
        'adm_acceptance_fee' => '0',
        // lecture attendance (Tx_timetable)
        'att_min_percent' => '75',          // below this a student may not sit the course's exam (0 = no bar); HOD or exams office can allow
        // graduation (Tx_graduation) and the notification of result
        'grad_clearance_units' => 'Department|Library|Bursary|Hostel|Student Affairs',
        'nr_signatory_name' => '',
        'nr_signatory_title' => 'Deputy Registrar',
        'nr_signatory_unit' => 'Examinations and Records Unit',
        'nr_valid_years' => '2',
        // pre-degree (Tx_predegree)
        'pd_min_points' => '6',             // the board's best three subjects (A 5 … F 0) needed for the direct entry list
        // transcript requests (Tx_transcript_requests)
        'tr_fee' => '0',                    // per copy; 0 = free
        // course evaluation (Tx_evaluation) and result complaints (Tx_complaints)
        'eval_open' => '0',                 // 1: students can evaluate their courses this semester
        'eval_min_responses' => '3',        // fewer answers than this: averages and comments are not shown
        'complaint_days' => '14',           // days after a result is published to complain about it
        'complaint_fee' => '0',             // per course; 0 = free
    );
    /** The settings on the Course Registrations page (the others are on the Results page). */
    const REGISTRATION_SETTINGS = array('pay_before_registration', 'two_step_approval', 'lecturer_max_units');

    /** @var CI_Controller */
    private $CI;
    private $settings = null;

    public function __construct()
    {
        $this->CI = &get_instance();
    }

    // ------------------------------------------------------------------ settings

    public function settings()
    {
        if ($this->settings === null) {
            $this->settings = self::SETTINGS;
            foreach ($this->CI->db->get('tx_settings')->result_array() as $r) {
                if (isset(self::SETTINGS[$r['name']])) {
                    $this->settings[$r['name']] = (string) $r['value'];
                }
            }
        }
        return $this->settings;
    }

    public function setting($name)
    {
        $s = $this->settings();
        return isset($s[$name]) ? $s[$name] : null;
    }

    public function save_setting($name, $value)
    {
        if (!isset(self::SETTINGS[$name])) {
            return;
        }
        $db = $this->CI->db;
        if ($db->where('name', $name)->count_all_results('tx_settings')) {
            $db->where('name', $name)->update('tx_settings', array('value' => (string) $value));
        } else {
            $db->insert('tx_settings', array('name' => $name, 'value' => (string) $value, 'created_at' => date('Y-m-d H:i:s')));
        }
        $this->settings = null;
    }

    // ------------------------------------------------------------------ the semester and its window

    public function current_semester()
    {
        return $this->CI->db->select('s.*, ss.session')->from('tx_semesters s')->join('sessions ss', 'ss.id = s.session_id', 'left')
            ->where('s.is_current', 1)->get()->row_array() ?: null;
    }

    /**
     * Whether registration is open: [state, words]. open, late (after registration closes, until add/drop
     * closes), not_open (before it opens), closed. A semester without dates is open.
     */
    public function window(array $sem, $today = null)
    {
        $today = $today ?: date('Y-m-d');
        $fmt = function ($d) { return date('j M Y', strtotime($d)); };
        if ($sem['registration_opens'] && $today < $sem['registration_opens']) {
            return array('not_open', 'Registration opens on ' . $fmt($sem['registration_opens']) . '.');
        }
        $last = $sem['add_drop_closes'] ?: $sem['registration_closes'];
        if ($last && $today > $last) {
            return array('closed', 'Registration closed on ' . $fmt($last) . '.');
        }
        if ($sem['registration_closes'] && $today > $sem['registration_closes']) {
            return array('late', 'Normal registration closed on ' . $fmt($sem['registration_closes']) . '; late registration and add/drop are open until ' . $fmt($last) . '.');
        }
        return array('open', $sem['registration_closes'] ? 'Registration is open until ' . $fmt($sem['registration_closes']) . '.' : 'Registration is open.');
    }

    // ------------------------------------------------------------------ what a student may register

    /** The student's active programme record with the programme, department and level. */
    public function record($student_id)
    {
        return $this->CI->db->select('sp.*, p.name AS programme, p.code AS programme_code, p.department_id, d.name AS department, d.code AS dept_code, l.name AS level, l.rank AS level_rank')
            ->from('tx_student_programmes sp')->join('tx_programmes p', 'p.id = sp.programme_id')
            ->join('tx_departments d', 'd.id = p.department_id', 'left')->join('tx_levels l', 'l.id = sp.current_level_id', 'left')
            ->where('sp.student_id', (int) $student_id)->where('sp.status', 'active')->order_by('sp.id', 'desc')->get()->row_array() ?: null;
    }

    /**
     * The courses on offer to the student this semester: course id => row with kind (core, elective, required,
     * general, carry_over), compulsory (bool) and own_level (bool). Their own level's courses first, then the
     * programme's courses of other levels in the same semester (to retake or take early, as extra).
     */
    public function offer(array $rec, array $sem)
    {
        $rows = $this->CI->db->select('pc.course_id, pc.kind, pc.level_id, c.code, c.title, c.credit_units, l.name AS level_name, l.rank')
            ->from('tx_programme_courses pc')->join('tx_courses c', 'c.id = pc.course_id')->join('tx_levels l', 'l.id = pc.level_id', 'left')
            ->where(array('pc.programme_id' => (int) $rec['programme_id'], 'pc.curriculum_version' => (string) $rec['curriculum_version'], 'pc.semester_number' => (int) $sem['number']))
            ->where('c.active', 1)->order_by('l.rank')->order_by('c.code')->get()->result_array();
        $out = array();
        foreach ($rows as $r) {
            $own = (int) $r['level_id'] === (int) $rec['current_level_id'];
            $out[(int) $r['course_id']] = $r + array('own_level' => $own, 'compulsory' => $own && in_array($r['kind'], array('core', 'required', 'general'), true));
        }
        foreach ($this->carry_overs((int) $rec['student_id'], $sem) as $cid => $c) {
            $out[$cid] = $c + array('kind' => 'carry_over', 'own_level' => true, 'compulsory' => true);
        }
        uasort($out, function ($a, $b) { return array((int) !$a['own_level'], $a['code']) <=> array((int) !$b['own_level'], $b['code']); });
        return $out;
    }

    /**
     * Failed core courses from earlier semesters with the same semester number, to register again
     * (compulsory). Filled from published results once results exist (phase 3): until then none.
     * @return array course id => course row
     */
    public function carry_overs($student_id, array $sem)
    {
        if (!$this->CI->db->table_exists('tx_scores')) {
            return array();
        }
        $this->CI->load->library('Tertiary_results');
        return $this->CI->tertiary_results->carry_overs((int) $student_id, (int) $sem['number']);
    }

    public function limits(array $rec, array $sem)
    {
        $db = $this->CI->db;
        foreach (array(array((int) $rec['programme_id'], (int) $rec['current_level_id']), array(null, (int) $rec['current_level_id']), array(null, null)) as $w) {
            $db->where('semester_number', (int) $sem['number']);
            $w[0] === null ? $db->where('programme_id IS NULL', null, false) : $db->where('programme_id', $w[0]);
            $w[1] === null ? $db->where('level_id IS NULL', null, false) : $db->where('level_id', $w[1]);
            $row = $db->get('tx_credit_limits')->row_array();
            if ($row) {
                return array('min' => (int) $row['min_units'], 'max' => (int) $row['max_units']);
            }
        }
        return array('min' => 0, 'max' => 0);
    }

    /** The student's registration this semester with its courses (not dropped). */
    public function registration($student_id, $semester_id)
    {
        $reg = $this->CI->db->where(array('student_id' => (int) $student_id, 'semester_id' => (int) $semester_id))->get('tx_registrations')->row_array();
        if ($reg) {
            $reg['courses'] = $this->courses((int) $reg['id']);
        }
        return $reg ?: null;
    }

    /** A registration's courses (not dropped), with code, title and units. */
    public function courses($registration_id)
    {
        return $this->CI->db->select('rc.*, c.code, c.title, c.credit_units')->from('tx_registration_courses rc')->join('tx_courses c', 'c.id = rc.course_id')
            ->where('rc.registration_id', (int) $registration_id)->where('rc.dropped_at IS NULL', null, false)->order_by('c.code')->get()->result_array();
    }

    /**
     * Checks a choice of courses: [errors, warnings, total units]. Compulsory courses must be there, the units
     * within the limits, prerequisites registered in an earlier semester (passed, once results exist), and
     * co-requisites in the same registration.
     */
    public function check(array $rec, array $sem, array $course_ids)
    {
        $offer = $this->offer($rec, $sem);
        $errors = $warnings = array();
        $course_ids = array_values(array_unique(array_map('intval', $course_ids)));
        $total = 0;
        foreach ($course_ids as $cid) {
            if (!isset($offer[$cid])) {
                $errors[] = 'A course chosen is not on offer to you this semester.';
                continue;
            }
            $total += (int) $offer[$cid]['credit_units'];
        }
        foreach ($offer as $cid => $c) {
            if ($c['compulsory'] && !in_array($cid, $course_ids, true)) {
                $errors[] = $c['code'] . ' (' . $c['title'] . ') is compulsory for you this semester.';
            }
        }
        $lim = $this->limits($rec, $sem);
        if ($lim['min'] && $total < $lim['min']) {
            $errors[] = 'You have ' . $total . ' units; the minimum is ' . $lim['min'] . '.';
        }
        if ($lim['max'] && $total > $lim['max']) {
            $errors[] = 'You have ' . $total . ' units; the maximum is ' . $lim['max'] . '.';
        }
        if ($course_ids) {
            $db = $this->CI->db;
            // a prerequisite is passed (once the institution publishes results), or before that registered earlier
            $this->CI->load->library('Tertiary_results');
            $done = $db->table_exists('tx_course_results') && $this->CI->tertiary_results->any_published()
                ? $this->CI->tertiary_results->passed_courses((int) $rec['student_id'])
                : array_map('intval', array_column($db->select('rc.course_id')->from('tx_registration_courses rc')->join('tx_registrations r', 'r.id = rc.registration_id')
                    ->where('r.student_id', (int) $rec['student_id'])->where('r.semester_id <>', (int) $sem['id'])->where('r.status', 'approved')
                    ->where('rc.dropped_at IS NULL', null, false)->get()->result_array(), 'course_id'));
            $codes = array_column($db->select('id, code')->get('tx_courses')->result_array(), 'code', 'id');
            foreach ($db->where_in('course_id', $course_ids)->get('tx_course_prereqs')->result_array() as $p) {
                $need = (int) $p['requires_course_id'];
                $name = isset($codes[$need]) ? $codes[$need] : 'another course';
                $for = isset($codes[(int) $p['course_id']]) ? $codes[(int) $p['course_id']] : 'a course';
                if ($p['kind'] === 'corequisite' && !in_array($need, $course_ids, true)) {
                    $errors[] = $for . ' must be taken with ' . $name . ' in the same semester.';
                } elseif ($p['kind'] !== 'corequisite' && !in_array($need, $done, true)) {
                    $errors[] = $for . ' needs ' . $name . ' first.';
                }
            }
        }
        return array(array_values(array_unique($errors)), $warnings, $total);
    }

    /** Fees that stop registration when the school requires payment first: [owing amount, words] or null. */
    public function fees_block($student_id, array $sem)
    {
        if ($this->setting('pay_before_registration') !== '1') {
            return null;
        }
        $ss = $this->CI->db->select('id')->where(array('student_id' => (int) $student_id, 'session_id' => (int) $sem['session_id']))->get('student_session')->row_array();
        if (!$ss) {
            return null;
        }
        $this->CI->load->library('Portal_dues');
        $today = date('Y-m-d');
        $due = array_filter($this->CI->portal_dues->owing((int) $ss['id']), function ($r) use ($today) { return !$r['due_date'] || $r['due_date'] <= $today; });
        list($amount, $fine) = Portal_dues::total($due);
        return $amount + $fine > 0.004 ? array($amount + $fine, 'Pay the fees that are due before you register.') : null;
    }

    // ------------------------------------------------------------------ saving and approving

    /**
     * Saves the student's choice (submit: send it for approval). Approved registrations changed during
     * add/drop go back for approval. @return array [ok, message, registration id]
     */
    public function save(array $rec, array $sem, array $course_ids, $submit)
    {
        $db = $this->CI->db;
        list($state, $words) = $this->window($sem);
        if ($state === 'not_open' || $state === 'closed') {
            return array(false, $words, null);
        }
        if ($block = $this->fees_block((int) $rec['student_id'], $sem)) {
            return array(false, $block[1], null);
        }
        $offer = $this->offer($rec, $sem);
        $course_ids = array_values(array_filter(array_unique(array_map('intval', $course_ids)), function ($c) use ($offer) { return isset($offer[$c]); }));
        $now = date('Y-m-d H:i:s');
        $reg = $this->registration((int) $rec['student_id'], (int) $sem['id']);
        $before = $reg ? array_map('intval', array_column($reg['courses'], 'course_id')) : array();
        $changed = (bool) (array_diff($before, $course_ids) || array_diff($course_ids, $before));
        // a change to a registration already sent goes back for approval (and must pass the checks)
        if ($reg && $changed && !in_array($reg['status'], array('draft', 'returned'), true)) {
            $submit = true;
        }
        list($errors, , $total) = $this->check($rec, $sem, $course_ids);
        if ($submit && $errors) {
            return array(false, implode(' ', $errors), $reg ? (int) $reg['id'] : null);
        }
        $row = array('programme_id' => (int) $rec['programme_id'], 'level_id' => (int) $rec['current_level_id'], 'total_units' => $total,
            'is_late' => $state === 'late' ? 1 : ($reg ? (int) $reg['is_late'] : 0), 'updated_at' => $now);
        if ($submit && (!$reg || in_array($reg['status'], array('draft', 'returned'), true) || $changed)) {
            $row += array('status' => 'submitted', 'submitted_at' => $now, 'return_reason' => null, 'adviser_by' => null, 'adviser_at' => null, 'approved_by' => null, 'approved_at' => null);
        } elseif (!$reg) {
            $row['status'] = 'draft';
        }
        if ($reg) {
            $db->where('id', (int) $reg['id'])->update('tx_registrations', $row);
            $id = (int) $reg['id'];
        } else {
            $db->insert('tx_registrations', $row + array('student_id' => (int) $rec['student_id'], 'semester_id' => (int) $sem['id'], 'created_at' => $now));
            $id = (int) $db->insert_id();
        }
        // dropped: marked, not deleted; added: a new row (or the dropped one back)
        foreach (array_diff($before, $course_ids) as $cid) {
            $db->where(array('registration_id' => $id, 'course_id' => $cid))->where('dropped_at IS NULL', null, false)->update('tx_registration_courses', array('dropped_at' => $now));
        }
        foreach (array_diff($course_ids, $before) as $cid) {
            $kind = $offer[$cid]['kind'] === 'carry_over' ? 'carry_over' : ($offer[$cid]['own_level'] ? ($offer[$cid]['kind'] === 'elective' ? 'elective' : 'normal') : 'extra');
            $db->insert('tx_registration_courses', array('registration_id' => $id, 'course_id' => $cid, 'kind' => $kind, 'units' => (int) $offer[$cid]['credit_units'], 'added_at' => $now, 'created_at' => $now));
        }
        $status = $db->select('status')->where('id', $id)->get('tx_registrations')->row()->status;
        return array(true, $status === 'draft' ? 'Saved. Submit it when you are ready.' : 'Submitted: your level adviser will check it.', $id);
    }

    /** The next approval step. @return string the new status */
    public function approve(array $reg, $staff_id)
    {
        $now = date('Y-m-d H:i:s');
        if ($reg['status'] === 'submitted' && $this->setting('two_step_approval') === '1') {
            $set = array('status' => 'adviser_approved', 'adviser_by' => (int) $staff_id, 'adviser_at' => $now);
        } else {
            $set = array('status' => 'approved', 'approved_by' => (int) $staff_id, 'approved_at' => $now);
            if ($reg['status'] === 'submitted') {
                $set += array('adviser_by' => (int) $staff_id, 'adviser_at' => $now);
            }
        }
        $this->CI->db->where('id', (int) $reg['id'])->update('tx_registrations', $set + array('updated_at' => $now, 'return_reason' => null));
        return $set['status'];
    }

    public function return_it(array $reg, $staff_id, $reason)
    {
        $now = date('Y-m-d H:i:s');
        $this->CI->db->where('id', (int) $reg['id'])->update('tx_registrations', array('status' => 'returned', 'return_reason' => mb_substr($reason, 0, 255),
            'returned_by' => (int) $staff_id, 'returned_at' => $now, 'updated_at' => $now, 'adviser_by' => null, 'adviser_at' => null, 'approved_by' => null, 'approved_at' => null));
    }

    /** Everything the course form prints for a registration. */
    public function form_data(array $reg)
    {
        $db = $this->CI->db;
        if (!isset($reg['courses'])) {
            $reg['courses'] = $this->courses((int) $reg['id']);
        }
        $student = $db->select('id, firstname, middlename, lastname, admission_no, image, gender')->where('id', (int) $reg['student_id'])->get('students')->row_array();
        $prog = $db->select('p.name, p.award_title, d.name AS department, f.name AS faculty')->from('tx_programmes p')
            ->join('tx_departments d', 'd.id = p.department_id', 'left')->join('tx_faculties f', 'f.id = d.faculty_id', 'left')
            ->where('p.id', (int) $reg['programme_id'])->get()->row_array();
        $sem = $db->select('s.name, s.number, ss.session')->from('tx_semesters s')->join('sessions ss', 'ss.id = s.session_id', 'left')->where('s.id', (int) $reg['semester_id'])->get()->row_array();
        $staff = function ($id) use ($db) {
            if (!$id) {
                return '';
            }
            $s = $db->select('name, surname')->where('id', (int) $id)->get('staff')->row_array();
            return $s ? trim($s['name'] . ' ' . $s['surname']) : '';
        };
        $school = $db->select('name, address, image')->get('sch_settings')->row_array();
        return array('reg' => $reg, 'student' => $student, 'programme' => $prog, 'semester' => $sem,
            'level' => (string) $db->select('name')->where('id', (int) $reg['level_id'])->get('tx_levels')->row('name'),
            'adviser' => $staff($reg['adviser_by']), 'approver' => $staff($reg['approved_by']), 'school' => $school);
    }

    // ------------------------------------------------------------------ who sees what

    /**
     * A member of staff's reach: 'all' (may see every registration), or the level/programme pairs they advise
     * and the departments they head. @return array [all => bool, advise => [[programme_id|null, level_id]], heads => [dept ids]]
     */
    public function staff_reach($staff_id, $all)
    {
        $db = $this->CI->db;
        $advise = array();
        foreach ($db->where('staff_id', (int) $staff_id)->get('tx_advisers')->result_array() as $a) {
            $advise[] = array($a['programme_id'] ? (int) $a['programme_id'] : null, (int) $a['level_id']);
        }
        $heads = array_map('intval', array_column($db->select('id')->where('hod_staff_id', (int) $staff_id)->get('tx_departments')->result_array(), 'id'));
        return array('all' => (bool) $all, 'advise' => $advise, 'heads' => $heads);
    }

    /** May this member of staff act on this registration now (adviser step or HOD step)? */
    public function may_act(array $reach, array $reg, $department_id)
    {
        if ($reach['all']) {
            return in_array($reg['status'], array('submitted', 'adviser_approved'), true);
        }
        $adviser = false;
        foreach ($reach['advise'] as $a) {
            if ($a[1] === (int) $reg['level_id'] && ($a[0] === null || $a[0] === (int) $reg['programme_id'])) {
                $adviser = true;
            }
        }
        $hod = in_array((int) $department_id, $reach['heads'], true);
        if ($reg['status'] === 'submitted') {
            return $adviser || $hod;
        }
        return $reg['status'] === 'adviser_approved' && $hod;
    }
}
