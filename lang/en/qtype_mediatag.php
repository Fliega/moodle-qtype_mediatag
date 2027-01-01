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
 * English strings for the media timestamp annotation question type.
 *
 * @package    qtype_mediatag
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['addmorespans'] = 'Blanks for {no} more events';
$string['addmoretags'] = 'Blanks for {no} more tags';
$string['anytag'] = 'Any tag';
$string['autoweight'] = 'Automatic share of the mark (%)';
$string['autoweight_help'] = 'With hybrid grading, the share of the question mark given for placing the markers and choosing the tags. The rest is for the written observations and is graded by the teacher.

For example, 70 means the automatic part is worth up to 70% of the mark; the teacher sees the suggested automatic mark in the manual grading screen and adds up to 30% for the observations.';
$string['backsecond'] = 'Back 1 second';
$string['backtenth'] = 'Back 0.1 seconds';
$string['cachedef_presets'] = 'Tag presets of a site or course category';
$string['captions'] = 'Captions';
$string['captionsfile'] = 'Captions (WebVTT)';
$string['captionsfile_help'] = 'Optional captions or transcript in WebVTT format (.vtt). Students see an interactive transcript next to the player: selecting a line moves the playhead to it. For video, the captions are also shown on the video.

Captions help students who are deaf or hard of hearing and make it quicker to find a moment in long recordings.';
$string['classidentified'] = '{$a}: identified';
$string['classmissed'] = '{$a}: missed';
$string['classwrongtag'] = '{$a}: found with the wrong tag';
$string['colourblack'] = 'Black';
$string['colourblue'] = 'Blue';
$string['colourgreen'] = 'Bluish green';
$string['colourorange'] = 'Orange';
$string['colourpurple'] = 'Reddish purple';
$string['coloursky'] = 'Sky blue';
$string['colourvermillion'] = 'Vermillion';
$string['colouryellow'] = 'Yellow';
$string['correctanswer'] = 'The events are at: {$a}';
$string['droppin'] = 'Drop a pin here';
$string['editorgotofields'] = 'Edit details';
$string['editorintro'] = 'Play the recording and mark the events while you listen, then drag the edges to fine-tune them. The editor fills in the event fields below.';
$string['editorremove'] = 'Remove event';
$string['emptypoint'] = 'No markers yet. Play the recording and drop a pin when an event happens.';
$string['emptyrange'] = 'No markers yet. Play the recording, set the start when an event begins and the end when it is over.';
$string['errordatamissing'] = 'The recording or the settings of this question are missing, so it cannot be answered. Ask your teacher to check the question.';
$string['errorduplicatetag'] = 'The tag "{$a}" is used more than once.';
$string['errorduration'] = 'Enter the length of the media in seconds. It is filled in automatically once the media has loaded in the editor.';
$string['errorend'] = 'Enter the end as MM:SS.d or as seconds.';
$string['errorendbeforestart'] = 'The end must come after the start.';
$string['errorgrace'] = 'The grace buffer must be zero or more seconds.';
$string['errorkofn'] = 'Enter a number between 1 and the number of targets ({$a}).';
$string['errormaxmarkers'] = 'Enter a number between 1 and {$a}.';
$string['errormaxwindow'] = 'The window after which a point earns nothing must be at least as long as the full-credit window.';
$string['errormedia'] = 'Choose an audio or video file.';
$string['errormethodmode'] = '{$a->method} cannot be used with {$a->mode}.';
$string['errormissingnote'] = 'Write an observation for the marker at {$a}.';
$string['errormissingtag'] = 'Choose a tag for the marker at {$a}.';
$string['errornomarkers'] = 'Place at least one marker on the timeline.';
$string['errornonnegative'] = 'Enter zero or a positive number of seconds.';
$string['errornotags'] = 'This interaction mode needs at least one tag.';
$string['errornotargets'] = 'Add at least one target event.';
$string['errorpastend'] = 'This time is past the end of the media ({$a}).';
$string['errorpercent'] = 'Enter a percentage between {$a->min} and {$a->max}.';
$string['errorpresetnotags'] = 'Add at least one tag with a label.';
$string['errorsettingnumber'] = 'Enter a number between {$a->min} and {$a->max}.';
$string['errorstart'] = 'Enter the start as MM:SS.d or as seconds.';
$string['errortoolarge'] = 'Enter a number up to {$a}.';
$string['errortoomanytags'] = 'A question can have at most {$a} tags.';
$string['errorunknowntag'] = 'Tag {$a} has no label. Choose another tag or give tag {$a} a label.';
$string['errorweight'] = 'The weight of a target must be more than 0.';
$string['event'] = 'Event';
$string['eventpresetcreated'] = 'Media annotation tag preset created';
$string['eventpresetdeleted'] = 'Media annotation tag preset deleted';
$string['eventpresetupdated'] = 'Media annotation tag preset updated';
$string['forwardsecond'] = 'Forward 1 second';
$string['forwardtenth'] = 'Forward 0.1 seconds';
$string['fppenalty'] = 'False-positive penalty (%)';
$string['fppenalty_help'] = 'What each marker that matches no target costs, as a percentage of the weight of an average target. This stops students from scattering markers across the whole recording.

