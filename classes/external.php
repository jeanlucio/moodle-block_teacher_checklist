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

declare(strict_types=1);

namespace block_teacher_checklist;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;
use context_course;
use stdClass;

/**
 * External API to handle status toggles via AJAX.
 *
 * @package    block_teacher_checklist
 * @copyright  2026 Jean Lúcio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class external extends external_api {
    /**
     * Describes the parameters for toggle_item_status.
     *
     * @return external_function_parameters
     */
    public static function toggle_item_status_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course ID'),
            'type'     => new external_value(PARAM_ALPHA, 'Item type: manual, auto or config'),
            'subtype'  => new external_value(PARAM_ALPHANUMEXT, 'Subtype (e.g. mod_assign_nodate)', VALUE_DEFAULT, ''),
            'docid'    => new external_value(PARAM_INT, 'Document ID or Instance ID', VALUE_DEFAULT, 0),
            'status'   => new external_value(PARAM_INT, 'Status: 0=Pending, 1=Done, 2=Ignored'),
        ]);
    }

    /**
     * Toggles the status of a checklist item.
     *
     * @param int $courseid
     * @param string $type
     * @param string $subtype
     * @param int $docid
     * @param int $status
     * @return array
     */
    public static function toggle_item_status(int $courseid, string $type, string $subtype, int $docid, int $status): array {
        global $DB, $USER;

        // 1. Validate parameters.
        $params = self::validate_parameters(self::toggle_item_status_parameters(), [
            'courseid' => $courseid,
            'type'     => $type,
            'subtype'  => $subtype,
            'docid'    => $docid,
            'status'   => $status,
        ]);

        // 2. Validate status range.
        if (!in_array($params['status'], [0, 1, 2], true)) {
            throw new \invalid_parameter_exception('Invalid status value. Must be 0 (Pending), 1 (Done) or 2 (Ignored).');
        }

        // 3. Security Check.
        $context = context_course::instance($params['courseid']);
        self::validate_context($context);
        require_capability('moodle/course:update', $context);

        // 4. Business rules: only the combinations the interface can produce are accepted.
        self::validate_item($params['type'], $params['subtype'], $params['docid'], $params['status']);

        // 5. Update Logic.

        // CASE 1: MANUAL ITEM
        // For manual items, 'docid' passed from JS acts as the record 'id'.
        if ($params['type'] === 'manual') {
            $record = $DB->get_record('block_teacher_checklist', [
                'id' => $params['docid'],
                'courseid' => $params['courseid'],
                'type' => 'manual',
            ]);
            if ($record) {
                // The userid of a manual item stays its author, so a privacy request touches only what that user wrote.
                $record->status = $params['status'];
                $record->timemodified = time();
                $DB->update_record('block_teacher_checklist', $record);
            }
            return ['success' => true];
        }

        // CASE 2: AUTO ITEM (Or Config)
        // For auto items, we search by keys.
        $conditions = [
            'courseid' => $params['courseid'],
            'type'     => $params['type'],
            'subtype'  => $params['subtype'],
            'docid'    => $params['docid'],
        ];

        $record = $DB->get_record('block_teacher_checklist', $conditions);

        if ($record) {
            // Auto and config rows are course-wide state; userid only records who set it last.
            $record->status = $params['status'];
            $record->userid = $USER->id;
            $record->timemodified = time();
            $DB->update_record('block_teacher_checklist', $record);
        } else {
            $newrecord = (object) $conditions;
            $newrecord->userid = $USER->id;
            $newrecord->status = $params['status'];
            $newrecord->timecreated = time();
            $newrecord->timemodified = time();
            $DB->insert_record('block_teacher_checklist', $newrecord);
        }

        return ['success' => true];
    }

    /**
     * Rejects a type, subtype, document ID and status combination that the interface never sends.
     *
     * Manual items are identified by their record ID only. Automatic items can be restored or ignored, never
     * marked as done. The only configuration row is the automatic-scan switch of the course.
     *
     * @param string $type Item type.
     * @param string $subtype Item subtype.
     * @param int $docid Document ID.
     * @param int $status Requested status, already known to be 0, 1 or 2.
     * @throws \invalid_parameter_exception When the combination is not allowed.
     */
    private static function validate_item(string $type, string $subtype, int $docid, int $status): void {
        switch ($type) {
            case 'manual':
                $isvalid = true;
                break;
            case 'auto':
                $isvalid = in_array($subtype, scanner::AUTO_SUBTYPES, true) && $status !== 1;
                break;
            case 'config':
                $isvalid = $subtype === 'scan_enabled' && $docid === 0 && $status !== 2;
                break;
            default:
                $isvalid = false;
        }

        if (!$isvalid) {
            throw new \invalid_parameter_exception('Invalid combination of type, subtype, docid and status.');
        }
    }

    /**
     * Describes the return structure.
     *
     * @return external_single_structure
     */
    public static function toggle_item_status_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Status of the operation'),
        ]);
    }
}
