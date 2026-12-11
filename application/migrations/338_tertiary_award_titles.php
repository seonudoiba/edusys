<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Full titles of awards for programmes (tx_award_titles) so institutions can create and select
 * them from a dropdown instead of typing them free-form on each programme.
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Tertiary_award_titles extends CI_Migration
{
    public function up()
    {
        if (!$this->db->table_exists('tx_award_titles')) {
            $this->db->query("CREATE TABLE `tx_award_titles` (
                `id` int NOT NULL AUTO_INCREMENT,
                `school_id` int NOT NULL,
                `title` varchar(200) NOT NULL,
                `created_at` datetime DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `school_title` (`school_id`, `title`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); // tenancy-lint: ok schema change
        }
        if (!$this->db->field_exists('award_title_id', 'tx_programmes')) {
            $this->db->query('ALTER TABLE `tx_programmes` ADD `award_title_id` int DEFAULT NULL AFTER `award`'); // tenancy-lint: ok schema change
        }
        $this->db->data_cache = array();

        // Backfill any existing programme award titles so they appear in the dropdown and stay linked.
        $this->db->without_tenant(function ($db) {
            if (!$db->table_exists('tx_award_titles') || !$db->table_exists('tx_programmes')) {
                return;
            }
            $rows = $db->select('school_id, award_title')
                ->from('tx_programmes')
                ->where("TRIM(award_title) <> ''", null, false)
                ->group_by(array('school_id', 'award_title'))
                ->get()
                ->result_array();
            $now = date('Y-m-d H:i:s');
            foreach ($rows as $r) {
                $sid = (int) $r['school_id'];
                $title = mb_substr(trim((string) $r['award_title']), 0, 200);
                if ($title === '') {
                    continue;
                }
                $existing = $db->select('id')
                    ->where(array('school_id' => $sid, 'title' => $title))
                    ->get('tx_award_titles')
                    ->row_array();
                if ($existing) {
                    $atId = (int) $existing['id'];
                } else {
                    $db->insert('tx_award_titles', array(
                        'school_id' => $sid,
                        'title' => $title,
                        'created_at' => $now,
                    ));
                    $atId = (int) $db->insert_id();
                }
                $db->where(array('school_id' => $sid, 'award_title' => $r['award_title']))
                    ->where('award_title_id IS NULL', null, false)
                    ->update('tx_programmes', array('award_title_id' => $atId));
            }
        });
    }

    public function down()
    {
        if ($this->db->field_exists('award_title_id', 'tx_programmes')) {
            $this->db->query('ALTER TABLE `tx_programmes` DROP `award_title_id`'); // tenancy-lint: ok schema change
        }
        if ($this->db->table_exists('tx_award_titles')) {
            $this->db->query('DROP TABLE `tx_award_titles`'); // tenancy-lint: ok schema change
        }
    }
}
