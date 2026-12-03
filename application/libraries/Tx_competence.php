<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Vocational track (TERTIARY_PLAN.md section 7): cohorts of a trade and competency assessment. A trade is a
 * programme; its units are the courses of its curriculum (with the hours they need, tx_courses.hours) and each
 * unit's practical tasks. Each student in a cohort is assessed per unit (not assessed, not yet competent,
 * competent) with hours logged, tasks done and portfolio evidence; no GPA. The certificate is issued only when every
 * unit is competent, with a code for the public check (verify/competence/<code>).
 */
class Tx_competence
{
    const STATUSES = array('not_assessed' => 'Not assessed', 'not_yet' => 'Not yet competent', 'competent' => 'Competent');
    const COHORT_STATUSES = array('planned' => 'Planned', 'running' => 'Running', 'completed' => 'Completed');

    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
    }

    public function cohort($id)
    {
        return $this->CI->db->select('co.*, p.name AS programme, p.code AS programme_code, p.award, p.award_title, p.curriculum_version, s.name AS staff_name, s.surname AS staff_surname')
            ->from('tx_cohorts co')->join('tx_programmes p', 'p.id = co.programme_id')->join('staff s', 's.id = co.staff_id', 'left')
            ->where('co.id', (int) $id)->get()->row_array();
    }

    /** The units of a programme (its curriculum's courses, the programme's version), with hours and tasks. */
    public function units($programme_id)
    {
        $db = $this->CI->db;
        $version = (string) $db->select('curriculum_version')->where('id', (int) $programme_id)->get('tx_programmes')->row('curriculum_version');
        $units = $db->select('c.id, c.code, c.title, c.hours, c.credit_units')->from('tx_programme_courses pc')->join('tx_courses c', 'c.id = pc.course_id')
            ->where(array('pc.programme_id' => (int) $programme_id, 'pc.curriculum_version' => $version))->group_by(array('c.id', 'c.code', 'c.title', 'c.hours', 'c.credit_units'))
            ->order_by('c.code')->get()->result_array();
        $ids = array_map('intval', array_column($units, 'id'));
        $tasks = array();
        if ($ids) {
            foreach ($db->where_in('course_id', $ids)->order_by('sort')->order_by('id')->get('tx_unit_tasks')->result_array() as $t) {
                $tasks[(int) $t['course_id']][] = $t;
            }
        }
        foreach ($units as &$u) {
            $u['tasks'] = $tasks[(int) $u['id']] ?? array();
        }
        unset($u);
        return $units;
    }

    /** Replaces a unit's tasks from lines (one task per line), keeping the ids of the tasks whose title stays. */
    public function save_tasks($course_id, $text)
    {
        $db = $this->CI->db;
        $want = array_values(array_unique(array_filter(array_map(function ($l) { return mb_substr(trim(strip_tags($l)), 0, 200); }, preg_split('/\r\n|\r|\n/', (string) $text)), 'strlen')));
        $have = array();
        foreach ($db->where('course_id', (int) $course_id)->get('tx_unit_tasks')->result_array() as $t) {
            $have[$t['title']] = (int) $t['id'];
        }
        foreach ($have as $title => $id) {
            if (!in_array($title, $want, true)) {
                $db->where('id', $id)->delete('tx_unit_tasks');
            }
        }
        foreach ($want as $i => $title) {
            if (isset($have[$title])) {
                $db->where('id', $have[$title])->update('tx_unit_tasks', array('sort' => $i));
            } else {
                $db->insert('tx_unit_tasks', array('course_id' => (int) $course_id, 'title' => $title, 'sort' => $i));
            }
        }
    }

    public function members($cohort_id)
    {
        return $this->CI->db->select('m.*, st.admission_no, st.firstname, st.middlename, st.lastname, st.gender, st.image')
            ->from('tx_cohort_members m')->join('students st', 'st.id = m.student_id')->where('m.cohort_id', (int) $cohort_id)
            ->order_by('st.lastname')->order_by('st.firstname')->get()->result_array();
    }

    /** Assessments of a cohort: student id => course id => row. */
    public function grid($cohort_id)
    {
        $out = array();
        foreach ($this->CI->db->where('cohort_id', (int) $cohort_id)->get('tx_competence')->result_array() as $r) {
            $out[(int) $r['student_id']][(int) $r['course_id']] = $r;
        }
        return $out;
    }

    /** How a student stands: [competent units, all units, every unit competent]. */
    public static function progress(array $units, array $rows)
    {
        $done = 0;
        foreach ($units as $u) {
            if (($rows[(int) $u['id']]['status'] ?? '') === 'competent') {
                $done++;
            }
        }
        return array($done, count($units), $units && $done === count($units));
    }

    /** Adds students to a cohort (by id). @return array [added, refused words] */
    public function add_members(array $cohort, array $student_ids)
    {
        $db = $this->CI->db;
        $added = 0;
        $refused = array();
        $count = $db->where(array('cohort_id' => (int) $cohort['id']))->where('status <>', 'withdrawn')->count_all_results('tx_cohort_members');
        foreach (array_unique(array_map('intval', $student_ids)) as $sid) {
            if ($db->where(array('cohort_id' => (int) $cohort['id'], 'student_id' => $sid))->count_all_results('tx_cohort_members')) {
                continue;
            }
            if ((int) $cohort['capacity'] && $count >= (int) $cohort['capacity']) {
                $refused[] = 'the cohort is full (' . (int) $cohort['capacity'] . ')';
                break;
            }
            $db->insert('tx_cohort_members', array('cohort_id' => (int) $cohort['id'], 'student_id' => $sid, 'status' => 'active', 'joined_at' => date('Y-m-d H:i:s')));
            $added++;
            $count++;
        }
        return array($added, $refused);
    }

    /**
     * Saves a student's assessment in units: input[course id] = [status, hours, tasks[], comment]. A unit becomes
     * competent only when all its tasks are done and the hours it needs are logged. @return string[] problems
     */
    public function assess(array $cohort, $student_id, array $input, $staff_id)
    {
        $db = $this->CI->db;
        $problems = array();
        $now = date('Y-m-d H:i:s');
        foreach ($this->units((int) $cohort['programme_id']) as $u) {
            $v = $input[(int) $u['id']] ?? null;
            if (!is_array($v)) {
                continue;
            }
            $status = isset(self::STATUSES[$v['status'] ?? '']) ? $v['status'] : 'not_assessed';
            $hours = max(0, min(9999, round((float) ($v['hours'] ?? 0), 1)));
            $task_ids = array_map('intval', array_column($u['tasks'], 'id'));
            $done = array_values(array_intersect($task_ids, array_map('intval', (array) ($v['tasks'] ?? array()))));
            if ($status === 'competent') {
                if (count($done) < count($task_ids)) {
                    $problems[] = $u['code'] . ': every practical task must be done before it is competent.';
                    $status = 'not_yet';
                } elseif ((int) $u['hours'] > 0 && $hours < (int) $u['hours']) {
                    $problems[] = $u['code'] . ': ' . (int) $u['hours'] . ' hours are needed (' . $hours . ' logged).';
                    $status = 'not_yet';
                }
            }
            $key = array('cohort_id' => (int) $cohort['id'], 'student_id' => (int) $student_id, 'course_id' => (int) $u['id']);
            $have = $db->where($key)->get('tx_competence')->row_array();
            $row = array('status' => $status, 'hours' => $hours, 'tasks_done' => json_encode($done), 'comment' => mb_substr(trim(strip_tags((string) ($v['comment'] ?? ''))), 0, 255) ?: null,
                'updated_at' => $now);
            if (!$have || $have['status'] !== $status) {
                $row += array('assessor_id' => (int) $staff_id ?: null, 'assessed_at' => $status === 'not_assessed' ? null : $now);
            }
            if ($have) {
                $db->where('id', (int) $have['id'])->update('tx_competence', $row);
            } else {
                $db->insert('tx_competence', $key + $row);
            }
        }
        return $problems;
    }

    /** The certificate: issued once every unit is competent. @return string|null an error */
    public function certify(array $cohort, $student_id)
    {
        $db = $this->CI->db;
        $m = $db->where(array('cohort_id' => (int) $cohort['id'], 'student_id' => (int) $student_id))->get('tx_cohort_members')->row_array();
        if (!$m) {
            return 'Not a member of this cohort.';
        }
        $units = $this->units((int) $cohort['programme_id']);
        list($done, $all, $complete) = self::progress($units, $this->grid((int) $cohort['id'])[(int) $student_id] ?? array());
        if (!$complete) {
            return 'Not every unit is competent yet (' . $done . ' of ' . $all . ').';
        }
        if ($m['code'] && !$m['revoked_at']) {
            return null;
        }
        do {
            $code = 'VC' . strtoupper(substr(bin2hex(random_bytes(6)), 0, 10));
        } while ($db->where('code', $code)->count_all_results('tx_cohort_members'));
        $db->where('id', (int) $m['id'])->update('tx_cohort_members', array('code' => $code, 'certified_at' => date('Y-m-d H:i:s'), 'revoked_at' => null, 'status' => 'completed'));
        return null;
    }

    /** What the statement of competence or the certificate prints, or null (not a member; certificate not issued). */
    public function document_data(array $c, $student_id, $doc)
    {
        $db = $this->CI->db;
        $m = $db->select('m.*, st.admission_no, st.firstname, st.middlename, st.lastname, st.image, st.gender')->from('tx_cohort_members m')->join('students st', 'st.id = m.student_id')
            ->where(array('m.cohort_id' => (int) $c['id'], 'm.student_id' => (int) $student_id))->get()->row_array();
        if (!$m || ($doc === 'certificate' && (!$m['code'] || $m['revoked_at']))) {
            return null;
        }
        return array('doc' => $doc === 'certificate' ? 'certificate' : 'statement', 'c' => $c, 'm' => $m, 'units' => $this->units((int) $c['programme_id']),
            'rows' => $this->grid((int) $c['id'])[(int) $student_id] ?? array(), 'school' => $db->select('name, address, image, phone, email')->get('sch_settings')->row_array());
    }

    public static function upload_dir()
    {
        $dir = upload_root() . 'tertiary/evidence/';
        $fs = upload_fs_path($dir);
        if (!is_dir($fs)) {
            @mkdir($fs, 0755, true);
        }
        return $dir;
    }

    /** The student uploads portfolio evidence for a unit (input "file") while it isn't competent. */
    public function upload_evidence(array $cohort, $student_id, $course_id, $note)
    {
        $db = $this->CI->db;
        $unit = null;
        foreach ($this->units((int) $cohort['programme_id']) as $u) {
            if ((int) $u['id'] === (int) $course_id) {
                $unit = $u;
            }
        }
        if (!$unit) {
            return 'Unknown unit.';
        }
        $key = array('cohort_id' => (int) $cohort['id'], 'student_id' => (int) $student_id, 'course_id' => (int) $course_id);
        $have = $db->where($key)->get('tx_competence')->row_array();
        if ($have && $have['status'] === 'competent') {
            return $unit['code'] . ' is competent already.';
        }
        if (empty($_FILES['file']['name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
            return 'Choose the file to upload.';
        }
        $this->CI->load->library('Tx_training');
        $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, array_merge(Tx_training::FILE_TYPES, array('mp4', 'mov')), true)) {
            return 'Upload a PDF, Word, picture, video or ZIP file.';
        }
        if ($_FILES['file']['size'] > Tx_training::MAX_MB * 1048576) {
            return 'The file is larger than ' . Tx_training::MAX_MB . ' MB.';
        }
        $this->CI->load->library('media_storage');
        $name = $this->CI->media_storage->fileupload('file', self::upload_dir());
        if (!$name) {
            return 'The file could not be saved: try again.';
        }
        $row = array('evidence' => $name, 'evidence_note' => mb_substr(trim(strip_tags((string) $note)), 0, 255) ?: null, 'updated_at' => date('Y-m-d H:i:s'));
        if ($have) {
            $db->where('id', (int) $have['id'])->update('tx_competence', $row);
        } else {
            $db->insert('tx_competence', $key + $row + array('status' => 'not_assessed', 'tasks_done' => '[]'));
        }
        return null;
    }

    /** The student's cohort (the latest active or completed). */
    public function student_cohort($student_id)
    {
        $id = (int) $this->CI->db->select('cohort_id')->where('student_id', (int) $student_id)->where('status <>', 'withdrawn')->order_by('id', 'desc')->get('tx_cohort_members')->row('cohort_id');
        return $id ? $this->cohort($id) : null;
    }
}
