<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Programmes (B.Sc Computer Science, ND Accountancy, NCE Mathematics/Physics, a JUPEB subject combination):
 * the department, award and its full title ("Bachelor of Science (Computer Science)", printed on
 * results and letters), study mode, duration, the first level and the levels students may enter at.
 * Each programme is mirrored as a section in the classes of its levels (Institution::sync_programme).
 */
class Programmes extends Tx_Controller
{
    const AWARDS = array('BSc', 'BA', 'BEng', 'BTech', 'BEd', 'BAgric', 'BPharm', 'MBBS', 'LLB', 'BNSc', 'BMLS', 'ND', 'HND', 'NCE',
        'PGD', 'MSc', 'MA', 'MBA', 'MEd', 'MPhil', 'PhD', 'Certificate', 'Diploma', 'Pre-degree', 'JUPEB', 'IJMB', 'A-Level', 'Pre-ND', 'Foundation');
    const MODES = array('full_time' => 'Full time', 'part_time' => 'Part time', 'sandwich' => 'Sandwich', 'distance' => 'Distance learning');

    public function index()
    {
        $this->need('tx_structure');
        $dept = (int) $this->input->get('department');
        $this->db->select('p.*, d.name AS department, d.code AS dept_code')->from('tx_programmes p')->join('tx_departments d', 'd.id = p.department_id', 'left');
        if ($dept) {
            $this->db->where('p.department_id', $dept);
        }
        $programmes = $this->db->order_by('d.name')->order_by('p.name')->get()->result_array();
        $students = array();
        foreach ($this->db->select('programme_id, COUNT(*) AS n')->where('status', 'active')->group_by('programme_id')->get('tx_student_programmes')->result_array() as $r) {
            $students[(int) $r['programme_id']] = (int) $r['n'];
        }
        $awardTitlesEnabled = $this->db->table_exists('tx_award_titles');
        $awardTitles = $awardTitlesEnabled ? $this->award_titles() : array();
        $awardTitleCounts = array();
        if ($awardTitles && $this->db->field_exists('award_title_id', 'tx_programmes')) {
            foreach ($this->db->select('award_title_id, COUNT(*) AS n')->where('award_title_id IS NOT NULL', null, false)->group_by('award_title_id')->get('tx_programmes')->result_array() as $r) {
                $awardTitleCounts[(int) $r['award_title_id']] = (int) $r['n'];
            }
        }
        $this->page('tertiary/programmes/index', array(
            'title' => Institution::term('programmes'),
            'programmes' => $programmes,
            'students' => $students,
            'departments' => $this->department_options(),
            'department' => $dept,
            'levels' => $this->levels(),
            'award_titles_enabled' => $awardTitlesEnabled,
            'award_titles' => $awardTitles,
            'award_title_counts' => $awardTitleCounts,
            'can_add' => $this->can('tx_structure', 'can_add'),
            'can_edit' => $this->can('tx_structure', 'can_edit'),
            'can_delete' => $this->can('tx_structure', 'can_delete'),
        ), 'tertiary/programmes');
    }

