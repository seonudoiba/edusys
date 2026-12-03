<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Projects: final-year (and postgraduate) projects with their supervisors, the stages the student uploads
 * (proposal, chapters, seminars and defence for postgraduates, final copy) for the supervisor to approve or return,
 * the external examiner and committee, and the score sent to the project course. Edit = every project and
 * allocating supervisors; otherwise supervisors see the projects they supervise.
 */
class Projects extends Tx_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(array('Tx_training', 'Course_registration'));
    }

    private function all()
    {
        return $this->can('tx_projects', 'can_edit');
    }

    private function load_project($id)
    {
        $all = $this->all();
        $pr = $this->tx_training->project($id) ?: show_404();
        $me = (int) $this->customlib->getStaffID();
        if (!$all && (int) $pr['supervisor_id'] !== $me && (int) $pr['co_supervisor_id'] !== $me) {
            access_denied();
        }
        return $pr;
    }

    public function index()
    {
        $this->need('tx_projects');
        $all = $this->all();
        $session = (int) $this->input->get('session') ?: (int) $this->setting_model->getCurrentSession();
        $me = (int) $this->customlib->getStaffID();
        $this->db->select('pr.*, st.admission_no, st.firstname, st.middlename, st.lastname, s.name AS sup_name, s.surname AS sup_surname', false)
            ->from('tx_projects pr')->join('students st', 'st.id = pr.student_id')->join('staff s', 's.id = pr.supervisor_id', 'left')->where('pr.session_id', $session);
        if (!$all) {
            $this->db->group_start()->where('pr.supervisor_id', $me)->or_where('pr.co_supervisor_id', $me)->group_end();
        }
        $rows = $this->db->order_by('pr.supervisor_id IS NULL', 'desc', false)->order_by('st.admission_no')->get()->result_array();
        $done = $waiting = array();
        if ($rows) {
            foreach ($this->db->select('project_id, SUM(status = \'approved\') AS ok, SUM(status = \'submitted\') AS waiting', false)
                ->where_in('project_id', array_map('intval', array_column($rows, 'id')))->group_by('project_id')->get('tx_project_stages')->result_array() as $s) {
                $done[(int) $s['project_id']] = (int) $s['ok'];
                $waiting[(int) $s['project_id']] = (int) $s['waiting'];
            }
        }
        $this->page('tertiary/projects/index', array('title' => 'Projects', 'rows' => $rows, 'done' => $done, 'waiting' => $waiting, 'session' => $session, 'all' => $all,
            'sessions' => $this->db->select('id, session')->order_by('session', 'desc')->get('sessions')->result_array(),
            'staff' => $this->staff_options(), 'can_add' => $this->can('tx_projects', 'can_add')), 'tertiary/projects');
    }

    /** Opens a project for a student (by matric number), optionally with the supervisor. */
    public function add()
    {
        $this->need('tx_projects', 'can_add');
        $student = $this->db->select('id')->where('admission_no', trim((string) $this->input->post('admission_no')))->get('students')->row_array();
        if (!$student) {
            $this->done('tertiary/projects', 'No student with that matric number.', 'danger');
        }
        $session = (int) $this->setting_model->getCurrentSession();
        if ($this->db->where(array('student_id' => (int) $student['id'], 'session_id' => $session))->count_all_results('tx_projects')) {
            $this->done('tertiary/projects', 'This student already has a project this session.', 'warning');
        }
        $this->db->insert('tx_projects', array('student_id' => (int) $student['id'], 'session_id' => $session, 'kind' => $this->input->post('kind') === 'pg' ? 'pg' : 'ug',
            'title' => $this->text('title', 255), 'supervisor_id' => (int) $this->input->post('supervisor_id') ?: null, 'status' => 'proposed', 'created_at' => date('Y-m-d H:i:s')));
        $this->done('tertiary/projects/view/' . (int) $this->db->insert_id(), 'Project opened.');
    }

    public function view($id = 0)
    {
        $this->need('tx_projects');
        $pr = $this->load_project($id);
        $this->page('tertiary/projects/view', array('title' => 'Project', 'pr' => $pr, 'stages' => $this->tx_training->project_stages((int) $pr['id']), 'all' => $this->all(),
            'staff' => $this->staff_options(), 'courses' => $this->db->select('id, code, title, ca_max, exam_max')->where('active', 1)->order_by('code')->get('tx_courses')->result_array()),
            'tertiary/projects');
    }

    /** details (edit only), review (stage, approve|return, comment), assess (ca, exam, send). */
    public function act($id = 0)
    {
        $this->need('tx_projects');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $pr = $this->load_project($id);
        $back = 'tertiary/projects/view/' . (int) $pr['id'];
        $staff = (int) $this->customlib->getStaffID();
        switch ((string) $this->input->post('action')) {
            case 'details':
                if (!$this->all()) {
                    access_denied();
                }
                $row = array('title' => $this->text('title', 255), 'kind' => $this->input->post('kind') === 'pg' ? 'pg' : 'ug',
                    'supervisor_id' => (int) $this->input->post('supervisor_id') ?: null, 'co_supervisor_id' => (int) $this->input->post('co_supervisor_id') ?: null,
                    'external_examiner' => $this->text('external_examiner', 150) ?: null, 'committee' => $this->text('committee', 255) ?: null,
                    'course_id' => (int) $this->input->post('course_id') ?: null, 'updated_at' => date('Y-m-d H:i:s'));
                $this->db->where('id', (int) $pr['id'])->update('tx_projects', $row);
                $this->done($back, 'Project details saved.');
                break;
            case 'review':
                $error = $this->tx_training->review_stage($pr, (string) $this->input->post('stage'), $this->input->post('decision') === 'approve', (string) $this->input->post('comment'), $staff);
                $this->done($back, $error ?: 'Saved: the student sees it in My Project.', $error ? 'danger' : 'success');
                break;
            case 'assess':
                $ca = trim((string) $this->input->post('ca_score'));
                $exam = trim((string) $this->input->post('exam_score'));
                if (($ca !== '' && !is_numeric($ca)) || ($exam !== '' && !is_numeric($exam))) {
                    $this->done($back, 'Scores are numbers.', 'danger');
                }
                $this->db->where('id', (int) $pr['id'])->update('tx_projects', array('ca_score' => $ca === '' ? null : (float) $ca, 'exam_score' => $exam === '' ? null : (float) $exam, 'updated_at' => date('Y-m-d H:i:s')));
                if ($this->input->post('send')) {
                    $error = $this->tx_training->send_scores((int) $pr['student_id'], (int) $pr['course_id'], $ca, $exam, $staff, 'project');
                    $this->done($back, $error ?: 'Score saved and sent to ' . $pr['course_code'] . ' scores (Results).', $error ? 'danger' : 'success');
                }
                $this->done($back, 'Score saved.');
                break;
        }
        $this->done($back, 'Unknown action.', 'danger');
    }

    public function download($stage_id = 0)
    {
        $this->need('tx_projects');
        $s = $this->db->where('id', (int) $stage_id)->get('tx_project_stages')->row_array() ?: show_404();
        $this->load_project((int) $s['project_id']);
        if (!$s['file']) {
            show_404();
        }
        $this->load->library('media_storage');
        $this->media_storage->filedownload($s['file'], Tx_training::upload_dir());
    }
}
