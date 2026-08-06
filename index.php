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
 * PeerTube video upload page.
 *
 * @package    local_peertubeupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @author     Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/local/peertubeupload/classes/api.php');
require_once($CFG->dirroot . '/local/peertubeupload/classes/channel_manager.php');
require_once($CFG->dirroot . '/local/peertubeupload/classes/form/upload_form.php');

require_login();

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/peertubeupload/index.php'));
$PAGE->set_title(get_string('pluginname', 'local_peertubeupload'));
$PAGE->set_heading(get_string('pluginname', 'local_peertubeupload'));
$PAGE->set_pagelayout('standard');

// Access check: require the upload capability in at least one course
// context. Admins always have access regardless of enrolment.
$hasaccess = false;
$courses   = enrol_get_users_courses($USER->id, true);
foreach ($courses as $course) {
    $coursecontext = context_course::instance($course->id);
    if (has_capability('local/peertubeupload:upload', $coursecontext)) {
        $hasaccess = true;
        break;
    }
}
if (!$hasaccess && has_capability('moodle/site:config', $context)) {
    $hasaccess = true;
}
if (!$hasaccess) {
    throw new moodle_exception(
        'nopermissions',
        'error',
        '',
        get_string('pluginname', 'local_peertubeupload')
    );
}

$api = new local_peertubeupload_api();

echo $OUTPUT->header();

if (!$api->is_configured()) {
    echo $OUTPUT->notification(get_string('notconfigured', 'local_peertubeupload'), 'notifyproblem');
    echo $OUTPUT->footer();
    exit;
}

// Resolve the user's personal PeerTube channel, provisioning it if
// necessary. See local_peertubeupload_channel_manager for the details
// of the three cases handled there.
$manager         = new local_peertubeupload_channel_manager($api);
$channelresult   = $manager->ensure_channel($USER);
$detectedchannel = $channelresult->channel;

$form = new local_peertubeupload_form(null, ['channelname' => $detectedchannel]);

if ($form->is_cancelled()) {
    redirect(new moodle_url('/my/'));
}

if ($data = $form->get_data()) {
    require_sesskey();

    $channelname = $detectedchannel !== '' ? $detectedchannel : trim($data->channelname ?? '');

    if ($channelname === '') {
        echo $OUTPUT->notification(get_string('err_nochannel', 'local_peertubeupload'), 'notifyproblem');
        $form->display();
        echo $OUTPUT->footer();
        exit;
    }

    $token = $manager->get_token();
    if (!$token) {
        echo $OUTPUT->notification(get_string('err_auth', 'local_peertubeupload'), 'notifyproblem');
        $form->display();
        echo $OUTPUT->footer();
        exit;
    }

    $channelid = $api->get_channel_id($channelname, $token);
    if (!$channelid) {
        echo $OUTPUT->notification(
            get_string('err_channelnotfound', 'local_peertubeupload', $channelname),
            'notifyproblem'
        );
        $form->display();
        echo $OUTPUT->footer();
        exit;
    }

    $draftitemid = $data->videofile;
    $usercontext = context_user::instance($USER->id);
    $fs          = get_file_storage();
    $files       = $fs->get_area_files($usercontext->id, 'user', 'draft', $draftitemid, 'id', false);

    if (empty($files)) {
        echo $OUTPUT->notification(get_string('err_nofile', 'local_peertubeupload'), 'notifyproblem');
        $form->display();
        echo $OUTPUT->footer();
        exit;
    }

    $file    = reset($files);
    $tmppath = $file->copy_content_to_temp('local_peertubeupload');
    $result  = $api->upload_video($tmppath, $file->get_filename(), $data->title, $channelid, $token);
    @unlink($tmppath);

    if ($result->success) {
        $uuid      = $result->video->uuid ?? $result->video->shortUUID ?? '';
        $baseurl   = rtrim(get_config('peertubeoauth', 'instanceurl'), '/');
        $embedurl  = $baseurl . '/videos/embed/' . $uuid;
        $watchurl  = $baseurl . '/videos/watch/' . $uuid;

        echo $OUTPUT->notification(get_string('uploadsuccess', 'local_peertubeupload'), 'notifysuccess');

        echo html_writer::tag(
            'div',
            html_writer::empty_tag('iframe', [
                'title'           => s($data->title),
                'width'           => '560',
                'height'          => '315',
                'src'             => $embedurl,
                'frameborder'     => '0',
                'allowfullscreen' => 'allowfullscreen',
                'sandbox'         => 'allow-same-origin allow-scripts allow-popups allow-forms',
            ]),
            ['class' => 'local-peertubeupload-preview mb-3']
        );

        echo html_writer::tag('p', get_string('embedurl', 'local_peertubeupload'));
        echo html_writer::tag(
            'div',
            html_writer::tag('input', '', [
                'type'     => 'text',
                'class'    => 'form-control',
                'readonly' => 'readonly',
                'value'    => $embedurl,
                'onclick'  => 'this.select();',
            ]),
            ['class' => 'mb-2']
        );
        echo html_writer::tag(
            'p',
            html_writer::tag(
                'a',
                get_string('watchonpeertube', 'local_peertubeupload'),
                ['href' => $watchurl, 'target' => '_blank', 'class' => 'btn btn-secondary btn-sm']
            )
        );
    } else {
        echo $OUTPUT->notification(
            get_string('uploadfailed', 'local_peertubeupload', $result->error),
            'notifyproblem'
        );
        $form->display();
    }
} else {
    echo html_writer::tag('p', get_string('intro', 'local_peertubeupload'));

    if ($channelresult->status === local_peertubeupload_channel_manager::RESULT_AUTOCREATED) {
        echo $OUTPUT->notification(
            get_string('channelautocreated', 'local_peertubeupload', $detectedchannel),
            'notifysuccess'
        );
    } else if ($channelresult->status === local_peertubeupload_channel_manager::RESULT_CREATED_FROM_DB) {
        echo $OUTPUT->notification(
            get_string('channelcreatedfromdb', 'local_peertubeupload', $detectedchannel),
            'notifysuccess'
        );
    } else if ($detectedchannel === '') {
        echo $OUTPUT->notification(
            get_string('nochanneldetected', 'local_peertubeupload'),
            'notifymessage'
        );
    }

    $form->display();
}

echo $OUTPUT->footer();