With 25, four stray markers cost as much as one missed target. With 0, stray markers cost nothing. The grade never drops below zero.';
$string['gradingheader'] = 'Interaction and grading';
$string['gradingmethod'] = 'Grading method';
$string['gradingmethod_help'] = '* **Temporal overlap (t-IoU)**: each range earns credit for how well it overlaps the target, after forgiving small reaction delays (the grace buffer). Recommended for ranges.
* **Point proximity**: each point earns full credit inside the full-credit window and less credit further away. For instant events.
* **K of N mastery**: full marks once the student finds K of the N targets; fewer finds earn a share.
* **Hybrid (automatic and teacher)**: placement and tags are graded automatically, the written observations by the teacher. Only for "Annotate, tag and critique".';
$string['hybriddetails'] = '{$a->identified} of {$a->targets} events identified, {$a->stray} markers without an event.';
$string['hybridsuggestion'] = 'Suggested mark for placement and tags: {$a->mark} (of up to {$a->automax}). Add up to {$a->manualmax} for the written observations; the question is marked out of {$a->max}.';
$string['icon'] = 'Shape';
$string['iconcircle'] = 'Circle';
$string['iconcross'] = 'Cross';
$string['icondiamond'] = 'Diamond';
$string['iconhexagon'] = 'Hexagon';
$string['iconplus'] = 'Plus';
$string['iconsquare'] = 'Square';
$string['iconstar'] = 'Star';
$string['icontriangle'] = 'Triangle';
$string['interactionmode'] = 'Interaction mode';
$string['interactionmode_help'] = '* **Range and tag**: students mark the start and end of each event and choose a tag. For example pronunciation errors or chord changes.
* **Point events**: students drop a pin at the moment an event happens, with an optional tag. For example fouls or hazards.
* **Ranges without tags**: students only mark when something happens. For example every interruption.
* **Annotate, tag and critique**: like range and tag, plus a written observation for each range. For example classroom observation.

