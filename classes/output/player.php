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

namespace qtype_mediatag\output;

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use qtype_mediatag\grading\config;
use qtype_mediatag\local\palette;
use qtype_mediatag\local\response_parser;

/**
 * The question as students see it: player, timeline and either the marking tools or the review tracks.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class player implements renderable, templatable {
    /** @var \qtype_mediatag_question The question. */
    private readonly \qtype_mediatag_question $question;

    /**
     * Constructor.
     *
     * @param \question_attempt $qa The attempt.
     * @param \question_display_options $options What may be shown.
     */
    public function __construct(
        /** @var \question_attempt The attempt. */
        private readonly \question_attempt $qa,
        /** @var \question_display_options What may be shown. */
        private readonly \question_display_options $options,
    ) {
        $this->question = $qa->get_question();
    }

    /**
     * DOM id of the player.
     *
     * @return string
     */
    public function get_id(): string {
        return $this->qa->get_qt_field_name('') . 'qmtag';
    }

    #[\Override]
    public function export_for_template(renderer_base $output): array {
        $response = $this->qa->get_last_qt_data();
        $markers = $this->question->parse_markers($response);
        $readonly = (bool)$this->options->readonly;
        $data = [
            'id' => $this->get_id(),
            'config' => js_config::for_attempt($this->qa),
            'readonly' => $readonly,
            'point' => $this->question->config->is_point_mode(),
            'usetags' => $this->question->uses_tags(),
            'usenotes' => $this->question->config->mode === config::MODE_RANGE_CRITIQUE,
            'requirenotes' => (bool)$this->question->requirenotes,
            'maxnotelength' => response_parser::MAXNOTELENGTH,
            'tags' => array_values(array_map(
                [$this, 'export_tag_choice'],
                $this->question->uses_tags() ? $this->question->tags : []
            )),
            'markersname' => $this->qa->get_qt_field_name('markers'),
            'markers' => response_parser::encode($markers),
            'playsname' => $this->qa->get_qt_field_name('plays'),
            'plays' => max(0, (int)($response['plays'] ?? 0)),
        ] + $this->export_media();
        if ($readonly) {
            $data['review'] = (new review_tracks($this->question, $response, $this->options))->export_for_template($output);
        }
        return $data;
    }

    /**
     * The media element and its controls.
     *
     * @return array
     */
    private function export_media(): array {
        $media = $this->question->get_media_file();
        $captions = $this->question->shows_captions() ? $this->question->get_captions_file() : null;
        $limited = !$this->qa->get_state()->is_finished();
        return [
            'isvideo' => $this->question->mediatype === 'video',
            'src' => $media ? $this->question->get_file_url($this->qa, $media)->out(false) : '',
            'captionssrc' => $captions ? $this->question->get_file_url($this->qa, $captions)->out(false) : '',
            'showcaptionsbutton' => $captions && $this->question->mediatype === 'video',
            'showtranscript' => $captions && $this->question->showtranscript,
            'showspeed' => !($limited && $this->question->lockspeed),
            'showplays' => $limited && $this->question->maxplays > 0,
            'lang' => get_string('iso6391', 'langconfig'),
        ];
    }

    /**
     * A tag for the choice buttons and menus.
     *
     * @param \stdClass $tag The tag.
     * @return array
     */
    private function export_tag_choice(\stdClass $tag): array {
        return palette::export_tag($tag) + ['hotkey' => $tag->no <= 9 ? $tag->no : ''];
    }
}
