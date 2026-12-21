<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

declare(strict_types=1);

namespace qtype_mediatag\local;

use core\context;
use qtype_mediatag\event\preset_created;
use qtype_mediatag\event\preset_deleted;
use qtype_mediatag\event\preset_updated;

/**
 * Reusable tag sets ("tag rubrics") stored for the whole site or for a course category.
 *
 * Presets are templates: applying one copies its tags into the question, so later changes to a
 * preset never alter existing questions or attempts.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class preset_manager {
    /** @var string Table name. */
    public const TABLE = 'qtype_mediatag_presets';

    /** @var string Capability needed to create, change and delete presets. */
    public const CAPABILITY = 'qtype/mediatag:managepresets';

    /** @var int Longest preset name. */
    public const MAXNAMELENGTH = 255;

    /** @var int Largest number of presets listed per context. */
    public const MAXPERCONTEXT = 200;

    /**
     * Course category context that holds presets for questions in a context.
     *
     * @param context $context Question bank, module, course or category context.
     * @return context|null Category context, or null when the context is not inside a course category.
     */
    public static function category_context_for(context $context): ?context {
        if ((int)$context->contextlevel === CONTEXT_COURSECAT) {
            return $context;
        }
        $coursecontext = $context->get_course_context(false);
        if (!$coursecontext) {
            return null;
        }
        $parent = $coursecontext->get_parent_context();
        return ($parent && (int)$parent->contextlevel === CONTEXT_COURSECAT) ? $parent : null;
    }

    /**
     * Contexts whose presets are offered in a context: the site and every category above it.
     *
     * @param context $context Question bank, module, course or category context.
     * @return context[] Contexts from the site down to the nearest category.
     */
    public static function contexts_for(context $context): array {
        $contexts = [\core\context\system::instance()];
        $category = self::category_context_for($context);
        if ($category) {
            foreach ($category->get_parent_contexts(true) as $parent) {
                if ((int)$parent->contextlevel === CONTEXT_COURSECAT) {
                    $contexts[] = $parent;
                }
            }
        }
        // Site first, then categories from the top down.
        usort($contexts, fn(context $a, context $b): int => (int)$a->depth <=> (int)$b->depth);
        return $contexts;
    }

    /**
     * Contexts offered in a context where the current user may store presets.
     *
     * @param context $context Question bank, module, course or category context.
     * @return context[] Contexts keyed by id.
     */
    public static function manageable_contexts_for(context $context): array {
        $contexts = [];
        foreach (self::contexts_for($context) as $candidate) {
            if (has_capability(self::CAPABILITY, $candidate)) {
                $contexts[(int)$candidate->id] = $candidate;
            }
        }
        return $contexts;
    }

    /**
     * Presets offered when editing a question in a context.
     *
     * @param context $context Question bank, module, course or category context.
     * @return \stdClass[] Presets keyed by id, with decoded tags and their context.
     */
    public static function available_for(context $context): array {
        $presets = [];
        foreach (self::contexts_for($context) as $presetcontext) {
            foreach (self::list_for_context($presetcontext) as $preset) {
                $presets[$preset->id] = $preset;
            }
        }
        return $presets;
    }

    /**
     * Presets stored in one context, cached.
     *
     * @param context $context System or category context.
     * @return \stdClass[] Presets keyed by id, sorted by name.
     */
    public static function list_for_context(context $context): array {
        global $DB;
        $cache = \cache::make('qtype_mediatag', 'presets');
        $records = $cache->get((int)$context->id);
        if ($records === false) {
            $records = array_values($DB->get_records(
                self::TABLE,
                ['contextid' => $context->id],
                'name ASC, id ASC',
                'id, contextid, name, tags, usermodified, timecreated, timemodified',
                0,
                self::MAXPERCONTEXT
            ));
            $cache->set((int)$context->id, $records);
        }
        $presets = [];
        foreach ($records as $record) {
            $preset = self::decode($record);
            $preset->context = $context;
            $presets[$preset->id] = $preset;
        }
        return $presets;
    }

    /**
     * Load one preset.
     *
     * @param int $id Preset id.
     * @return \stdClass Preset with decoded tags and its context.
     */
    public static function get(int $id): \stdClass {
        global $DB;
        $preset = self::decode($DB->get_record(self::TABLE, ['id' => $id], '*', MUST_EXIST));
        $preset->context = context::instance_by_id($preset->contextid);
        return $preset;
    }

    /**
     * Create a preset.
     *
     * @param context $context System or category context.
     * @param string $name Name.
     * @param array $tags Tags with label, colorhex and icon, as objects or arrays.
     * @return int New id.
     */
    public static function create(context $context, string $name, array $tags): int {
        global $DB;
        self::require_preset_context($context);
        $now = time();
        $record = (object)[
            'contextid' => (int)$context->id,
            'name' => self::clean_name($name),
            'tags' => self::encode_tags($tags),
            'usermodified' => actor::id(),
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $record->id = (int)$DB->insert_record(self::TABLE, $record);
        self::purge($context);
        preset_created::create_from_preset($record, $context)->trigger();
        return $record->id;
    }

    /**
     * Update a preset.
     *
     * @param int $id Preset id.
     * @param string $name Name.
     * @param array $tags Tags with label, colorhex and icon, as objects or arrays.
     */
    public static function update(int $id, string $name, array $tags): void {
        global $DB;
        $record = $DB->get_record(self::TABLE, ['id' => $id], '*', MUST_EXIST);
        $record->name = self::clean_name($name);
        $record->tags = self::encode_tags($tags);
        $record->usermodified = actor::id();
        $record->timemodified = time();
        $DB->update_record(self::TABLE, $record);
        $context = context::instance_by_id((int)$record->contextid);
        self::purge($context);
        preset_updated::create_from_preset($record, $context)->trigger();
    }

    /**
     * Delete a preset.
     *
     * @param int $id Preset id.
     */
    public static function delete(int $id): void {
        global $DB;
        $record = $DB->get_record(self::TABLE, ['id' => $id], '*', MUST_EXIST);
        $DB->delete_records(self::TABLE, ['id' => $id]);
        $context = context::instance_by_id((int)$record->contextid);
        self::purge($context);
        preset_deleted::create_from_preset($record, $context)->trigger();
    }

    /**
     * Remove every preset of a context that no longer exists, for example a deleted category.
     *
     * No events are triggered: the context they would belong to is already gone.
     *
     * @param int $contextid Context id.
     * @return int Number of presets removed.
     */
    public static function delete_for_deleted_context(int $contextid): int {
        global $DB;
        $count = $DB->count_records(self::TABLE, ['contextid' => $contextid]);
        if ($count) {
            $DB->delete_records(self::TABLE, ['contextid' => $contextid]);
            \cache::make('qtype_mediatag', 'presets')->delete($contextid);
        }
        return $count;
    }

    /**
     * Tags in editing form data, in order, skipping empty rows.
     *
     * @param \stdClass $data Form data with taglabel, tagcolour and tagicon arrays.
     * @return \stdClass[]
     */
    public static function tags_from_form(\stdClass $data): array {
        $tags = [];
        foreach ($data->taglabel ?? [] as $row => $label) {
            $label = trim((string)$label);
            if ($label === '') {
                continue;
            }
            $tags[] = (object)[
                'label' => $label,
                'colorhex' => (string)($data->tagcolour[$row] ?? ''),
                'icon' => (string)($data->tagicon[$row] ?? ''),
            ];
        }
        return $tags;
    }

    /**
     * Clean and encode tags for storage.
     *
     * @param array $tags Tags with label, colorhex and icon, as objects or arrays.
     * @return string JSON.
     */
    public static function encode_tags(array $tags): string {
        $clean = [];
        foreach ($tags as $tag) {
            $tag = (object)$tag;
            $label = \core_text::substr(trim(clean_param((string)($tag->label ?? ''), PARAM_TEXT)), 0, 255);
            if ($label === '' || count($clean) >= palette::MAXTAGS) {
                continue;
            }
            $tagno = count($clean) + 1;
            $clean[] = [
                'label' => $label,
                'colorhex' => palette::clean_colour((string)($tag->colorhex ?? ''), $tagno),
                'icon' => palette::clean_icon((string)($tag->icon ?? ''), $tagno),
            ];
        }
        if (!$clean) {
            throw new \invalid_parameter_exception('A tag preset needs at least one tag');
        }
        return json_encode($clean, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Presets live only in the system context or in course categories.
     *
     * @param context $context Context.
     * @throws \coding_exception When the context cannot hold presets.
     */
    public static function require_preset_context(context $context): void {
        $level = (int)$context->contextlevel;
        if ($level !== CONTEXT_SYSTEM && $level !== CONTEXT_COURSECAT) {
            throw new \coding_exception('Tag presets can only be stored for the site or a course category.');
        }
    }

    /**
     * Name of the place a preset belongs to, for lists and menus.
     *
     * @param context $context System or category context.
     * @param bool $escape False when the output is escaped later, as in option group labels.
     * @return string
     */
    public static function context_name(context $context, bool $escape = true): string {
        return (int)$context->contextlevel === CONTEXT_SYSTEM
            ? get_string('presetsite', 'qtype_mediatag')
            : $context->get_context_name(false, true, $escape);
    }

    /**
     * Forget the cached presets of a context.
     *
     * @param context $context System or category context.
     */
    private static function purge(context $context): void {
        \cache::make('qtype_mediatag', 'presets')->delete((int)$context->id);
    }

    /**
     * Decode a stored record.
     *
     * @param \stdClass $record Database record.
     * @return \stdClass Copy with integer ids and decoded tags.
     */
    private static function decode(\stdClass $record): \stdClass {
        $preset = clone($record);
        $preset->id = (int)$preset->id;
        $preset->contextid = (int)$preset->contextid;
        $preset->usermodified = (int)($preset->usermodified ?? 0);
        $decoded = json_decode((string)$record->tags, true);
        $preset->tags = [];
        foreach (is_array($decoded) ? $decoded : [] as $tag) {
            if (!is_array($tag) || !isset($tag['label']) || count($preset->tags) >= palette::MAXTAGS) {
                continue;
            }
            $tagno = count($preset->tags) + 1;
            $preset->tags[] = (object)[
                'label' => (string)$tag['label'],
                'colorhex' => palette::clean_colour((string)($tag['colorhex'] ?? ''), $tagno),
                'icon' => palette::clean_icon((string)($tag['icon'] ?? ''), $tagno),
            ];
        }
        return $preset;
    }

    /**
     * Clean a preset name.
     *
     * @param string $name Name.
     * @return string
     * @throws \invalid_parameter_exception When the name is empty.
     */
    private static function clean_name(string $name): string {
        $name = \core_text::substr(trim(clean_param($name, PARAM_TEXT)), 0, self::MAXNAMELENGTH);
        if ($name === '') {
            throw new \invalid_parameter_exception('Preset name must not be empty');
        }
        return $name;
    }
}
