<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Fees by Programme: which fee group (Fees > Fees Master, this session) goes to which students, by
 * programme, level, study mode and entry mode (each "any" when left empty). "Assign" gives the group to
 * every matching student who doesn't have it yet; fees are then collected, paid online and receipted as
 * for any school. A student admitted later gets the group when the rules are assigned again.
 */
class Feerules extends Tx_Controller
{
    public function index()
    {
        $this->need('tx_fees');
        $session = (int) $this->setting_model->getCurrentSession();
        $groups = $this->groups($session);
        $rules = $this->db->select('r.*, p.name AS programme, l.name AS level')->from('tx_fee_rules r')
            ->join('tx_programmes p', 'p.id = r.programme_id', 'left')->join('tx_levels l', 'l.id = r.level_id', 'left')
            ->where_in('r.fee_session_group_id', $groups ? array_keys($groups) : array(0))->order_by('r.fee_session_group_id')->order_by('r.id')->get()->result_array();
        foreach ($rules as &$r) {
            $r['matching'] = count($this->institution->fee_rule_students($r, $session));
            $have = array_map('intval', array_column($this->db->select('student_session_id')->where('fee_session_group_id', (int) $r['fee_session_group_id'])->get('student_fees_master')->result_array(), 'student_session_id'));
            $r['waiting'] = count(array_diff($this->institution->fee_rule_students($r, $session), $have));
        }
        unset($r);
        $this->page('tertiary/fees/index', array(
            'title' => 'Fees by Programme',
            'groups' => $groups,
            'rules' => $rules,
            'programmes' => $this->db->select('id, name')->where('active', 1)->order_by('name')->get('tx_programmes')->result_array(),
            'levels' => $this->levels(),
            'modes' => Programmes_modes::get(),
            'entry_modes' => Institution::ENTRY_MODES,
            'can_add' => $this->can('tx_fees', 'can_add'),
            'can_edit' => $this->can('tx_fees', 'can_edit'),
            'can_delete' => $this->can('tx_fees', 'can_delete'),
        ), 'tertiary/feerules');
    }

    public function save()
    {
        $this->need('tx_fees', 'can_add');
        $session = (int) $this->setting_model->getCurrentSession();
        $group = (int) $this->input->post('fee_session_group_id');
        if (!isset($this->groups($session)[$group])) {
            $this->done('tertiary/feerules', 'Choose a fee group of this session (Fees > Fees Master).', 'danger');
        }
        $row = array('fee_session_group_id' => $group, 'programme_id' => (int) $this->input->post('programme_id') ?: null,
            'level_id' => (int) $this->input->post('level_id') ?: null,
            'study_mode' => isset(Programmes_modes::get()[$this->input->post('study_mode')]) ? $this->input->post('study_mode') : null,
            'entry_mode' => isset(Institution::ENTRY_MODES[$this->input->post('entry_mode')]) ? $this->input->post('entry_mode') : null,
            'created_at' => date('Y-m-d H:i:s'));
        $this->db->insert('tx_fee_rules', $row);
        $row['id'] = (int) $this->db->insert_id();
        $msg = 'Rule saved.';
        if ($this->input->post('assign_now') && $this->can('tx_fees', 'can_edit')) {
            $n = $this->institution->apply_fee_rule($row, $session);
            $msg .= ' ' . $n . ' student' . ($n === 1 ? '' : 's') . ' given the fees.';
        }
        $this->done('tertiary/feerules', $msg);
    }

    /** Assigns one rule (id) or every rule of the session (no id). */
    public function assign($id = 0)
    {
        $this->need('tx_fees', 'can_edit');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $session = (int) $this->setting_model->getCurrentSession();
        $groups = array_keys($this->groups($session));
        $this->db->where_in('fee_session_group_id', $groups ?: array(0));
        if ((int) $id) {
            $this->db->where('id', (int) $id);
        }
        $n = 0;
        foreach ($this->db->get('tx_fee_rules')->result_array() as $rule) {
            $n += $this->institution->apply_fee_rule($rule, $session);
        }
        $this->done('tertiary/feerules', $n ? $n . ' fee assignment' . ($n === 1 ? '' : 's') . ' made.' : 'Everyone covered by ' . ((int) $id ? 'this rule' : 'the rules') . ' already has the fees.');
    }

    /** The rule goes; fees already given to students stay (remove them in Fees if needed). */
    public function delete($id = 0)
    {
        $this->need('tx_fees', 'can_delete');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $this->db->where('id', (int) $id)->delete('tx_fee_rules');
        $this->done('tertiary/feerules', 'Rule deleted. Fees already given to students stay.');
    }

    /** This session's fee groups: fee_session_group id => name. */
    private function groups($session)
    {
        $out = array();
        foreach ($this->db->select('fsg.id, fg.name')->from('fee_session_groups fsg')->join('fee_groups fg', 'fg.id = fsg.fee_groups_id')
            ->where('fsg.session_id', (int) $session)->order_by('fg.name')->get()->result_array() as $g) {
            $out[(int) $g['id']] = $g['name'];
        }
        return $out;
    }
}

/** Study modes (as on programmes), without loading the Programmes controller. */
class Programmes_modes
{
    public static function get()
    {
        return array('full_time' => 'Full time', 'part_time' => 'Part time', 'sandwich' => 'Sandwich', 'distance' => 'Distance learning');
    }
}
