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
        $this->page('tertiary/programmes/index', array(
            'title' => Institution::term('programmes'),
            'programmes' => $programmes,
            'students' => $students,
            'departments' => $this->department_options(),
            'department' => $dept,
            'levels' => $this->levels(),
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
        if ($this->input->method() === 'post') {
            $levels = array_column($this->levels(), 'id');
            $entry = array_values(array_intersect(array_map('intval', (array) $this->input->post('entry_level_ids')), array_map('intval', $levels)));
            $code = strtoupper(preg_replace('/[^A-Za-z0-9\/-]/', '', $this->text('code', 20)));
            $row = array(
                'department_id' => (int) $this->input->post('department_id'),
                'name' => $this->text('name'),
                'code' => $code,
                'award' => in_array($this->input->post('award'), self::AWARDS, true) ? $this->input->post('award') : '',
                'award_title' => $this->text('award_title', 200),
                'study_mode' => isset(self::MODES[$this->input->post('study_mode')]) ? $this->input->post('study_mode') : 'full_time',
                'duration_years' => max(1, min(8, (int) $this->input->post('duration_years'))),
                'first_level_id' => in_array((int) $this->input->post('first_level_id'), array_map('intval', $levels), true) ? (int) $this->input->post('first_level_id') : null,
                'entry_level_ids' => implode(',', $entry),
                'min_credits' => max(0, (int) $this->input->post('min_credits')),
                'curriculum_version' => $this->text('curriculum_version', 20),
                'active' => $this->input->post('active') ? 1 : 0,
            );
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
        $this->page('tertiary/programmes/edit', array(
            'title' => $id ? 'Edit programme' : 'Add programme',
            'tx_msg' => isset($error) && $error !== null ? array('danger', $error) : null,
            'p' => $p ?: array('department_id' => (int) $this->input->get('department'), 'name' => '', 'code' => '', 'award' => '', 'award_title' => '',
                'study_mode' => 'full_time', 'duration_years' => 4, 'first_level_id' => null, 'entry_level_ids' => '', 'min_credits' => 0,
                'curriculum_version' => '', 'active' => 1),
            'id' => $id,
            'departments' => $departments,
            'levels' => $this->levels(),
            'awards' => self::AWARDS,
            'scales' => $this->db->table_exists('tx_grading_scales') ? $this->db->select('id, name, is_default')->order_by('name')->get('tx_grading_scales')->result_array() : array(),
            'modes' => self::MODES,
        ), 'tertiary/programmes');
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