    /** Add (no id) or edit a programme. */
    public function edit($id = 0)
    {
        $id = (int) $id;
        $this->need('tx_structure', $id ? 'can_edit' : 'can_add');
        $p = $id ? $this->db->where('id', $id)->get('tx_programmes')->row_array() : null;
        if ($id && !$p) {
            show_404();
        }
        $departments = $this->department_options();
        if (!$departments) {
            $this->done('tertiary/structure', 'Add a department first: every programme belongs to one.', 'warning');
        }
        $awardTitlesEnabled = $this->db->table_exists('tx_award_titles');
        $hasAwardTitleId = $awardTitlesEnabled && $this->db->field_exists('award_title_id', 'tx_programmes');
        if ($this->input->method() === 'post') {
            $levels = array_column($this->levels(), 'id');
            $entry = array_values(array_intersect(array_map('intval', (array) $this->input->post('entry_level_ids')), array_map('intval', $levels)));
            $code = strtoupper(preg_replace('/[^A-Za-z0-9\/-]/', '', $this->text('code', 20)));
            $awardTitleId = null;
            $awardTitle = '';
            if ($awardTitlesEnabled) {
                $selectedTitleId = (int) $this->input->post('award_title_id');
                if ($selectedTitleId > 0) {
                    $at = $this->db->select('id, title')->where('id', $selectedTitleId)->get('tx_award_titles')->row_array();
                    if ($at) {
                        $awardTitleId = (int) $at['id'];
                        $awardTitle = $at['title'];
                    }
                }
            } else {
                $awardTitle = $this->text('award_title', 200);
            }
            $row = array(
                'department_id' => (int) $this->input->post('department_id'),
                'name' => $this->text('name'),
                'code' => $code,
                'award' => in_array($this->input->post('award'), self::AWARDS, true) ? $this->input->post('award') : '',
                'award_title' => $awardTitle,
                'study_mode' => isset(self::MODES[$this->input->post('study_mode')]) ? $this->input->post('study_mode') : 'full_time',
                'duration_years' => max(1, min(8, (int) $this->input->post('duration_years'))),
                'first_level_id' => in_array((int) $this->input->post('first_level_id'), array_map('intval', $levels), true) ? (int) $this->input->post('first_level_id') : null,
                'entry_level_ids' => implode(',', $entry),
                'min_credits' => max(0, (int) $this->input->post('min_credits')),
                'curriculum_version' => $this->text('curriculum_version', 20),
                'active' => $this->input->post('active') ? 1 : 0,
            );
            if ($hasAwardTitleId) {
                $row['award_title_id'] = $awardTitleId;
            }
            if ($this->db->field_exists('grading_scale_id', 'tx_programmes')) {
                $gs = (int) $this->input->post('grading_scale_id');
                $row['grading_scale_id'] = $gs && $this->db->where('id', $gs)->count_all_results('tx_grading_scales') ? $gs : null;
            }
            $error = null;
            if ($row['name'] === '' || $code === '' || !isset($departments[$row['department_id']])) {
                $error = 'A programme needs a department, a name and a code.';
            } else {
                $this->db->where('code', $code);
                if ($id) {
                    $this->db->where('id <>', $id);
                }
                if ($this->db->count_all_results('tx_programmes')) {
                    $error = 'Another programme already has the code ' . $code . '.';
                }
            }
            if ($error === null) {
                if ($id) {
                    $this->db->where('id', $id)->update('tx_programmes', $row);
                } else {
                    $row['created_at'] = date('Y-m-d H:i:s');
                    $this->db->insert('tx_programmes', $row);
                    $id = (int) $this->db->insert_id();
                }
                $this->institution->sync_programme($id);
                $this->done('tertiary/programmes', 'Programme saved: ' . $row['name'] . '.');
            }
            $p = array_merge((array) $p, $row);
        }
        $awardTitles = $awardTitlesEnabled ? $this->award_titles() : array();
        if ($p && empty($p['award_title_id']) && !empty($p['award_title']) && $awardTitles) {
            foreach ($awardTitles as $at) {
                if (strcasecmp($at['title'], $p['award_title']) === 0) {
                    $p['award_title_id'] = (int) $at['id'];
                    break;
                }
            }
        }
        $this->page('tertiary/programmes/edit', array(
            'title' => $id ? 'Edit programme' : 'Add programme',
            'tx_msg' => isset($error) && $error !== null ? array('danger', $error) : null,
            'p' => $p ?: array('department_id' => (int) $this->input->get('department'), 'name' => '', 'code' => '', 'award' => '', 'award_title' => '',
                'award_title_id' => null, 'study_mode' => 'full_time', 'duration_years' => 4, 'first_level_id' => null, 'entry_level_ids' => '',
                'min_credits' => 0, 'curriculum_version' => '', 'active' => 1),
            'id' => $id,
            'departments' => $departments,
            'levels' => $this->levels(),
            'awards' => self::AWARDS,
            'award_titles_enabled' => $awardTitlesEnabled,
            'award_titles' => $awardTitles,
            'can_add_award_title' => $this->can('tx_structure', 'can_add'),
            'scales' => $this->db->table_exists('tx_grading_scales') ? $this->db->select('id, name, is_default')->order_by('name')->get('tx_grading_scales')->result_array() : array(),
            'modes' => self::MODES,
        ), 'tertiary/programmes');
    }

