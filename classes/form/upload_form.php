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
 * Video upload form for local_peertubeupload.
 *
 * @package    local_peertubeupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @author     Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form for uploading a video to PeerTube.
 *
 * Privacy is fixed to "Unlisted" and not exposed as a user choice.
 * All uploads through this form are unlisted so that they are embeddable
 * in Moodle but not publicly discoverable on PeerTube.
 *
 * @package    local_peertubeupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @author     Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_peertubeupload_form extends moodleform {

    /**
     * Define the form elements.
     *
     * @return void
     */
    public function definition() {
        $mform       = $this->_form;
        $channelname = $this->_customdata['channelname'] ?? '';

        $mform->addElement(
            'text',
            'title',
            get_string('videotitle', 'local_peertubeupload'),
            ['size' => 60]
        );
        $mform->setType('title', PARAM_TEXT);
        $mform->addRule('title', get_string('required'), 'required', null, 'client');
        $mform->addRule(
            'title',
            get_string('err_titlelength', 'local_peertubeupload'),
            'rangelength',
            [3, 120],
            'client'
        );
        $mform->addHelpButton('title', 'videotitle', 'local_peertubeupload');

        if ($channelname !== '') {
            $mform->addElement(
                'static',
                'channelinfo',
                get_string('channel', 'local_peertubeupload'),
                $channelname
            );
        } else {
            $mform->addElement(
                'text',
                'channelname',
                get_string('channel', 'local_peertubeupload')
            );
            $mform->setType('channelname', PARAM_RAW_TRIMMED);
            $mform->addRule('channelname', get_string('required'), 'required', null, 'client');
            $mform->addHelpButton('channelname', 'channel', 'local_peertubeupload');
        }

        $maxbytes = get_config('local_peertubeupload', 'maxbytes') ?: (2 * 1024 * 1024 * 1024);
        $mform->addElement(
            'filepicker',
            'videofile',
            get_string('videofile', 'local_peertubeupload'),
            null,
            [
                'maxbytes'       => $maxbytes,
                'maxfiles'       => 1,
                'accepted_types' => ['video'],
            ]
        );
        $mform->addRule('videofile', get_string('required'), 'required', null, 'client');

        $mform->addElement(
            'static',
            'privacyinfo',
            '',
            get_string('privacyinfo', 'local_peertubeupload')
        );

        $this->add_action_buttons(true, get_string('uploadbutton', 'local_peertubeupload'));
    }
}
