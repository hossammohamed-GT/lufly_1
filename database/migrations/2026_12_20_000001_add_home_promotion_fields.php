<?php declare(strict_types=1);

namespace Database\Migrations;

use Core\Database\Migration\Migration;

class AddHomePromotionFields extends Migration
{
    private const COLUMNS = [
        'announcements' => [
            'image_path' => 'VARCHAR(255) NULL',
            'image_width' => 'INTEGER NULL',
            'image_height' => 'INTEGER NULL',
            'target_type' => 'VARCHAR(20) NULL',
            'target_id' => 'BIGINT NULL',
            'delay_ms' => 'INTEGER NULL',
            'duration_ms' => 'INTEGER NULL',
        ],
        'announcement_translations' => [
            'eyebrow' => 'VARCHAR(150) NULL',
            'description' => 'TEXT NULL',
            'alt_text' => 'VARCHAR(255) NULL',
        ],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $column => $definition) {
                if ($this->hasColumn($table, $column)) {
                    continue;
                }
                // Table and column names are fixed internal identifiers, not request input.
                $this->db->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
            }
        }
        $this->seedFeatureDefaults();
    }

    private function seedFeatureDefaults(): void
    {
        $defaults = [
            'home_promotions.enabled' => true,
            'home_promotions.section_visible' => true,
            'home_popup.enabled' => false,
        ];
        $now = date('Y-m-d H:i:s');
        foreach ($defaults as $key => $value) {
            $existing = $this->db->selectOne('SELECT id FROM settings WHERE `key` = ? LIMIT 1', [$key]);
            if ($existing !== null) {
                continue;
            }
            $this->db->insert('settings', [
                'key' => $key,
                'value' => json_encode($value, JSON_UNESCAPED_UNICODE),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive. Existing announcements and media are preserved.
    }

    private function hasColumn(string $table, string $column): bool
    {
        if ($this->db->driver() === 'sqlite') {
            $rows = $this->db->select("PRAGMA table_info(`{$table}`)");
            foreach ($rows as $row) {
                if ((string) ($row['name'] ?? '') === $column) {
                    return true;
                }
            }
            return false;
        }

        $row = $this->db->selectOne(
            'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
            [$table, $column],
        );
        return $row !== null;
    }
}