    /** Create or rename a full award title (from the Programmes list modal or inline AJAX on programme edit). */
    public function save_award_title()
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $id = (int) $this->input->post('id');
        $perm = $id ? 'can_edit' : 'can_add';
        $isAjax = $this->input->is_ajax_request();
        if (!$this->can('tx_structure', $perm)) {
            if ($isAjax) {
                $this->json_reply(array('ok' => false, 'error' => 'You do not have permission to do that.'), 403);
                return;
            }
            access_denied();
        }
        if (!$this->db->table_exists('tx_award_titles')) {
            if ($isAjax) {
                $this->json_reply(array('ok' => false, 'error' => 'Award titles table is not installed yet. Run database migrations.'), 500);
                return;
            }
            $this->done('tertiary/programmes', 'Award titles table is not installed yet.', 'danger');
        }
        $title = $this->text('title', 200);
        if ($title === '') {
            if ($isAjax) {
                $this->json_reply(array('ok' => false, 'error' => 'Enter the full title of the award.'), 422);
                return;
            }
            $this->done('tertiary/programmes', 'Enter the full title of the award.', 'danger');
        }
        $this->db->where('title', $title);
        if ($id) {
            $this->db->where('id <>', $id);
        }
        $dup = $this->db->select('id, title')->get('tx_award_titles')->row_array();
        if ($dup) {
            if ($isAjax) {
                $this->json_reply(array('ok' => false, 'error' => 'That award title already exists.', 'existing' => array('id' => (int) $dup['id'], 'title' => $dup['title'])), 422);
                return;
            }
            $this->done('tertiary/programmes', 'That award title already exists.', 'danger');
        }
        if ($id) {
            if (!$this->db->where('id', $id)->count_all_results('tx_award_titles')) {
                if ($isAjax) {
                    $this->json_reply(array('ok' => false, 'error' => 'Award title not found.'), 404);
                    return;
                }
                show_404();
            }
            $this->db->where('id', $id)->update('tx_award_titles', array('title' => $title));
            if ($this->db->field_exists('award_title_id', 'tx_programmes')) {
                $this->db->where('award_title_id', $id)->update('tx_programmes', array('award_title' => $title));
            }
        } else {
            $this->db->insert('tx_award_titles', array('title' => $title, 'created_at' => date('Y-m-d H:i:s')));
            $id = (int) $this->db->insert_id();
        }
        if ($isAjax) {
            $this->json_reply(array('ok' => true, 'id' => $id, 'title' => $title));
            return;
        }
        $this->done('tertiary/programmes', 'Award title saved: ' . $title . '.');
    }

    /** Delete an award title while no programme uses it. */
    public function delete_award_title($id = 0)
    {
        $this->need('tx_structure', 'can_delete');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        if (!$this->db->table_exists('tx_award_titles')) {
            $this->done('tertiary/programmes', 'Award titles table is not installed yet.', 'warning');
        }
        $id = (int) $id;
        $at = $this->db->where('id', $id)->get('tx_award_titles')->row_array();
        if (!$at) {
            $this->done('tertiary/programmes', 'That award title is no longer there.', 'warning');
        }
        $used = $this->db->field_exists('award_title_id', 'tx_programmes')
            ? $this->db->where('award_title_id', $id)->count_all_results('tx_programmes')
            : 0;
        if (!$used) {
            $used = $this->db->where('award_title', $at['title'])->count_all_results('tx_programmes');
        }
        if ($used) {
            $this->done('tertiary/programmes', 'A programme uses this award title, so it cannot be deleted.', 'warning');
        }
        $this->db->where('id', $id)->delete('tx_award_titles');
        $this->done('tertiary/programmes', 'Award title deleted.');
    }

    private function award_titles()
    {
        return $this->db->select('id, title')->order_by('title')->get('tx_award_titles')->result_array();
    }

    private function json_reply(array $payload, $status = 200)
    {
        $payload['csrf_name'] = $this->security->get_csrf_token_name();
        $payload['csrf_hash'] = $this->security->get_csrf_hash();
        $this->output->set_status_header($status)->set_content_type('application/json')->set_output(json_encode($payload));
    }

    /** Deleted while no student was ever in it; otherwise switch it off (Active). */
    public function delete($id = 0)
    {
        $this->need('tx_structure', 'can_delete');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $id = (int) $id;
        if ($this->db->where('programme_id', $id)->count_all_results('tx_student_programmes')) {
            $this->done('tertiary/programmes', 'Students have been in this programme, so it can\'t be deleted. Untick Active instead.', 'warning');
        }
        $p = $this->db->where('id', $id)->get('tx_programmes')->row_array();
        if ($p) {
            $this->db->where('programme_id', $id)->delete('tx_programme_courses');
            $this->db->where('id', $id)->delete('tx_programmes');
            // its mirrored section goes too, unless something else uses it
            if ($p['section_id'] && !$this->db->where('section_id', (int) $p['section_id'])->count_all_results('student_session')) {
                $this->db->where('section_id', (int) $p['section_id'])->delete('class_sections');
                $this->db->where('id', (int) $p['section_id'])->delete('sections');
            }
        }
        $this->done('tertiary/programmes', 'Programme deleted.');
    }
}