Changing the mode after students have answered creates a new version of the question; earlier attempts keep the old version.';
$string['jsbadtime'] = 'Enter the time as MM:SS.d or as seconds. The previous time was kept.';
$string['jschoosetag'] = 'Marker {$a->no}, {$a->time}: choose a tag';
$string['jsdeleted'] = 'Marker {$a} deleted.';
$string['jsdistractor'] = 'Event {$a->no}, distractor: {$a->time}';
$string['jseventdeleted'] = 'Event {$a} removed.';
$string['jsmarker'] = 'Marker {$a->no}: {$a->time}, tag: {$a->tag}';
$string['jsmarkerdelete'] = 'Delete marker {$a}';
$string['jsmarkerend'] = 'End of marker {$a}';
$string['jsmarkernotag'] = 'Marker {$a->no}: {$a->time}';
$string['jsmarkernote'] = 'Observation for marker {$a}';
$string['jsmarkerpreview'] = 'Play marker {$a}';
$string['jsmarkerselect'] = 'Select marker {$a}';
$string['jsmarkerstart'] = 'Start of marker {$a}';
$string['jsmarkertag'] = 'Tag of marker {$a}';
$string['jsmarkertime'] = 'Time of marker {$a}';
$string['jsmediaerror'] = 'The recording could not be loaded. Check your connection and reload the page; if that does not help, your browser may not support this file type.';
$string['jsnoplays'] = 'You have used all your plays. You can still place and change markers.';
$string['jsnoskip'] = 'You can skip ahead once you have played the recording to the end.';
$string['jsnostart'] = 'Set the start first.';
$string['jsnotag'] = 'Event {$a}: there is no tag with this number.';
$string['jsplaysleft'] = 'Plays left: {$a->left} of {$a->max}';
$string['jsrange'] = '{$a->start} to {$a->end}';
$string['jsstartset'] = 'Start set at {$a}. Set the end when the event is over.';
$string['jstagset'] = 'Event {$a->no}: expected tag is {$a->tag}.';
$string['jstarget'] = 'Event {$a->no}, target: {$a->time}';
$string['jstime'] = '{$a->time} of {$a->duration}';
$string['jstoomany'] = 'You can place at most {$a} markers. Delete one to add another.';
$string['jstooshort'] = 'The end must come after the start. Play on or move the playhead first.';
$string['jswaveformbusy'] = 'Drawing the waveform…';
$string['jswaveformfailed'] = 'The waveform could not be drawn. The question works without it.';
$string['jswaveformready'] = 'Waveform ready.';
$string['jswaveformtoobig'] = 'This file is too large to draw its waveform. The question works without it.';
$string['keydelete'] = 'Delete the selected marker';
$string['keymark'] = 'Set the start and the end';
$string['keyplay'] = 'Play or pause';
$string['keypreview'] = 'Play the selected marker';
$string['keysecond'] = 'Back or forward 1 second';
$string['keytag'] = 'Choose a tag for the selected marker';
$string['keytenth'] = 'Back or forward 0.1 seconds';
$string['kofnrequired'] = 'Targets needed for full marks (K)';
$string['kofnrequired_help'] = 'With K of N grading, the number of targets a student must find, with the right tag, for full marks. Finding fewer earns a share: 3 of K = 5 earns 60%.';
$string['lockspeed'] = 'Keep normal playback speed';
$string['lockspeed_help'] = 'Hides the speed control and keeps playback at 1.0x, for example in listening exams where slowing down would make the task easier.

The browser enforces this. It guides honest students, but someone who opens the media file directly can play it at any speed.';
$string['marker'] = 'Marker';
$string['markingtools'] = 'Marking tools';
$string['maxmarkers'] = 'Maximum markers';
$string['maxmarkers_help'] = 'The largest number of markers a student can place. Markers past this limit are ignored when grading.';
$string['maxplays'] = 'Maximum plays';
$string['maxplays_help'] = 'How often students can play the media. Pausing and resuming, or going back up to 5 seconds, does not count as a new play; going back further does. Unlimited by default.

The count is kept with the response, so it carries over when students move between quiz pages.

The browser counts the plays. The limit guides honest students, but cannot stop someone who opens the media file directly.';
$string['maxwindow'] = 'Zero-credit window (seconds)';
$string['maxwindow_help'] = 'For point events: a pin further than this from the event earns nothing. Between the full-credit window and this window, the credit falls evenly from full to nothing.';
$string['mediaduration'] = 'Media length (seconds)';
$string['mediaduration_help'] = 'Length of the audio or video in seconds. The editor fills it in when the media has loaded; enter it by hand only if the media cannot be played in your browser. Marker times are kept within this length.';
$string['mediafile'] = 'Audio or video file';
$string['mediafile_help'] = 'The recording students annotate: MP3, WAV, OGG, M4A, MP4, M4V, WebM or OGV. The file is stored with the question, so it is part of backups, imports and exports.

