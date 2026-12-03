<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Cohorts & Competence (vocational and technical schools): cohorts of a trade starting any month, their members,
 * each trade's units with the hours they need and their practical tasks, the competency assessment per student and
 * unit, the statement of competence and the certificate (once every unit is competent, with a public check).
 * Add = every cohort; otherwise an instructor sees and assesses the cohorts they teach.
 */
class Cohorts extends Tx_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (Institution::type() !== 'vocational') { // vocational and technical schools only
            show_404();
        }
        $this->load->library('Tx_competence');
    }

    private function all()
    {
        return $this->can('tx_cohorts', 'can_add');
    }

    private function load_cohort($id)
    {
        $all = $this->all();
        $c = $this->tx_competence->cohort($id) ?: show_404();
        if (!$all && (int) $c['staff_id'] !== (int) $this->customlib->getStaffID()) {
            access_denied();
        }
        return $c;
    }

    public function index()
    {
        $this->need('tx_cohorts');
        $all = $this->all();
        $this->db->select('co.*, p.name AS programme, s.name AS staff_name, s.surname AS staff_surname')->from('tx_cohorts co')
            ->join('tx_programmes p', 'p.id = co.programme_id')->join('staff s', 's.id = co.staff_id', 'left');
        if (!$all) {
            $this->db->where('co.staff_id', (int) $this->customlib->getStaffID());
        }
        $rows = $this->db->order_by("FIELD(co.status, 'running', 'planned', 'completed')", '', false)->order_by('co.starts', 'desc')->get()->result_array();
        $counts = array();
        if ($rows) {
            foreach ($this->db->select('cohort_id, COUNT(*) AS n, SUM(code IS NOT NULL AND revoked_at IS NULL) AS certified', false)
                ->where_in('cohort_id', array_map('intval', array_column($rows, 'id')))->where('status <>', 'withdrawn')->group_by('cohort_id')->get('tx_cohort_members')->result_array() as $c) {
                $counts[(int) $c['cohort_id']] = $c;
            }
        }
        $edit = (int) $this->input->get('edit');
        $this->page('tertiary/cohorts/index', array('title' => 'Cohorts', 'rows' => $rows, 'counts' => $counts, 'all' => $all,
            'edit' => $edit && $all ? $this->db->where('id', $edit)->get('tx_cohorts')->row_array() : null,
            'programmes' => $this->db->select('id, name')->where('active', 1)->order_by('name')->get('tx_programmes')->result_array(),
            'staff' => $this->staff_options()), 'tertiary/cohorts');
    }

    public function save()
    {
        $this->need('tx_cohorts', 'can_add');
        $id = (int) $this->input->post('id');
        $name = $this->text('name', 120);
        $prog = (int) $this->input->post('programme_id');
        if ($name === '' || !$prog) {
            $this->done('tertiary/cohorts', 'Give the cohort a name and its trade (programme).', 'danger');
        }
        $status = (string) $this->input->post('status');
        $row = array('name' => $name, 'programme_id' => $prog, 'staff_id' => (int) $this->input->post('staff_id') ?: null, 'capacity' => max(0, (int) $this->input->post('capacity')),
            'status' => isset(Tx_competence::COHORT_STATUSES[$status]) ? $status : 'planned');
        foreach (array('starts', 'ends') as $d) {
            $v = (string) $this->input->post($d);
            $row[$d] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
        }
        if ($id) {
            $this->db->where('id', $id)->update('tx_cohorts', $row);
        } else {
            $this->db->insert('tx_cohorts', $row + array('created_at' => date('Y-m-d H:i:s')));
            $id = (int) $this->db->insert_id();
        }
        $this->done('tertiary/cohorts/view/' . $id, 'Cohort saved.');
    }

    public function view($id = 0)
    {
        $this->need('tx_cohorts');
        $c = $this->load_cohort($id);
        $members = $this->tx_competence->members((int) $c['id']);
        $listed = array_flip(array_map('intval', array_column($members, 'student_id')));
        $candidates = array();
        if ($this->all()) {
            foreach ($this->db->select('st.id, st.admission_no, st.firstname, st.lastname')->from('tx_student_programmes sp')->join('students st', 'st.id = sp.student_id')
                ->where(array('sp.programme_id' => (int) $c['programme_id'], 'sp.status' => 'active'))->order_by('st.admission_no')->get()->result_array() as $s) {
                if (!isset($listed[(int) $s['id']])) {
                    $candidates[] = $s;
                }
            }
        }
        $this->page('tertiary/cohorts/view', array('title' => $c['name'], 'c' => $c, 'members' => $members, 'units' => $this->tx_competence->units((int) $c['programme_id']),
            'grid' => $this->tx_competence->grid((int) $c['id']), 'candidates' => $candidates, 'all' => $this->all(), 'can_edit' => $this->can('tx_cohorts', 'can_edit')), 'tertiary/cohorts');
    }

    /** Adds students: the ticked of the trade's students, or matric numbers typed in. */
    public function members($id = 0)
    {
        $this->need('tx_cohorts', 'can_add');
        $c = $this->load_cohort($id);
        $ids = array_map('intval', (array) $this->input->post('student_ids'));
        $unknown = array();
        foreach (preg_split('/[\s,;]+/', (string) $this->input->post('matric'), -1, PREG_SPLIT_NO_EMPTY) as $no) {
            $sid = (int) $this->db->select('id')->where('admission_no', $no)->get('students')->row('id');
            if ($sid) {
                $ids[] = $sid;
            } else {
                $unknown[] = $no;
            }
        }
        list($n, $refused) = $this->tx_competence->add_members($c, $ids);
        $this->done('tertiary/cohorts/view/' . (int) $c['id'], $n . ' added.' . ($unknown ? ' Unknown: ' . implode(', ', array_slice($unknown, 0, 10)) . '.' : '') . ($refused ? ' Not added: ' . $refused[0] . '.' : ''),
            $unknown || $refused ? 'warning' : 'success');
    }

    public function withdraw($id = 0)
    {
        $this->need('tx_cohorts', 'can_add');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $c = $this->load_cohort($id);
        $this->db->where(array('cohort_id' => (int) $c['id'], 'student_id' => (int) $this->input->post('student_id')))->update('tx_cohort_members', array('status' => 'withdrawn'));
        $this->done('tertiary/cohorts/view/' . (int) $c['id'], 'Withdrawn from the cohort (the record is kept).');
    }

    /** The trade's units: hours needed and practical tasks (one per line). */
    public function units($id = 0)
    {
        $this->need('tx_cohorts', 'can_edit');
        $c = $this->load_cohort($id);
        if ($this->input->method() === 'post') {
            foreach ($this->tx_competence->units((int) $c['programme_id']) as $u) {
                $hours = $this->input->post('hours')[$u['id']] ?? null;
                if ($hours !== null) {
                    $this->db->where('id', (int) $u['id'])->update('tx_courses', array('hours' => max(0, (int) $hours)));
                }
                $tasks = $this->input->post('tasks')[$u['id']] ?? null;
                if ($tasks !== null) {
                    $this->tx_competence->save_tasks((int) $u['id'], $tasks);
                }
            }
            $this->done('tertiary/cohorts/units/' . (int) $c['id'], 'Units saved.');
        }
        $this->page('tertiary/cohorts/units', array('title' => 'Units', 'c' => $c, 'units' => $this->tx_competence->units((int) $c['programme_id'])), 'tertiary/cohorts');
    }

    /** A student's assessment in every unit. */
    public function assess($id = 0, $student_id = 0)
    {
        $this->need('tx_cohorts', $this->input->method() === 'post' ? 'can_edit' : 'can_view');
        $c = $this->load_cohort($id);
        $m = $this->db->select('m.*, st.admission_no, st.firstname, st.middlename, st.lastname')->from('tx_cohort_members m')->join('students st', 'st.id = m.student_id')
            ->where(array('m.cohort_id' => (int) $c['id'], 'm.student_id' => (int) $student_id))->get()->row_array() ?: show_404();
        if ($this->input->method() === 'post') {
            if ($m['code'] && !$m['revoked_at']) {
                $this->done('tertiary/cohorts/assess/' . (int) $c['id'] . '/' . (int) $student_id, 'The certificate is issued: the assessment can\'t change now.', 'warning');
            }
            $problems = $this->tx_competence->assess($c, (int) $student_id, (array) $this->input->post('unit'), (int) $this->customlib->getStaffID());
            $this->done('tertiary/cohorts/assess/' . (int) $c['id'] . '/' . (int) $student_id, $problems ? 'Saved, but not competent yet: ' . implode(' ', $problems) : 'Assessment saved.', $problems ? 'warning' : 'success');
        }
        $this->page('tertiary/cohorts/assess', array('title' => 'Assessment', 'c' => $c, 'm' => $m, 'units' => $this->tx_competence->units((int) $c['programme_id']),
            'rows' => $this->tx_competence->grid((int) $c['id'])[(int) $student_id] ?? array(), 'can_edit' => $this->can('tx_cohorts', 'can_edit')), 'tertiary/cohorts');
    }

    public function certify($id = 0, $student_id = 0)
    {
        $this->need('tx_cohorts', 'can_add');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $c = $this->load_cohort($id);
        $error = $this->tx_competence->certify($c, (int) $student_id);
        $this->done('tertiary/cohorts/assess/' . (int) $c['id'] . '/' . (int) $student_id, $error ?: 'Certificate issued.', $error ? 'danger' : 'success');
    }

    public function revoke($id = 0, $student_id = 0)
    {
        $this->need('tx_cohorts', 'can_add');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $c = $this->load_cohort($id);
        $this->db->where(array('cohort_id' => (int) $c['id'], 'student_id' => (int) $student_id))->update('tx_cohort_members', array('revoked_at' => date('Y-m-d H:i:s'), 'status' => 'active'));
        $this->done('tertiary/cohorts/assess/' . (int) $c['id'] . '/' . (int) $student_id, 'Certificate withdrawn: its check now says so, and the assessment can change again.');
    }

    /** Statement of competence (any time) or certificate (issued only): $doc statement|certificate. */
    public function document($id = 0, $student_id = 0, $doc = 'statement')
    {
        $this->need('tx_cohorts');
        $c = $this->load_cohort($id);
        $this->render_document($c, (int) $student_id, $doc);
    }

    private function render_document(array $c, $student_id, $doc)
    {
        $d = $this->tx_competence->document_data($c, (int) $student_id, $doc) ?: show_404();
        $this->load->view('tertiary/cohorts/document', $d);
    }

    public function evidence($id = 0, $student_id = 0, $course_id = 0)
    {
        $this->need('tx_cohorts');
        $c = $this->load_cohort($id);
        $r = $this->db->where(array('cohort_id' => (int) $c['id'], 'student_id' => (int) $student_id, 'course_id' => (int) $course_id))->get('tx_competence')->row_array();
        if (!$r || !$r['evidence']) {
            show_404();
        }
        $this->load->library('media_storage');
        $this->media_storage->filedownload($r['evidence'], Tx_competence::upload_dir());
    }
}
