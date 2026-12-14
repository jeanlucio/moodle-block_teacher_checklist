<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace block_teacher_checklist\output;

use plugin_renderer_base;
use moodle_url;

/**
 * Main renderer class for the block_teacher_checklist plugin.
 *
 * @package    block_teacher_checklist
 * @copyright  2026 Jean Lúcio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class renderer extends plugin_renderer_base {
    /**
     * Renders the block content (sidebar summary).
     *
     * @param array $issues List of pending issues.
     * @param int $courseid The current course ID.
     * @param bool $isscanactive Status of the scanner.
     * @return string HTML for the block content.
     */
    public function render_block_summary(array $issues, int $courseid, bool $isscanactive): string {
        $limit = 5;
        $total = count($issues);
        $formattedissues = [];

        $counter = 0;
        foreach ($issues as $issue) {
            $context = $this->prepare_issue_for_template($issue, $courseid, 'pending', false);
            if ($counter >= $limit) {
                $context['extra_classes'] = ' d-none';
            }
            $formattedissues[] = $context;
            $counter++;
        }

        $morecount = max(0, $total - $limit);

        $data = [
            'hasissues' => !empty($issues),
            'issues' => $formattedissues,
            'is_scan_active' => $isscanactive,
            'courseid' => $courseid,
            'moreissues' => $morecount > 0 ? ['count' => $morecount] : false,
            'fullreporturl' => (new moodle_url('/blocks/teacher_checklist/view.php', ['id' => $courseid]))->out(false),
        ];

        return $this->render_from_template('block_teacher_checklist/block_summary', $data);
    }

    /**
     * Helper to format a raw issue array into template context.
     *
     * @param array $issue Raw issue data from scanner/DB.
     * @param int $courseid Course ID.
     * @param string $mode 'pending', 'ignored', or 'done'.
     * @param bool $bulkable Whether to show the selection checkbox (default: true).
     * @return array Context for checklist_item template.
     */
    public function prepare_issue_for_template(array $issue, int $courseid, string $mode, bool $bulkable = true): array {
        // Determine ID to use (DB id for manual, docid for auto).
        $docid = ($issue['type'] === 'manual') ? (int) $issue['id'] : (int) ($issue['docid'] ?? 0);

        // Security check for icon.
        // Hybrid support for moodle_url AND simple strings (plugin review standard).
        $icon = $issue['icon'];

        if ($icon instanceof moodle_url) {
            // If it is already a URL object (from modules like Assign, Quiz), just convert to string.
            $icon = $icon->out(false);
        } else if (is_string($icon)) {
            // If simple string (e.g. 'i/hide', 't/edit'), generate full URL via Output API.
            // This ensures it works even if Moodle is not at root.
            $icon = $this->output->image_url($icon)->out(false);
        }

        // The template escapes the link itself, so it needs the raw URL: a moodle_url cast to string
        // is already escaped, and the second escape turns "&" into "&amp;amp;", dropping every
        // parameter after the first one.
        $url = $issue['url'];
        if ($url instanceof moodle_url) {
            $url = $url->out(false);
        }

        // Prepare context.
        $context = [
            'id' => $issue['id'] ?? random_string(10),
            'isdone' => ($mode === 'done'),
            'bulkable' => $bulkable,
            'type' => $issue['type'],
            'subtype' => $issue['subtype'],
            'docid' => $docid,
            'icon' => $icon,
            'title' => format_string($issue['title']), // Safe HTML output.
            'url' => ($url && $url !== '#') ? $url : false,
            'severity_high' => (isset($issue['severity']) && $issue['severity'] === 'high'),
            'courseid' => $courseid,
            'can_mark_done' => ($mode === 'pending' && $issue['type'] === 'manual'),
            'can_restore' => ($mode !== 'pending'),
            'can_ignore' => ($mode === 'pending'),
        ];

        return $context;
    }
}
