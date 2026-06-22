<?php
defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Video upload form. Privacy is fixed to "Unlisted" and not exposed as
 * a choice - see local_peertubeupload_api::upload_video() for why.
 */
class local_peertubeupload_form extends moodleform {

    public function definition() {
        $mform = $this->_form;
        $channelname = $this->_customdata['channelname'] ?? '';

        $mform->addElement('text', 'title',
            get_string('videotitle', 'local_peertubeupload'), ['size' => 60]);
        $mform->setType('title', PARAM_TEXT);
        $mform->addRule('title', get_string('required'), 'required', null, 'client');
        $mform->addRule('title', get_string('err_titlelength', 'local_peertubeupload'),
            'rangelength', [3, 120], 'client');
        $mform->addHelpButton('title', 'videotitle', 'local_peertubeupload');

        if ($channelname !== '') {
            $mform->addElement('static', 'channelinfo',
                get_string('channel', 'local_peertubeupload'),
                $channelname);
        } else {
            $mform->addElement('text', 'channelname',
                get_string('channel', 'local_peertubeupload'));
            $mform->setType('channelname', PARAM_RAW_TRIMMED);
            $mform->addRule('channelname', get_string('required'), 'required', null, 'client');
            $mform->addHelpButton('channelname', 'channel', 'local_peertubeupload');
        }

        $filemanageroptions = [
            'maxbytes'       => get_config('local_peertubeupload', 'maxbytes') ?: (2 * 1024 * 1024 * 1024),
            'maxfiles'       => 1,
            'accepted_types' => ['video'],
        ];
        $mform->addElement('filepicker', 'videofile',
            get_string('videofile', 'local_peertubeupload'), null, $filemanageroptions);
        $mform->addRule('videofile', get_string('required'), 'required', null, 'client');

        $mform->addElement('static', 'privacyinfo', '',
            get_string('privacyinfo', 'local_peertubeupload'));

        $this->add_action_buttons(true, get_string('uploadbutton', 'local_peertubeupload'));
    }
}