Keep files short and compressed: every student downloads the whole file.';
$string['mediaheader'] = 'Media';
$string['mediatag:managepresets'] = 'Manage media annotation tag presets';
$string['method_hybrid'] = 'Hybrid (automatic and teacher)';
$string['method_k_of_n'] = 'K of N mastery';
$string['method_proximity'] = 'Point proximity';
$string['method_t_iou'] = 'Temporal overlap (t-IoU)';
$string['mode_point_spot'] = 'Point events';
$string['mode_range_critique'] = 'Annotate, tag and critique';
$string['mode_range_notags'] = 'Ranges without tags';
$string['mode_range_tag'] = 'Range and tag';
$string['noscript'] = 'This question needs JavaScript. Turn it on in your browser and reload the page.';
$string['noseekahead'] = 'No skipping ahead on first play';
$string['noseekahead_help'] = 'During the first play, students cannot jump past the furthest point they have heard. After the media has played to the end once, they can move freely.

The browser enforces this. It guides honest students, but cannot stop someone who opens the media file directly.';
$string['notag'] = 'No tag';
$string['observation'] = 'Observation';
$string['outcome'] = 'Result';
$string['outcomecorrect'] = 'Correct';
$string['outcomedistractor'] = 'Look-alike, not an event';
$string['outcomenoevent'] = 'No event here';
$string['outcomepartial'] = 'Right event, {$a}% match';
$string['outcomewrongtag'] = 'Right event, wrong tag';
$string['pause'] = 'Pause';
$string['play'] = 'Play';
$string['playbackcontrols'] = 'Playback controls';
$string['playbackheader'] = 'Playback';
$string['playposition'] = 'Playback position';
$string['playsrule'] = 'Pausing is free. Going back more than 5 seconds and playing again starts a new play.';
$string['pluginname'] = 'Media annotation';
$string['pluginname_help'] = 'Students play an audio or video recording and mark the moments or ranges where events happen, choose a tag for each and, if asked, write an observation. Markers are graded against the target events set by the teacher.';
$string['pluginname_link'] = 'question/type/mediatag';
$string['pluginnameadding'] = 'Adding a media annotation question';
$string['pluginnameediting'] = 'Editing a media annotation question';
$string['pluginnamesummary'] = 'Students mark time ranges or points in an audio or video recording and tag them. Graded by temporal overlap, point proximity, K of N mastery or a mix of automatic and teacher grading.';
$string['presetadd'] = 'Add tag preset';
$string['presetapply'] = 'Apply preset';
$string['presetchoose'] = 'Start from a tag preset';
$string['presetchoose_help'] = 'Choose a preset and select "Apply preset" to replace the tags below with the tags of the preset. Nothing is saved until you save the question.

Presets are copied into the question. Changing or deleting a preset later does not change questions that used it.

Targets keep their tag numbers, so check the expected tag of each target after applying a preset.';
$string['presetdeleteconfirm'] = 'Delete the tag preset "{$a}"? Questions that used it keep their tags.';
$string['presetdeleted'] = 'Tag preset "{$a}" deleted.';
$string['preseteditname'] = 'Edit tag preset "{$a}"';
$string['presetname'] = 'Preset name';
$string['presetname_help'] = 'A name teachers recognise in the preset menu of the question editor, for example "Phonetic errors" or "Clinical communication".';
$string['presets'] = 'Media annotation tag presets';
$string['presetsaveas'] = 'Save these tags as a preset';
$string['presetsaveas_help'] = 'Enter a name to store the tags of this question as a preset when you save the question. Colleagues can then start their questions from the same tags.

