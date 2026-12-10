<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Discuss (forums) — Phase 2, feature 4/14.
 *
 * Creates `discuss_topics` (threads) and `discuss_posts` (replies). Unhides the
 * `admin/discuss` sidebar entry (created hidden by migration 340). No tertiary
 * gate: available to every school type.
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Add_discuss extends CI_Migration
{
    public function up()
    {
        if (!$this->db->table_exists('discuss_topics')) {
            $this->db->query("CREATE TABLE `discuss_topics` (
                `id` int NOT NULL AUTO_INCREMENT,
                `school_id` int NOT NULL,
                `title` varchar(200) NOT NULL,
                `body` text,
                `created_by` int DEFAULT NULL,
                `created_by_name` varchar(120) DEFAULT NULL,
                `is_pinned` tinyint(1) NOT NULL DEFAULT 0,
                `is_closed` tinyint(1) NOT NULL DEFAULT 0,
                `views` int NOT NULL DEFAULT 0,
                `created_at` datetime DEFAULT NULL,
                `updated_at` datetime DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_discuss_topics_school` (`school_id`),
                KEY `idx_discuss_topics_created` (`school_id`,`created_at`),
                CONSTRAINT `fk_discuss_topics_school` FOREIGN KEY (`school_id`) REFERENCES `school` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); // tenancy-lint: ok schema change
        }
        if (!$this->db->table_exists('discuss_posts')) {
            $this->db->query("CREATE TABLE `discuss_posts` (
                `id` int NOT NULL AUTO_INCREMENT,
                `school_id` int NOT NULL,
                `topic_id` int NOT NULL,
                `body` text NOT NULL,
                `posted_by` int DEFAULT NULL,
                `posted_by_name` varchar(120) DEFAULT NULL,
                `created_at` datetime DEFAULT NULL,
                `updated_at` datetime DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_discuss_posts_topic` (`school_id`,`topic_id`),
                KEY `idx_discuss_posts_created` (`school_id`,`created_at`),
                CONSTRAINT `fk_discuss_posts_school` FOREIGN KEY (`school_id`) REFERENCES `school` (`id`),
                CONSTRAINT `fk_discuss_posts_topic` FOREIGN KEY (`topic_id`) REFERENCES `discuss_topics` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); // tenancy-lint: ok schema change
        }
        $this->db->data_cache = array();
        $this->db->without_tenant(function ($db) {
            $db->where('url', 'admin/discuss')->update('sidebar_sub_menus', array('is_active' => 1));
        });
    }

    public function down()
    {
        $this->db->without_tenant(function ($db) {
            $db->where('url', 'admin/discuss')->update('sidebar_sub_menus', array('is_active' => 0));
        });
        if ($this->db->table_exists('discuss_posts')) {
            $this->db->query('DROP TABLE `discuss_posts`'); // tenancy-lint: ok schema change
        }
        if ($this->db->table_exists('discuss_topics')) {
            $this->db->query('DROP TABLE `discuss_topics`'); // tenancy-lint: ok schema change
        }
    }
}