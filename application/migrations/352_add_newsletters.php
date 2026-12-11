<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Newsletters — Phase 2, feature 3/14.
 *
 * Creates `newsletters` (composed issues) and `newsletter_subscriptions`
 * (opt-in list per email). Unhides the `admin/newsletters` sidebar entry
 * (created hidden by 340). No tertiary gate: available to every school type.
 *
 * Hand-written migration (not produced by tools/tenancy/gen_migrations.php).
 */
class Migration_Add_newsletters extends CI_Migration
{
    public function up()
    {
        if (!$this->db->table_exists('newsletters')) {
            $this->db->query("CREATE TABLE `newsletters` (
                `id` int NOT NULL AUTO_INCREMENT,
                `school_id` int NOT NULL,
                `subject` varchar(200) NOT NULL,
                `body` longtext,
                `sent_at` datetime DEFAULT NULL,
                `sent_by` int DEFAULT NULL,
                `created_at` datetime DEFAULT NULL,
                `updated_at` datetime DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_newsletters_school_id` (`school_id`),
                KEY `idx_newsletters_sent_at` (`school_id`,`sent_at`),
                CONSTRAINT `fk_newsletters_school` FOREIGN KEY (`school_id`) REFERENCES `school` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); // tenancy-lint: ok schema change
        }
        if (!$this->db->table_exists('newsletter_subscriptions')) {
            $this->db->query("CREATE TABLE `newsletter_subscriptions` (
                `id` int NOT NULL AUTO_INCREMENT,
                `school_id` int NOT NULL,
                `user_type` varchar(20) NOT NULL DEFAULT 'guest',
                `user_id` int DEFAULT NULL,
                `email` varchar(120) NOT NULL,
                `subscribed` tinyint(1) NOT NULL DEFAULT 1,
                `unsubscribed_at` datetime DEFAULT NULL,
                `created_at` datetime DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_newsletter_subs_school_email` (`school_id`,`email`),
                KEY `idx_newsletter_subs_school` (`school_id`),
                CONSTRAINT `fk_newsletter_subs_school` FOREIGN KEY (`school_id`) REFERENCES `school` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); // tenancy-lint: ok schema change
        }
        $this->db->data_cache = array();
        $this->db->without_tenant(function ($db) {
            $db->where('url', 'admin/newsletters')->update('sidebar_sub_menus', array('is_active' => 1));
        });
    }

    public function down()
    {
        $this->db->without_tenant(function ($db) {
            $db->where('url', 'admin/newsletters')->update('sidebar_sub_menus', array('is_active' => 0));
        });
        if ($this->db->table_exists('newsletter_subscriptions')) {
            $this->db->query('DROP TABLE `newsletter_subscriptions`'); // tenancy-lint: ok schema change
        }
        if ($this->db->table_exists('newsletters')) {
            $this->db->query('DROP TABLE `newsletters`'); // tenancy-lint: ok schema change
        }
    }
}