Leave empty to save only the question.';
$string['presetsaved'] = 'Tag preset "{$a}" saved.';
$string['presetsavein'] = 'Share the preset with';
$string['presetsin'] = 'Media annotation tag presets: {$a}';
$string['presetsintro'] = 'Tag sets that teachers can copy into media annotation questions. Presets stored for {$a} are offered in every question bank below it.';
$string['presetsite'] = 'The whole site';
$string['presetsnone'] = 'There are no tag presets here yet.';
$string['presetssite'] = 'Media annotation tag presets (site)';
$string['presettags'] = 'Tags';
$string['presettagsintro'] = 'Each tag has a label, a colour and a shape. Students also see the tag number, which is the hotkey for tags 1 to 9.';
$string['previewselected'] = 'Play selected';
$string['privacy:metadata:presets'] = 'Tag presets shared across the site or a course category.';
$string['privacy:metadata:presets:name'] = 'Name of the preset.';
$string['privacy:metadata:presets:timecreated'] = 'When the preset was created.';
$string['privacy:metadata:presets:timemodified'] = 'When the preset was last changed.';
$string['privacy:metadata:presets:usermodified'] = 'The user who last changed the preset.';
$string['privacy:path:presets'] = 'Tag presets';
$string['privacy:preference:defaultmark'] = 'The default mark last used for a new media annotation question.';
$string['privacy:preference:fppenalty'] = 'The false-positive penalty last used for a new media annotation question.';
$string['privacy:preference:gradingmethod'] = 'The grading method last used for a new media annotation question.';
$string['privacy:preference:interactionmode'] = 'The interaction mode last used for a new media annotation question.';
$string['privacy:preference:maxmarkers'] = 'The maximum number of markers last used for a new media annotation question.';
$string['privacy:preference:penalty'] = 'The penalty for each incorrect try last used for a new media annotation question.';
$string['privacy:preference:tagpartial'] = 'The wrong-tag credit last used for a new media annotation question.';
$string['privacy:preference:tiouthreshold'] = 'The minimum overlap last used for a new media annotation question.';
$string['regradeissuemode'] = 'The interaction mode has changed, so attempts cannot be regraded with this version.';
$string['regradeissuetags'] = 'Tags have changed places, so the tags chosen in attempts would no longer fit.';
$string['requirenotes'] = 'Require an observation on every marker';
$string['requirenotes_help'] = 'In "Annotate, tag and critique" mode, a response is only complete when every marker has a written observation.';
$string['reviewfoundby'] = 'Found by marker {$a}';
$string['reviewkey'] = 'Answer key';
$string['reviewmissed'] = 'Missed';
$string['reviewnomarkers'] = 'No markers were placed.';
$string['reviewplaykey'] = '{$a->type}: {$a->event}. Play this part';
$string['reviewplaymarker'] = 'Marker {$a->no}: {$a->marker}. Play this part';
$string['reviewplaymarkeroutcome'] = 'Marker {$a->no}: {$a->marker}. {$a->outcome}. Play this part';
$string['reviewyourmarkers'] = 'Your markers';
$string['setend'] = 'Set end';
$string['setstart'] = 'Set start';
$string['settingfppenalty_desc'] = 'Default penalty for each marker that matches no target, as a fraction of the average target weight (0 to 1).';
$string['settingmaxmarkers_desc'] = 'Default largest number of markers per response for new questions.';
$string['settingmaxwindow_desc'] = 'Default zero-credit window for point events, in seconds.';
$string['settingsgradingdefaults'] = 'Defaults for new questions';
$string['settingsgradingdefaults_desc'] = 'These values are used when a teacher creates a new question. Existing questions keep their own settings.';
$string['settingsplayer'] = 'Player';
$string['settingstrictwindow_desc'] = 'Default full-credit window for point events, in seconds.';
$string['settingtagpartial_desc'] = 'Default credit for a right placement with the wrong tag, as a fraction (0 to 1).';
$string['settingtiouthreshold_desc'] = 'Default minimum temporal overlap for a range to count as a match, as a fraction (0.01 to 1).';
$string['settingwaveformmaxmb'] = 'Largest file decoded for the waveform (MB)';
$string['settingwaveformmaxmb_desc'] = 'The editor decodes the media in the browser to draw its waveform and saves the result with the question, so students never decode it. Larger files are shown without a waveform. 0 turns waveform decoding off.';
$string['shortcuts'] = 'Keyboard shortcuts';
$string['shortcutsintro'] = 'The shortcuts work while the focus is inside the player and not in a text field.';
$string['showtranscript'] = 'Show the interactive transcript';
$string['showtranscript_help'] = 'When captions are added, show them as a list next to the player. Selecting a line moves the playhead to it.

