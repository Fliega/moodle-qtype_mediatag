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

/**
 * Question definition class for the media timestamp annotation question type.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_mediatag\grading\config;
use qtype_mediatag\grading\grader_factory;
use qtype_mediatag\grading\hybrid_grader;
use qtype_mediatag\grading\marker;
use qtype_mediatag\grading\marker_outcome;
use qtype_mediatag\grading\result;
use qtype_mediatag\grading\span;
use qtype_mediatag\local\response_parser;
use qtype_mediatag\local\timeutil;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/questionbase.php');
require_once($CFG->libdir . '/questionlib.php');

/**
 * A media timestamp annotation question.
 *
 * The response has two variables: markers (JSON list of {start, end, tag, note}) and plays
 * (number of plays used, for the play limit).
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_mediatag_question extends question_graded_automatically {
    /** @var string 'audio' or 'video'. */
    public $mediatype = 'audio';

    /** @var string Interaction mode. */
    public $interactionmode = config::MODE_RANGE_TAG;

    /** @var string Grading method. */
    public $gradingmethod = config::METHOD_TIOU;

    /** @var float Media length in seconds. */
    public $mediaduration = 0.0;

    /** @var int Play limit, 0 for none. */
    public $maxplays = 0;

    /** @var bool Keep playback at normal speed. */
    public $lockspeed = false;

    /** @var bool Prevent seeking past the furthest point heard during the first play. */
    public $noseekahead = false;

    /** @var bool Draw the waveform. */
    public $showwaveform = true;

    /** @var bool Show the interactive transcript. */
    public $showtranscript = true;

    /** @var int Largest number of markers. */
    public $maxmarkers = 20;

    /** @var bool Require an observation on every marker (critique mode). */
    public $requirenotes = false;

    /** @var float Share of the mark for placement and tags with hybrid grading. */
    public $autoweight = 0.7;

    /** @var string|null Precomputed waveform peaks (JSON). */
    public $waveform = null;

    /** @var bool Show the number of identified events in feedback. */
    public $shownumcorrect = false;

    /** @var bool True when the options record was missing and defaults are used. */
    public $optionsmissing = false;

    /** @var stdClass[] Tags keyed by tag number: no, label, colour, icon. */
    public $tags = [];

    /** @var span[] Targets keyed by span number. */
    public $targets = [];

    /** @var span[] Distractors keyed by span number. */
    public $distractors = [];

    /** @var config Grading parameters. */
    public $config;

    /** @var string Combined feedback for correct responses. */
    public $correctfeedback = '';

    /** @var int Format of the correct feedback. */
    public $correctfeedbackformat = FORMAT_HTML;

    /** @var string Combined feedback for partially correct responses. */
    public $partiallycorrectfeedback = '';

    /** @var int Format of the partially correct feedback. */
    public $partiallycorrectfeedbackformat = FORMAT_HTML;

    /** @var string Combined feedback for incorrect responses. */
    public $incorrectfeedback = '';

    /** @var int Format of the incorrect feedback. */
    public $incorrectfeedbackformat = FORMAT_HTML;

    /** @var array<string, result> Grading results cached per canonical response. */
    private array $resultcache = [];

    #[\Override]
    public function make_behaviour(question_attempt $qa, $preferredbehaviour) {
        if ($this->is_hybrid()) {
            // The written observations need a teacher; the automatic part is shown as a suggestion.
            return question_engine::make_behaviour('manualgraded', $qa, $preferredbehaviour);
        }
        return parent::make_behaviour($qa, $preferredbehaviour);
    }

    /**
     * Whether the question uses the hybrid automatic plus manual strategy.
     *
     * @return bool
     */
    public function is_hybrid(): bool {
        return $this->config->mode === config::MODE_RANGE_CRITIQUE && $this->config->method === config::METHOD_HYBRID;
    }

    /**
     * Whether students choose tags.
     *
     * @return bool
     */
    public function uses_tags(): bool {
        return config::mode_uses_tags($this->config->mode) && !empty($this->tags);
    }

    #[\Override]
    public function get_expected_data() {
        return ['markers' => PARAM_RAW, 'plays' => PARAM_INT];
    }

    /**
     * Parse the markers of a response.
     *
     * @param array $response Response data.
     * @return marker[]
     */
    public function parse_markers(array $response): array {
        $parser = new response_parser(
            $this->config->mode,
            array_keys($this->tags),
            (int)$this->maxmarkers,
            (float)$this->mediaduration
        );
        return $parser->parse(isset($response['markers']) ? (string)$response['markers'] : null);
    }

    #[\Override]
    public function get_correct_response() {
        $markers = [];
        $no = 0;
        foreach ($this->targets as $target) {
            $no++;
            $markers[$no] = new marker($no, $target->start, $target->end, $this->uses_tags() ? $target->tag : 0);
        }
        return $markers ? ['markers' => response_parser::encode($markers)] : [];
    }

    #[\Override]
    public function summarise_response(array $response) {
        $markers = $this->parse_markers($response);
        if (!$markers) {
            // The history of the attempt prints an unfilled placeholder when a saved step has no summary at all.
            return $response ? '' : null;
        }
        $parts = [];
        foreach ($markers as $marker) {
            $parts[] = $this->describe_marker($marker, true);
        }
        return implode('; ', $parts);
    }

    /**
     * Plain-text description of a marker, for summaries and screen readers.
     *
     * @param marker $marker The marker.
     * @param bool $withnote Include a shortened note.
     * @return string
     */
    public function describe_marker(marker $marker, bool $withnote = false): string {
        $text = $this->config->is_point_mode() ? timeutil::format($marker->start)
            : timeutil::format($marker->start) . '–' . timeutil::format($marker->end);
        if ($marker->tag && isset($this->tags[$marker->tag])) {
            $text .= ' ' . get_string('summarytag', 'qtype_mediatag', $this->tags[$marker->tag]->label);
        }
        if ($withnote && $marker->note !== '') {
            $short = \core_text::strlen($marker->note) > 80 ? \core_text::substr($marker->note, 0, 77) . '...' : $marker->note;
            $text .= ' ' . get_string('summarynote', 'qtype_mediatag', $short);
        }
        return $text;
    }

    /**
     * Plain-text description of a target or distractor.
     *
     * @param span $span The span.
     * @return string
     */
    public function describe_span(span $span): string {
        $text = $span->length() <= 0.0 ? timeutil::format($span->start)
            : timeutil::format($span->start) . '–' . timeutil::format($span->end);
        if ($this->uses_tags() && $span->tag && isset($this->tags[$span->tag])) {
            $text .= ' ' . get_string('summarytag', 'qtype_mediatag', $this->tags[$span->tag]->label);
        }
        return $text;
    }

    #[\Override]
    public function is_complete_response(array $response) {
        $markers = $this->parse_markers($response);
        if (!$markers) {
            return false;
        }
        foreach ($markers as $marker) {
            if ($this->uses_tags() && config::mode_requires_tags($this->config->mode) && !$marker->tag) {
                return false;
            }
            if ($this->requirenotes && $marker->note === '') {
                return false;
            }
        }
        return true;
    }

    #[\Override]
    public function is_gradable_response(array $response) {
        return (bool)$this->parse_markers($response);
    }

    #[\Override]
    public function get_validation_error(array $response) {
        $markers = $this->parse_markers($response);
        if (!$markers) {
            return get_string('errornomarkers', 'qtype_mediatag');
        }
        foreach ($markers as $marker) {
            if ($this->uses_tags() && config::mode_requires_tags($this->config->mode) && !$marker->tag) {
                return get_string('errormissingtag', 'qtype_mediatag', $this->describe_marker($marker));
            }
            if ($this->requirenotes && $marker->note === '') {
                return get_string('errormissingnote', 'qtype_mediatag', $this->describe_marker($marker));
            }
        }
        return '';
    }

    #[\Override]
    public function validate_can_regrade_with_other_version(question_definition $otherversion): ?string {
        $message = parent::validate_can_regrade_with_other_version($otherversion);
        if ($message !== null) {
            return $message;
        }
        if ($this->config->mode !== $otherversion->config->mode) {
            return get_string('regradeissuemode', 'qtype_mediatag');
        }
        if ($this->uses_tags()) {
            // Markers hold the number of their tag, so a tag may be renamed or added, but not moved.
            $labels = array_map(fn($tag): string => $tag->label, $this->tags);
            foreach ($otherversion->tags as $number => $tag) {
                $found = array_search($tag->label, $labels, true);
                if ($found !== false && $found !== $number) {
                    return get_string('regradeissuetags', 'qtype_mediatag');
                }
            }
        }
        return null;
    }

    #[\Override]
    public function is_same_response(array $prevresponse, array $newresponse) {
        // Plays count as part of the response so the play limit survives page changes.
        return response_parser::encode($this->parse_markers($prevresponse))
                === response_parser::encode($this->parse_markers($newresponse))
            && (int)($prevresponse['plays'] ?? 0) === (int)($newresponse['plays'] ?? 0);
    }

    /**
     * Grade a response in detail.
     *
     * @param array $response Response data.
     * @return result
     */
    public function grade_details(array $response): result {
        $markers = $this->parse_markers($response);
        $key = response_parser::encode($markers);
        if (!isset($this->resultcache[$key])) {
            if (count($this->resultcache) > 20) {
                $this->resultcache = [];
            }
            $this->resultcache[$key] = grader_factory::create($this->config)->grade($this->targets, $this->distractors, $markers);
        }
        return $this->resultcache[$key];
    }

    /**
     * Mark suggested for the automatic part of a hybrid question, as a fraction of the question.
     *
     * @param array $response Response data.
     * @return float
     */
    public function get_hybrid_suggested_fraction(array $response): float {
        return hybrid_grader::suggested_fraction($this->grade_details($response), (float)$this->autoweight);
    }

    #[\Override]
    public function grade_response(array $response) {
        $fraction = $this->is_hybrid()
            ? $this->get_hybrid_suggested_fraction($response)
            : $this->grade_details($response)->fraction;
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }

    #[\Override]
    public function get_num_parts_right(array $response) {
        return [$this->grade_details($response)->count_identified(), count($this->targets)];
    }

    #[\Override]
    public function clear_wrong_from_response(array $response) {
        $result = $this->grade_details($response);
        $keep = [];
        foreach ($result->markers as $outcome) {
            if ($outcome->status !== marker_outcome::STATUS_INCORRECT) {
                $keep[] = $outcome->marker;
            }
        }
        $response['markers'] = response_parser::encode($keep);
        return $response;
    }

    #[\Override]
    public function classify_response(array $response) {
        $result = $this->grade_details($response);
        $classified = [];
        foreach ($result->targets as $no => $outcome) {
            $label = get_string('targetlabel', 'qtype_mediatag', (object)[
                'no' => $no,
                'start' => timeutil::format($outcome->target->start),
                'end' => timeutil::format($outcome->target->end),
            ]);
            if (!$outcome->is_matched()) {
                $classified[$no] = new question_classified_response(
                    'missed',
                    get_string('classmissed', 'qtype_mediatag', $label),
                    0
                );
            } else if (!$outcome->tagok) {
                $classified[$no] = new question_classified_response(
                    'wrongtag',
                    get_string('classwrongtag', 'qtype_mediatag', $label),
                    $outcome->credit()
                );
            } else {
                $classified[$no] = new question_classified_response(
                    'identified',
                    get_string('classidentified', 'qtype_mediatag', $label),
                    $outcome->credit()
                );
            }
        }
        return $classified;
    }

    #[\Override]
    public function check_file_access($qa, $options, $component, $filearea, $args, $forcedownload) {
        if ($component === 'qtype_mediatag' && $filearea === 'captions' && !$this->shows_captions()) {
            return false;
        }
        if ($component === 'qtype_mediatag' && ($filearea === 'media' || $filearea === 'captions')) {
            // The media is part of the question text: anyone who can see the question can play it.
            return (int)reset($args) === (int)$this->id;
        }
        if ($component === 'question' && in_array($filearea, $this->get_combined_feedback_file_areas(), true)) {
            return $this->check_combined_feedback_file_access($qa, $options, $filearea, $args);
        }
        if ($component === 'question' && $filearea === 'hint') {
            return $this->check_hint_file_access($qa, $options, $args);
        }
        return parent::check_file_access($qa, $options, $component, $filearea, $args, $forcedownload);
    }

    /**
     * Combined feedback file areas.
     *
     * @return string[]
     */
    protected function get_combined_feedback_file_areas(): array {
        return ['correctfeedback', 'partiallycorrectfeedback', 'incorrectfeedback'];
    }

    /**
     * Stored media file, if any.
     *
     * @return stored_file|null
     */
    public function get_media_file(): ?stored_file {
        return $this->get_area_file('media');
    }

    /**
     * Stored WebVTT captions file, if any.
     *
     * @return stored_file|null
     */
    public function get_captions_file(): ?stored_file {
        return $this->get_area_file('captions');
    }

    /**
     * Whether students may have the captions.
     *
     * A video shows them on the picture. An audio player does not, so there they only serve the transcript.
     *
     * @return bool
     */
    public function shows_captions(): bool {
        return $this->mediatype === 'video' || $this->showtranscript;
    }

    /**
     * First file of one of the question's own file areas.
     *
     * @param string $filearea 'media' or 'captions'.
     * @return stored_file|null
     */
    protected function get_area_file(string $filearea): ?stored_file {
        $files = get_file_storage()->get_area_files(
            $this->contextid,
            'qtype_mediatag',
            $filearea,
            $this->id,
            'itemid, filepath, filename',
            false
        );
        return $files ? reset($files) : null;
    }

    /**
     * Pluginfile URL of a question file for one attempt.
     *
     * @param question_attempt $qa The attempt.
     * @param stored_file $file The file.
     * @return moodle_url
     */
    public function get_file_url(question_attempt $qa, stored_file $file): moodle_url {
        return moodle_url::make_pluginfile_url(
            $file->get_contextid(),
            'qtype_mediatag',
            $file->get_filearea(),
            $qa->get_usage_id() . '/' . $qa->get_slot() . '/' . $file->get_itemid(),
            $file->get_filepath(),
            $file->get_filename()
        );
    }
}
