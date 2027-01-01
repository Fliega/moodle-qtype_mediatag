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
 * Editing form for the media timestamp annotation question type.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_mediatag\grading\config;
use qtype_mediatag\grading\span;
use qtype_mediatag\local\options_helper;
use qtype_mediatag\local\palette;
use qtype_mediatag\local\plain_text;
use qtype_mediatag\local\preset_manager;
use qtype_mediatag\local\timeutil;
use qtype_mediatag\output\js_config;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/edit_question_form.php');
require_once($CFG->dirroot . '/question/type/mediatag/questiontype.php');

/**
 * Editing form for media annotation questions.
 *
 * The form fields are the source of truth. The play-and-mark editor on top of them
 * (amd/src/author_mediatag.js) only reads and writes these fields, so the form also works
 * without JavaScript and every value is validated on the server.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_mediatag_edit_form extends question_edit_form {
    /** @var int Tag rows shown on a new question. */
    protected const TAG_ROWS = 4;

    /** @var int Span rows shown on a new question. */
    protected const SPAN_ROWS = 3;

    /** @var stdClass|false|null Preset chosen with "Apply preset", false when none, null before the first check. */
    protected $presettoapply = null;

    #[\Override]
    public function qtype() {
        return 'mediatag';
    }

    #[\Override]
    protected function definition_inner($mform) {
        $this->add_media_fields($mform);
        $this->add_playback_fields($mform);
        $this->add_grading_fields($mform);
        $this->add_mediatag_tag_fields($mform);
        $this->add_mediatag_span_fields($mform);
        $this->add_combined_feedback_fields(true);
        $this->add_interactive_settings(true, true);
    }

    /**
     * Media file, captions and media length.
     *
     * @param MoodleQuickForm $mform The form.
     */
    protected function add_media_fields(MoodleQuickForm $mform): void {
        $mform->addElement('header', 'mediaheader', get_string('mediaheader', 'qtype_mediatag'));
        $mform->setExpanded('mediaheader');

        $mform->addElement(
            'filepicker',
            'media',
            get_string('mediafile', 'qtype_mediatag'),
            null,
            qtype_mediatag::media_file_options()
        );
        $mform->addRule('media', null, 'required', null, 'client');
        $mform->addHelpButton('media', 'mediafile', 'qtype_mediatag');

        $mform->addElement(
            'filepicker',
            'captions',
            get_string('captionsfile', 'qtype_mediatag'),
            null,
            qtype_mediatag::captions_file_options()
        );
        $mform->addHelpButton('captions', 'captionsfile', 'qtype_mediatag');

        $mform->addElement('text', 'mediaduration', get_string('mediaduration', 'qtype_mediatag'), ['size' => 10]);
        $mform->setType('mediaduration', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('mediaduration', 'mediaduration', 'qtype_mediatag');

        $mform->addElement('hidden', 'waveform');
        $mform->setType('waveform', PARAM_RAW);
    }

    /**
     * Playback constraints.
     *
     * @param MoodleQuickForm $mform The form.
     */
    protected function add_playback_fields(MoodleQuickForm $mform): void {
        $mform->addElement('header', 'playbackheader', get_string('playbackheader', 'qtype_mediatag'));

        $plays = [0 => get_string('unlimited')];
        for ($i = 1; $i <= options_helper::MAXPLAYS_LIMIT; $i++) {
            $plays[$i] = $i;
        }
        $mform->addElement('select', 'maxplays', get_string('maxplays', 'qtype_mediatag'), $plays);
        $mform->addHelpButton('maxplays', 'maxplays', 'qtype_mediatag');

        $mform->addElement('advcheckbox', 'lockspeed', get_string('lockspeed', 'qtype_mediatag'));
        $mform->addHelpButton('lockspeed', 'lockspeed', 'qtype_mediatag');

        $mform->addElement('advcheckbox', 'noseekahead', get_string('noseekahead', 'qtype_mediatag'));
        $mform->addHelpButton('noseekahead', 'noseekahead', 'qtype_mediatag');

        $mform->addElement('advcheckbox', 'showwaveform', get_string('showwaveform', 'qtype_mediatag'));
        $mform->setDefault('showwaveform', 1);
        $mform->addHelpButton('showwaveform', 'showwaveform', 'qtype_mediatag');

        $mform->addElement('advcheckbox', 'showtranscript', get_string('showtranscript', 'qtype_mediatag'));
        $mform->setDefault('showtranscript', 1);
        $mform->addHelpButton('showtranscript', 'showtranscript', 'qtype_mediatag');
    }

    /**
     * Interaction mode and grading parameters.
     *
     * @param MoodleQuickForm $mform The form.
     */
    protected function add_grading_fields(MoodleQuickForm $mform): void {
        $mform->addElement('header', 'gradingheader', get_string('gradingheader', 'qtype_mediatag'));
        $mform->setExpanded('gradingheader');
        $defaults = options_helper::defaults();

        $modes = [];
        foreach (config::modes() as $mode) {
            $modes[$mode] = get_string('mode_' . $mode, 'qtype_mediatag');
        }
        $mform->addElement('select', 'interactionmode', get_string('interactionmode', 'qtype_mediatag'), $modes);
        $mform->setDefault('interactionmode', $this->get_default_value('interactionmode', $defaults['interactionmode']));
        $mform->addHelpButton('interactionmode', 'interactionmode', 'qtype_mediatag');

        $methods = [];
        foreach (config::methods() as $method) {
            $methods[$method] = get_string('method_' . $method, 'qtype_mediatag');
        }
        $mform->addElement('select', 'gradingmethod', get_string('gradingmethod', 'qtype_mediatag'), $methods);
        $mform->setDefault('gradingmethod', $this->get_default_value('gradingmethod', $defaults['gradingmethod']));
        $mform->addHelpButton('gradingmethod', 'gradingmethod', 'qtype_mediatag');

        $this->add_percent_field($mform, 'tiouthreshold', $this->get_default_value('tiouthreshold', $defaults['tiouthreshold']));
        $mform->hideIf('tiouthresholdpercent', 'interactionmode', 'eq', config::MODE_POINT);

        $mform->addElement('select', 'tiouscoring', get_string('tiouscoring', 'qtype_mediatag'), [
            config::SCORING_PROPORTIONAL => get_string('tiouscoring_proportional', 'qtype_mediatag'),
            config::SCORING_FULL => get_string('tiouscoring_full', 'qtype_mediatag'),
        ]);
        $mform->addHelpButton('tiouscoring', 'tiouscoring', 'qtype_mediatag');
        $mform->hideIf('tiouscoring', 'interactionmode', 'eq', config::MODE_POINT);

        foreach (['strictwindow', 'maxwindow'] as $field) {
            $mform->addElement('text', $field, get_string($field, 'qtype_mediatag'), ['size' => 6]);
            $mform->setType($field, PARAM_RAW_TRIMMED);
            $mform->setDefault($field, $defaults[$field]);
            $mform->addHelpButton($field, $field, 'qtype_mediatag');
            $mform->hideIf($field, 'interactionmode', 'neq', config::MODE_POINT);
        }

        $mform->addElement('text', 'kofnrequired', get_string('kofnrequired', 'qtype_mediatag'), ['size' => 4]);
        $mform->setType('kofnrequired', PARAM_INT);
        $mform->setDefault('kofnrequired', 0);
        $mform->addHelpButton('kofnrequired', 'kofnrequired', 'qtype_mediatag');
        $mform->hideIf('kofnrequired', 'gradingmethod', 'neq', config::METHOD_KOFN);

        $this->add_percent_field($mform, 'tagpartial', $this->get_default_value('tagpartial', $defaults['tagpartial']));
        $mform->hideIf('tagpartialpercent', 'interactionmode', 'eq', config::MODE_RANGE_NOTAGS);

        $this->add_percent_field($mform, 'fppenalty', $this->get_default_value('fppenalty', $defaults['fppenalty']));

        $this->add_percent_field($mform, 'autoweight', $defaults['autoweight']);
        $mform->hideIf('autoweightpercent', 'gradingmethod', 'neq', config::METHOD_HYBRID);

        $mform->addElement('text', 'maxmarkers', get_string('maxmarkers', 'qtype_mediatag'), ['size' => 4]);
        $mform->setType('maxmarkers', PARAM_INT);
        $mform->setDefault('maxmarkers', $this->get_default_value('maxmarkers', $defaults['maxmarkers']));
        $mform->addHelpButton('maxmarkers', 'maxmarkers', 'qtype_mediatag');

        $mform->addElement('advcheckbox', 'requirenotes', get_string('requirenotes', 'qtype_mediatag'));
        $mform->addHelpButton('requirenotes', 'requirenotes', 'qtype_mediatag');
        $mform->hideIf('requirenotes', 'interactionmode', 'neq', config::MODE_RANGE_CRITIQUE);
    }

    /**
     * Add a percentage field stored as a fraction.
     *
     * @param MoodleQuickForm $mform The form.
     * @param string $field Option name.
     * @param mixed $default Default fraction.
     */
    protected function add_percent_field(MoodleQuickForm $mform, string $field, $default): void {
        $name = $field . 'percent';
        $mform->addElement('text', $name, get_string($field, 'qtype_mediatag'), ['size' => 5]);
        $mform->setType($name, PARAM_RAW_TRIMMED);
        $mform->setDefault($name, format_float(round((float)$default * 100, 1), -1));
        $mform->addHelpButton($name, $field, 'qtype_mediatag');
    }

    /**
     * Tag rows.
     *
     * @param MoodleQuickForm $mform The form.
     */
    protected function add_mediatag_tag_fields(MoodleQuickForm $mform): void {
        $mform->addElement('header', 'tagsheader', get_string('tagsheader', 'qtype_mediatag'));
        $mform->addElement('static', 'tagsintro', '', get_string('tagsintro', 'qtype_mediatag'));
        $this->add_preset_picker($mform);

        $existing = count($this->question->options->tags ?? []);
        $rows = max(self::TAG_ROWS, $existing + 1);
        $rows = min(palette::MAXTAGS, $rows);

        $group = [
            $mform->createElement('text', 'taglabel', get_string('taglabel', 'qtype_mediatag'), ['size' => 24]),
            $mform->createElement('select', 'tagcolour', get_string('tagcolour', 'qtype_mediatag'), palette::colour_options()),
            $mform->createElement('select', 'tagicon', get_string('tagicon', 'qtype_mediatag'), palette::icon_options()),
        ];
        $repeated = [$mform->createElement('group', 'tagrow', get_string('tagno', 'qtype_mediatag', '{no}'), $group, ' ', false)];
        $options = [
            'taglabel' => ['type' => PARAM_RAW_TRIMMED],
            'tagcolour' => ['type' => PARAM_TEXT],
            'tagicon' => ['type' => PARAM_ALPHA],
        ];
        $count = $this->repeat_elements(
            $repeated,
            $rows,
            $options,
            'notags',
            'addtags',
            2,
            get_string('addmoretags', 'qtype_mediatag'),
            true
        );
        // The colour and shape selects sit inside groups, so set their defaults by name.
        for ($i = 0; $i < $count; $i++) {
            $mform->setDefault("tagcolour[$i]", palette::default_colour($i + 1));
            $mform->setDefault("tagicon[$i]", palette::default_icon($i + 1));
        }
        $this->add_save_preset_fields($mform);
    }

    /**
     * Menu of the tag presets offered here and a button that copies one into the tag rows.
     *
     * @param MoodleQuickForm $mform The form.
     */
    protected function add_preset_picker(MoodleQuickForm $mform): void {
        $choices = [];
        foreach (preset_manager::available_for($this->context) as $preset) {
            // The option group template escapes its label.
            $group = preset_manager::context_name($preset->context, false);
            $choices[$group][$preset->id] = s(plain_text::format($preset->name, ['context' => $preset->context]));
        }
        if (!$choices) {
            return;
        }
        $picker = [
            $mform->createElement(
                'selectgroups',
                'applypresetid',
                get_string('presetchoose', 'qtype_mediatag'),
                $choices,
                null,
                true
            ),
            $mform->createElement('submit', 'applypreset', get_string('presetapply', 'qtype_mediatag')),
        ];
        $mform->addGroup($picker, 'presetpicker', get_string('presetchoose', 'qtype_mediatag'), ' ', false);
        $mform->setType('applypresetid', PARAM_INT);
        $mform->registerNoSubmitButton('applypreset');
        $mform->addHelpButton('presetpicker', 'presetchoose', 'qtype_mediatag');
    }

    /**
     * Fields to store the tags of this question as a new preset.
     *
     * @param MoodleQuickForm $mform The form.
     */
    protected function add_save_preset_fields(MoodleQuickForm $mform): void {
        $contexts = [];
        foreach (preset_manager::manageable_contexts_for($this->context) as $id => $context) {
            $contexts[$id] = preset_manager::context_name($context);
        }
        if (!$contexts) {
            return;
        }
        $mform->addElement('text', 'savepresetname', get_string('presetsaveas', 'qtype_mediatag'), ['size' => 30]);
        $mform->setType('savepresetname', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('savepresetname', 'presetsaveas', 'qtype_mediatag');
        $mform->addElement('select', 'savepresetcontext', get_string('presetsavein', 'qtype_mediatag'), $contexts);
        $mform->setType('savepresetcontext', PARAM_INT);
        // Offer the nearest category first: it is usually where colleagues look.
        $mform->setDefault('savepresetcontext', array_key_last($contexts));
        $mform->hideIf('savepresetcontext', 'savepresetname', 'eq', '');
    }

    /**
     * Preset the teacher asked to apply, when it is offered in this context.
     *
     * @return stdClass|null
     */
    protected function preset_to_apply(): ?stdClass {
        if ($this->presettoapply === null) {
            $this->presettoapply = false;
            $id = (int)parent::optional_param('applypresetid', 0, PARAM_INT);
            if ($id && parent::optional_param('applypreset', '', PARAM_RAW) !== '') {
                $this->presettoapply = preset_manager::available_for($this->context)[$id] ?? false;
            }
        }
        return $this->presettoapply ?: null;
    }

    #[\Override]
    public function optional_param($name, $default, $type) {
        $value = parent::optional_param($name, $default, $type);
        // Show enough tag rows for the preset being applied.
        if ($name === 'notags' && ($preset = $this->preset_to_apply())) {
            $value = min(palette::MAXTAGS, max((int)$value, count($preset->tags)));
        }
        return $value;
    }

    #[\Override]
    public function definition_after_data() {
        parent::definition_after_data();
        $preset = $this->preset_to_apply();
        if (!$preset) {
            return;
        }
        $mform = $this->_form;
        $tags = array_values($preset->tags);
        $rows = (int)$mform->getElementValue('notags');
        for ($i = 0; $i < $rows; $i++) {
            if (!$mform->elementExists("tagrow[$i]")) {
                continue;
            }
            $tag = $tags[$i] ?? null;
            $values = [
                "taglabel[$i]" => $tag->label ?? '',
                "tagcolour[$i]" => $tag->colorhex ?? palette::default_colour($i + 1),
                "tagicon[$i]" => $tag->icon ?? palette::default_icon($i + 1),
            ];
            foreach ($mform->getElement("tagrow[$i]")->getElements() as $element) {
                if (array_key_exists($element->getName(), $values)) {
                    $element->setValue($values[$element->getName()]);
                }
            }
        }
    }

    /**
     * Target and distractor rows.
     *
     * @param MoodleQuickForm $mform The form.
     */
    protected function add_mediatag_span_fields(MoodleQuickForm $mform): void {
        $mform->addElement('header', 'spansheader', get_string('spansheader', 'qtype_mediatag'));
        $mform->setExpanded('spansheader');
        $this->add_editor($mform);
        $mform->addElement('static', 'spansintro', '', get_string('spansintro', 'qtype_mediatag'));

        $tagchoices = [0 => get_string('anytag', 'qtype_mediatag')];
        $labels = [];
        foreach ($this->question->options->tags ?? [] as $tag) {
            // Option texts are printed as HTML.
            $labels[(int)$tag->tagno] = s($tag->label);
        }
        for ($i = 1; $i <= palette::MAXTAGS; $i++) {
            $tagchoices[$i] = isset($labels[$i]) ? get_string('tagnolabel', 'qtype_mediatag', ['no' => $i, 'label' => $labels[$i]])
                : get_string('tagno', 'qtype_mediatag', $i);
        }

        $timing = [
            $mform->createElement('select', 'spantype', get_string('spantype', 'qtype_mediatag'), [
                span::TYPE_TARGET => get_string('spantype_target', 'qtype_mediatag'),
                span::TYPE_DISTRACTOR => get_string('spantype_distractor', 'qtype_mediatag'),
            ]),
            $mform->createElement(
                'text',
                'spanstart',
                get_string('spanstart', 'qtype_mediatag'),
                ['size' => 9, 'placeholder' => get_string('spanstart', 'qtype_mediatag')]
            ),
            $mform->createElement(
                'text',
                'spanend',
                get_string('spanend', 'qtype_mediatag'),
                ['size' => 9, 'placeholder' => get_string('spanend', 'qtype_mediatag')]
            ),
            $mform->createElement(
                'text',
                'spangrace',
                get_string('spangrace', 'qtype_mediatag'),
                ['size' => 4, 'placeholder' => get_string('spangrace', 'qtype_mediatag')]
            ),
        ];
        $scoring = [
            $mform->createElement('select', 'spantag', get_string('spantag', 'qtype_mediatag'), $tagchoices),
            $mform->createElement(
                'text',
                'spanweight',
                get_string('spanweight', 'qtype_mediatag'),
                ['size' => 4, 'placeholder' => get_string('spanweight', 'qtype_mediatag')]
            ),
        ];
        $repeated = [
            $mform->createElement('group', 'spantiming', get_string('spanno', 'qtype_mediatag', '{no}'), $timing, ' ', false),
            $mform->createElement('group', 'spanscoring', get_string('spanscoring', 'qtype_mediatag'), $scoring, ' ', false),
            $mform->createElement('text', 'spanfeedback', get_string('spanfeedback', 'qtype_mediatag'), ['size' => 60]),
        ];
        $options = [
            'spantype' => ['type' => PARAM_ALPHA],
            'spanstart' => ['type' => PARAM_RAW_TRIMMED],
            'spanend' => ['type' => PARAM_RAW_TRIMMED],
            'spangrace' => ['type' => PARAM_RAW_TRIMMED, 'default' => '0'],
            'spantag' => ['type' => PARAM_INT],
            'spanweight' => ['type' => PARAM_RAW_TRIMMED, 'default' => '1'],
            'spanfeedback' => ['type' => PARAM_RAW_TRIMMED],
            'spantiming' => ['helpbutton' => ['spantiming', 'qtype_mediatag']],
        ];
        $existing = count($this->question->options->spans ?? []);
        $rows = max(self::SPAN_ROWS, $existing + 1);
        $this->repeat_elements(
            $repeated,
            $rows,
            $options,
            'nospans',
            'addspans',
            3,
            get_string('addmorespans', 'qtype_mediatag'),
            true
        );
    }

    /**
     * Play-and-mark editor, shown once a recording has been chosen.
     *
     * @param MoodleQuickForm $mform The form.
     */
    protected function add_editor(MoodleQuickForm $mform): void {
        global $OUTPUT, $PAGE;
        $id = 'qmtag-editor';
        $maxmb = get_config('qtype_mediatag', 'waveformmaxmb');
        $mform->addElement('html', $OUTPUT->render_from_template('qtype_mediatag/author_editor', [
            'id' => $id,
            'config' => js_config::for_editor($maxmb === false ? 50.0 : (float)$maxmb),
            // The recording can be audio or video, and a video element plays both.
            'isvideo' => true,
            'showtranscript' => true,
            'showspeed' => true,
        ]));
        $PAGE->requires->js_call_amd('qtype_mediatag/author_mediatag', 'init', [$id]);
    }

    #[\Override]
    protected function data_preprocessing($question) {
        $question = parent::data_preprocessing($question);
        $question = $this->data_preprocessing_combined_feedback($question, true);
        $question = $this->data_preprocessing_hints($question, true, true);
        $this->data_preprocessing_files($question);
        if (empty($question->options) || !empty($question->options->missing)) {
            return $question;
        }
        $this->data_preprocessing_options($question);
        $this->data_preprocessing_tags($question);
        $this->data_preprocessing_spans($question);
        return $question;
    }

    /**
     * Copy the media and captions files into draft areas.
     *
     * @param stdClass $question Question data, changed in place.
     */
    protected function data_preprocessing_files(stdClass $question): void {
        $areas = [
            'media' => qtype_mediatag::media_file_options(),
            'captions' => qtype_mediatag::captions_file_options(),
        ];
        foreach ($areas as $area => $fileoptions) {
            $draftid = file_get_submitted_draft_itemid($area);
            file_prepare_draft_area(
                $draftid,
                $this->context->id,
                'qtype_mediatag',
                $area,
                !empty($question->id) ? (int)$question->id : null,
                $fileoptions
            );
            $question->$area = $draftid;
        }
    }

    /**
     * Copy the stored options into form fields; fractions become percentages.
     *
     * @param stdClass $question Question data, changed in place.
     */
    protected function data_preprocessing_options(stdClass $question): void {
        $options = $question->options;
        foreach (qtype_mediatag::OPTION_FIELDS as $field) {
            if (isset($options->$field)) {
                $question->$field = $options->$field;
            }
        }
        $question->mediaduration = format_float((float)$options->mediaduration, -1);
        foreach (['tiouthreshold', 'tagpartial', 'fppenalty', 'autoweight'] as $field) {
            $question->{$field . 'percent'} = format_float(round((float)$options->$field * 100, 1), -1);
        }
        foreach (['strictwindow', 'maxwindow'] as $field) {
            $question->$field = format_float((float)$options->$field, -1);
        }
    }

    /**
     * Copy the stored tags into the tag rows.
     *
     * @param stdClass $question Question data, changed in place.
     */
    protected function data_preprocessing_tags(stdClass $question): void {
        $i = 0;
        foreach ($question->options->tags as $tag) {
            $question->taglabel[$i] = $tag->label;
            $question->tagcolour[$i] = $tag->colorhex;
            $question->tagicon[$i] = $tag->icon;
            $i++;
        }
        $this->name_repeated_values($question, ['taglabel', 'tagcolour', 'tagicon']);
    }

    /**
     * Copy the stored spans into the span rows.
     *
     * @param stdClass $question Question data, changed in place.
     */
    protected function data_preprocessing_spans(stdClass $question): void {
        $point = $question->options->interactionmode === config::MODE_POINT;
        $i = 0;
        foreach ($question->options->spans as $record) {
            $start = (float)$record->startsec;
            $end = (float)$record->endsec;
            $question->spantype[$i] = $record->spantype;
            $question->spanstart[$i] = timeutil::format_exact($start);
            $question->spanend[$i] = ($point && $end === $start) ? '' : timeutil::format_exact($end);
            $question->spangrace[$i] = format_float((float)$record->gracebuffer, -1);
            $question->spantag[$i] = (int)$record->tagno;
            $question->spanweight[$i] = format_float((float)$record->weight, -1);
            $question->spanfeedback[$i] = $record->feedback;
            $i++;
        }
        $this->name_repeated_values($question, [
            'spantype', 'spanstart', 'spanend', 'spangrace', 'spantag', 'spanweight', 'spanfeedback',
        ]);
    }

    /**
     * Also give the values of repeated fields under their full names, such as spangrace[0].
     *
     * Defaults of repeated fields are stored under the full name and would otherwise win over the
     * list of stored values, so a saved grace or weight showed its default.
     *
     * @param stdClass $question Question data, changed in place.
     * @param string[] $fields Repeated field names.
     */
    protected function name_repeated_values(stdClass $question, array $fields): void {
        foreach ($fields as $field) {
            foreach ($question->$field ?? [] as $i => $value) {
                $question->{$field . '[' . $i . ']'} = $value;
            }
        }
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $errors += $this->validate_media($data);
        $errors += $this->validate_grading($data);
        $tagrows = $this->tag_rows($data);
        $errors += $this->validate_tags($data, $tagrows);
        $errors += $this->validate_spans($data, $tagrows);
        if (plain_text::clean(trim((string)($data['savepresetname'] ?? ''))) !== '' && !$tagrows) {
            $errors['savepresetname'] = get_string('errorpresetnotags', 'qtype_mediatag');
        }
        return $errors;
    }

    /**
     * Check the media file and its length.
     *
     * @param array $data Submitted data.
     * @return array Errors keyed by element name.
     */
    protected function validate_media(array $data): array {
        global $USER;
        $errors = [];
        $draftfiles = get_file_storage()->get_area_files(
            context_user::instance($USER->id)->id,
            'user',
            'draft',
            (int)($data['media'] ?? 0),
            'id',
            false
        );
        if (!$draftfiles) {
            $errors['media'] = get_string('errormedia', 'qtype_mediatag');
        }
        if ($this->duration($data) <= 0) {
            $errors['mediaduration'] = get_string('errorduration', 'qtype_mediatag');
        } else if ($this->duration($data) > options_helper::MAXSECONDS) {
            $errors['mediaduration'] = $this->too_large(options_helper::MAXSECONDS);
        }
        return $errors;
    }

    /**
     * Check the interaction mode, grading method and grading parameters.
     *
     * @param array $data Submitted data.
     * @return array Errors keyed by element name.
     */
    protected function validate_grading(array $data): array {
        $errors = [];
        $mode = $data['interactionmode'] ?? config::MODE_RANGE_TAG;
        $method = $data['gradingmethod'] ?? config::METHOD_TIOU;
        if (!in_array($method, config::methods_for_mode($mode), true)) {
            $errors['gradingmethod'] = get_string('errormethodmode', 'qtype_mediatag', (object)[
                'method' => get_string('method_' . $method, 'qtype_mediatag'),
                'mode' => get_string('mode_' . $mode, 'qtype_mediatag'),
            ]);
        }
        $ranges = ['tiouthreshold' => [1, 100], 'tagpartial' => [0, 100], 'fppenalty' => [0, 100], 'autoweight' => [0, 100]];
        foreach ($ranges as $field => [$min, $max]) {
            $value = str_replace(',', '.', trim((string)($data[$field . 'percent'] ?? '')));
            if (!is_numeric($value) || (float)$value < $min || (float)$value > $max) {
                $errors[$field . 'percent'] = get_string('errorpercent', 'qtype_mediatag', (object)['min' => $min, 'max' => $max]);
            }
        }
        if ($mode === config::MODE_POINT) {
            $errors += $this->validate_windows($data);
        }
        $maxmarkers = (int)($data['maxmarkers'] ?? 0);
        if ($maxmarkers < 1 || $maxmarkers > options_helper::MAXMARKERS_LIMIT) {
            $errors['maxmarkers'] = get_string('errormaxmarkers', 'qtype_mediatag', options_helper::MAXMARKERS_LIMIT);
        }
        return $errors;
    }

    /**
     * Check the proximity windows of point events.
     *
     * @param array $data Submitted data.
     * @return array Errors keyed by element name.
     */
    protected function validate_windows(array $data): array {
        $strict = str_replace(',', '.', trim((string)($data['strictwindow'] ?? '')));
        $max = str_replace(',', '.', trim((string)($data['maxwindow'] ?? '')));
        if (!is_numeric($strict) || (float)$strict < 0) {
            return ['strictwindow' => get_string('errornonnegative', 'qtype_mediatag')];
        }
        if (max((float)$strict, (float)$max) > options_helper::MAXVALUE) {
            $field = (float)$strict > options_helper::MAXVALUE ? 'strictwindow' : 'maxwindow';
            return [$field => $this->too_large(options_helper::MAXVALUE)];
        }
        if (!is_numeric($max) || (float)$max < (float)$strict) {
            return ['maxwindow' => get_string('errormaxwindow', 'qtype_mediatag')];
        }
        return [];
    }

    /**
     * Labelled tag rows.
     *
     * @param array $data Submitted data.
     * @return array Labels keyed by the 1-based row number.
     */
    protected function tag_rows(array $data): array {
        $rows = [];
        foreach ($data['taglabel'] ?? [] as $i => $label) {
            $label = trim(plain_text::clean((string)$label));
            if ($label !== '') {
                $rows[(int)$i + 1] = $label;
            }
        }
        return $rows;
    }

    /**
     * Check the tags: unique labels, at least one where the mode needs tags, and no more than the limit.
     *
     * @param array $data Submitted data.
     * @param array $tagrows Labels keyed by the 1-based row number.
     * @return array Errors keyed by element name.
     */
    protected function validate_tags(array $data, array $tagrows): array {
        $errors = [];
        $seen = [];
        foreach ($tagrows as $row => $label) {
            $key = core_text::strtolower($label);
            if (isset($seen[$key])) {
                $errors['tagrow[' . ($row - 1) . ']'] = get_string('errorduplicatetag', 'qtype_mediatag', s($label));
            }
            $seen[$key] = true;
        }
        if (config::mode_requires_tags($data['interactionmode'] ?? config::MODE_RANGE_TAG) && !$tagrows) {
            $errors['tagrow[0]'] = get_string('errornotags', 'qtype_mediatag');
        }
        if (count($tagrows) > palette::MAXTAGS) {
            $errors['tagrow[0]'] = get_string('errortoomanytags', 'qtype_mediatag', palette::MAXTAGS);
        }
        return $errors;
    }

    /**
     * Check every span row, that there is a target, and the K of N setting.
     *
     * @param array $data Submitted data.
     * @param array $tagrows Labels keyed by the 1-based row number.
     * @return array Errors keyed by element name.
     */
    protected function validate_spans(array $data, array $tagrows): array {
        $errors = [];
        $targets = 0;
        foreach (array_keys($data['spanstart'] ?? []) as $i) {
            if (trim((string)$data['spanstart'][$i]) === '' && trim((string)($data['spanend'][$i] ?? '')) === '') {
                continue;
            }
            $errors += $this->validate_span_timing($data, $i);
            $errors += $this->validate_span_scoring($data, $i, $tagrows);
            if (($data['spantype'][$i] ?? span::TYPE_TARGET) === span::TYPE_TARGET) {
                $targets++;
            }
        }
        if ($targets === 0) {
            $errors['spantiming[0]'] = get_string('errornotargets', 'qtype_mediatag');
        }
        if (($data['gradingmethod'] ?? '') === config::METHOD_KOFN) {
            $k = (int)($data['kofnrequired'] ?? 0);
            if ($k < 1 || $k > max(1, $targets)) {
                $errors['kofnrequired'] = get_string('errorkofn', 'qtype_mediatag', $targets);
            }
        }
        return $errors;
    }

    /**
     * Check the start, end and grace of one span row.
     *
     * @param array $data Submitted data.
     * @param int|string $i Row key.
     * @return array Errors keyed by element name.
     */
    protected function validate_span_timing(array $data, $i): array {
        $point = ($data['interactionmode'] ?? '') === config::MODE_POINT;
        $endvalue = trim((string)($data['spanend'][$i] ?? ''));
        $start = timeutil::parse((string)$data['spanstart'][$i]);
        $end = ($endvalue === '' && $point) ? $start : timeutil::parse($endvalue);
        $message = $this->span_time_error($start, $end, $point, $this->duration($data));
        $grace = str_replace(',', '.', trim((string)($data['spangrace'][$i] ?? '0')));
        if ($message === null && $grace !== '' && (!is_numeric($grace) || (float)$grace < 0)) {
            $message = get_string('errorgrace', 'qtype_mediatag');
        } else if ($message === null && (float)$grace > options_helper::MAXVALUE) {
            $message = $this->too_large(options_helper::MAXVALUE);
        }
        return $message === null ? [] : ["spantiming[$i]" => $message];
    }

    /**
     * Problem with the start and end of a span, if any.
     *
     * @param float|null $start Parsed start.
     * @param float|null $end Parsed end.
     * @param bool $point Whether the question uses point events.
     * @param float $duration Media length, 0 when unknown.
     * @return string|null Error message.
     */
    protected function span_time_error(?float $start, ?float $end, bool $point, float $duration): ?string {
        if ($start === null) {
            return get_string('errorstart', 'qtype_mediatag');
        }
        if ($end === null) {
            return get_string('errorend', 'qtype_mediatag');
        }
        if (!$point && $end <= $start) {
            return get_string('errorendbeforestart', 'qtype_mediatag');
        }
        if ($duration > 0 && max($start, $end) > $duration + 0.05) {
            return get_string('errorpastend', 'qtype_mediatag', timeutil::format($duration));
        }
        return null;
    }

    /**
     * Check the expected tag and the weight of one span row.
     *
     * @param array $data Submitted data.
     * @param int|string $i Row key.
     * @param array $tagrows Labels keyed by the 1-based row number.
     * @return array Errors keyed by element name.
     */
    protected function validate_span_scoring(array $data, $i, array $tagrows): array {
        $tag = (int)($data['spantag'][$i] ?? 0);
        if ($tag && config::mode_uses_tags($data['interactionmode'] ?? '') && !isset($tagrows[$tag])) {
            return ["spanscoring[$i]" => get_string('errorunknowntag', 'qtype_mediatag', $tag)];
        }
        $weight = str_replace(',', '.', trim((string)($data['spanweight'][$i] ?? '1')));
        $target = ($data['spantype'][$i] ?? span::TYPE_TARGET) === span::TYPE_TARGET;
        if ($target && (!is_numeric($weight) || (float)$weight <= 0)) {
            return ["spanscoring[$i]" => get_string('errorweight', 'qtype_mediatag')];
        }
        if ($target && (float)$weight > options_helper::MAXVALUE) {
            return ["spanscoring[$i]" => $this->too_large(options_helper::MAXVALUE)];
        }
        return [];
    }

    /**
     * Media length typed in the form.
     *
     * @param array $data Submitted data.
     * @return float Seconds, 0 when missing or invalid.
     */
    protected function duration(array $data): float {
        return options_helper::number($data['mediaduration'] ?? '');
    }

    /**
     * Message for a number that does not fit into its database column.
     *
     * @param float $max Largest number.
     * @return string
     */
    protected function too_large(float $max): string {
        return get_string('errortoolarge', 'qtype_mediatag', (string)(int)$max);
    }
}