While this is off, students of an audio question do not get the captions at all. On video, the captions stay available on the picture.';
$string['showwaveform'] = 'Show the waveform';
$string['showwaveform_help'] = 'Draw the loudness of the recording along the timeline, which helps to find speech, pauses and sudden sounds.';
$string['spanend'] = 'End';
$string['spanfeedback'] = 'Feedback';
$string['spangrace'] = 'Grace (s)';
$string['spanno'] = 'Event {no}';
$string['spanscoring'] = 'Tag and weight';
$string['spansheader'] = 'Target events and distractors';
$string['spansintro'] = 'Add the events students must find (targets) and look-alike moments that earn nothing (distractors). Times can be typed as MM:SS.d or as seconds. In point mode, leave the end empty.';
$string['spanstart'] = 'Start';
$string['spantag'] = 'Expected tag';
$string['spantiming'] = 'Event timing';
$string['spantiming_help'] = '* **Type**: a target earns credit when found; a distractor earns nothing and shows its feedback when a student marks it.
* **Start and end**: when the event happens, as MM:SS.d (01:14.2) or seconds (74.2). Point events need only a start.
* **Grace**: seconds of reaction time forgiven on each boundary. With a grace of 1.5, a range that starts up to 1.5 seconds late still counts as exact.';
$string['spantype'] = 'Type';
$string['spantype_distractor'] = 'Distractor';
$string['spantype_target'] = 'Target';
$string['spanweight'] = 'Weight';
$string['speed'] = 'Speed';
$string['strictwindow'] = 'Full-credit window (seconds)';
$string['strictwindow_help'] = 'For point events: a pin within this many seconds of the event earns full credit. The grace of an event is added to this window.';
$string['summarynote'] = '(note: {$a})';
$string['summarytag'] = '[{$a}]';
$string['tag'] = 'Tag';
$string['tagcolour'] = 'Colour';
$string['tagicon'] = 'Shape';
$string['taglabel'] = 'Label';
$string['tagno'] = 'Tag {$a}';
$string['tagnolabel'] = 'Tag {$a->no}: {$a->label}';
$string['tagpartial'] = 'Credit with a wrong tag (%)';
$string['tagpartial_help'] = 'Credit for a marker in the right place with the wrong tag (or no tag), as a percentage of the credit with the right tag. 50 gives half credit; 0 gives nothing.';
$string['tagsheader'] = 'Tags';
$string['tagsintro'] = 'Students choose one of these tags for each marker; tags 1 to 9 can also be chosen with the number keys. Every tag has a colour and a shape, so tags can be told apart without colour. Leave a label empty to remove a tag.';
$string['targetlabel'] = 'Event {$a->no} ({$a->start}–{$a->end})';
$string['time'] = 'Time';
$string['tiouscoring'] = 'Credit for a matched range';
$string['tiouscoring_full'] = 'Full credit once the threshold is reached';
$string['tiouscoring_help'] = '* **Proportional**: a matched range earns its overlap score. A range covering 80% of the target earns 80% of its credit.
* **Full credit**: any range at or above the minimum overlap earns full credit.';
$string['tiouscoring_proportional'] = 'Proportional to the overlap';
$string['tiouthreshold'] = 'Minimum overlap for a match (%)';
$string['tiouthreshold_help'] = 'How much a student range must overlap a target, after grace buffers, to count as finding it. Overlap is the shared time divided by the combined time of both ranges (temporal intersection over union).

With 50, one long highlight across the whole recording does not match any short target.';
$string['transcript'] = 'Transcript';
$string['upgradefieldsadded'] = 'Table {$a->table} was missing fields ({$a->fields}). They were added with their default values.';
$string['upgradetablecreated'] = 'Table {$a} was missing and has been created.';
$string['upgradetablerebuilt'] = 'Table {$a->table} was missing fields ({$a->fields}) from an earlier build. It was rebuilt and {$a->rows} records were copied into it. The old table is kept as {$a->legacy} until the plugin is uninstalled.';
