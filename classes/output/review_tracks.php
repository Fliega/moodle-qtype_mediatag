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
use qtype_mediatag\grading\marker;
use qtype_mediatag\grading\marker_outcome;
use qtype_mediatag\grading\result;
use qtype_mediatag\grading\span;
use qtype_mediatag\local\palette;
use qtype_mediatag\local\plain_text;
use qtype_mediatag\local\timeutil;

/**
 * Read-only comparison of the student's markers with the answer key.
 *
 * What is included follows the review options: outcomes need "whether correct", event feedback
 * needs "specific feedback" and the answer key needs "right answer".
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class review_tracks implements renderable, templatable {
    /** @var result Grading details of the response. */
    private readonly result $result;

    /**
     * Constructor.
     *
     * @param \qtype_mediatag_question $question The question.
     * @param array $response The response.
     * @param \question_display_options $options What may be shown.
     */
    public function __construct(
        /** @var \qtype_mediatag_question The question. */
        private readonly \qtype_mediatag_question $question,
        array $response,
        /** @var \question_display_options What may be shown. */
        private readonly \question_display_options $options,
    ) {
        $this->result = $question->grade_details($response);
    }

    #[\Override]
    public function export_for_template(renderer_base $output): array {
        $markers = $this->export_markers();
        $key = $this->options->rightanswer ? $this->export_key() : null;
        return [
            'hasmarkers' => !empty($markers['items']),
            'markers' => $markers,
            'usetags' => $this->question->uses_tags(),
            'usenotes' => (bool)array_filter($markers['items'], fn(array $item): bool => $item['note'] !== ''),
            'showoutcome' => (bool)$this->options->correctness,
            'showfeedback' => (bool)array_filter($markers['items'], fn(array $item): bool => $item['feedback'] !== ''),
            'haskey' => $key !== null,
            'key' => $key,
        ];
    }

    /**
     * The student's track.
     *
     * @return array Rows and items.
     */
    private function export_markers(): array {
        $items = [];
        foreach ($this->result->markers as $no => $outcome) {
            $marker = $outcome->marker;
            $items[$no] = $this->export_times($marker->start, $marker->end, $marker->tag) + [
                'no' => $no,
                'note' => $marker->note,
                'status' => $this->options->correctness ? $this->export_status($outcome) : null,
                'feedback' => $this->options->feedback ? $this->marker_feedback($outcome) : '',
                'label' => $this->marker_label($marker, $outcome),
            ];
        }
        return $this->place($items);
    }

    /**
     * The answer key track: targets and distractors in time order.
     *
     * @return array Rows and items.
     */
    private function export_key(): array {
        $spans = $this->question->targets + $this->question->distractors;
        uasort($spans, fn(span $a, span $b): int => [$a->start, $a->end] <=> [$b->start, $b->end]);
        $items = [];
        $no = 0;
        foreach ($spans as $span) {
            $no++;
            $type = get_string('spantype_' . $span->type, 'qtype_mediatag');
            $items[$no] = $this->export_times($span->start, $span->end, $span->tag) + [
                'no' => $no,
                'type' => $type,
                'isdistractor' => !$span->is_target(),
                'found' => $span->is_target() && $this->options->correctness ? $this->found_text($span) : '',
                'feedback' => $this->plain($span->feedback),
                'label' => get_string('reviewplaykey', 'qtype_mediatag', (object)[
                    'type' => $type,
                    'event' => $this->question->describe_span($span),
                ]),
            ];
        }
        return $this->place($items);
    }

    /**
     * Times and tag shared by both tracks.
     *
     * @param float $start Start in seconds.
     * @param float $end End in seconds.
     * @param int $tagno Tag number or 0.
     * @return array
     */
    private function export_times(float $start, float $end, int $tagno): array {
        $tag = $this->question->uses_tags() ? ($this->question->tags[$tagno] ?? null) : null;
        return [
            'start' => $start,
            'end' => $end,
            'ispoint' => $end <= $start,
            'time' => $end <= $start ? timeutil::format($start) : get_string('jsrange', 'qtype_mediatag', (object)[
                'start' => timeutil::format($start),
                'end' => timeutil::format($end),
            ]),
            'tag' => $tag ? palette::export_tag($tag) : null,
        ];
    }

    /**
     * Status class, symbol and text of a marker.
     *
     * @param marker_outcome $outcome The outcome.
     * @return array{class: string, symbol: string, text: string}
     */
    private function export_status(marker_outcome $outcome): array {
        if ($outcome->status === marker_outcome::STATUS_CORRECT) {
            return ['class' => 'correct', 'symbol' => '✓', 'text' => get_string('outcomecorrect', 'qtype_mediatag')];
        }
        if ($outcome->status === marker_outcome::STATUS_PARTIAL) {
            $text = $outcome->tagok
                ? get_string('outcomepartial', 'qtype_mediatag', format_float($outcome->score * 100, 0))
                : get_string('outcomewrongtag', 'qtype_mediatag');
            return ['class' => 'partial', 'symbol' => '~', 'text' => $text];
        }
        $string = $outcome->distractor ? 'outcomedistractor' : 'outcomenoevent';
        return ['class' => 'incorrect', 'symbol' => '✗', 'text' => get_string($string, 'qtype_mediatag')];
    }

    /**
     * Teacher feedback for the event a marker hit.
     *
     * @param marker_outcome $outcome The outcome.
     * @return string Plain text.
     */
    private function marker_feedback(marker_outcome $outcome): string {
        $span = $outcome->target ?? $outcome->distractor;
        return $span ? $this->plain($span->feedback) : '';
    }

    /**
     * Accessible name of a marker on the track.
     *
     * @param marker $marker The marker.
     * @param marker_outcome $outcome Its outcome.
     * @return string
     */
    private function marker_label(marker $marker, marker_outcome $outcome): string {
        $a = (object)['no' => $marker->no, 'marker' => $this->question->describe_marker($marker)];
        if (!$this->options->correctness) {
            return get_string('reviewplaymarker', 'qtype_mediatag', $a);
        }
        $a->outcome = $this->export_status($outcome)['text'];
        return get_string('reviewplaymarkeroutcome', 'qtype_mediatag', $a);
    }

    /**
     * Which marker found a target.
     *
     * @param span $target The target.
     * @return string
     */
    private function found_text(span $target): string {
        $outcome = $this->result->targets[$target->no];
        return $outcome->is_matched() ? get_string('reviewfoundby', 'qtype_mediatag', $outcome->markerno)
            : get_string('reviewmissed', 'qtype_mediatag');
    }

    /**
     * Add track positions to items.
     *
     * @param array $items Items with start and end.
     * @return array{rows: int, items: array}
     */
    private function place(array $items): array {
        $layout = track_layout::place(
            array_map(fn(array $item): array => [$item['start'], $item['end']], $items),
            (float)$this->question->mediaduration
        );
        foreach ($items as $key => $item) {
            $items[$key] = $item + $layout['items'][$key];
        }
        return ['rows' => $layout['rows'], 'items' => array_values($items)];
    }

    /**
     * Filtered plain text; the templates escape it.
     *
     * @param string $text Text.
     * @return string
     */
    private function plain(string $text): string {
        return plain_text::format($text);
    }
}
