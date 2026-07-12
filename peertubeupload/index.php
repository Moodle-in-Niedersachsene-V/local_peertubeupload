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

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/local/peertubeupload/classes/api.php');
require_once($CFG->dirroot . '/local/peertubeupload/classes/form/upload_form.php');

require_login();

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/peertubeupload/index.php'));
$PAGE->set_title(get_string('pluginname', 'local_peertubeupload'));
$PAGE->set_heading(get_string('pluginname', 'local_peertubeupload'));
$PAGE->set_pagelayout('standard');

// Access check: require the local/peertubeupload:upload capability in
// at least one course context (granted by default to editingteacher and
// manager - see db/access.php). We check across all of the user's
// enrolled course contexts since this capability is defined at course
// level, not system level.
$hasaccess = false;
$courses = enrol_get_users_courses($USER->id, true);
foreach ($courses as $course) {
    $coursecontext = context_course::instance($course->id);
    if (has_capability('local/peertubeupload:upload', $coursecontext)) {
        $hasaccess = true;
        break;
    }
}
// System-level managers/admins always have access regardless of course
// enrolment.
if (!$hasaccess && has_capability('moodle/site:config', $context)) {
    $hasaccess = true;
}

if (!$hasaccess) {
    throw new moodle_exception('nopermissions', 'error', '', get_string('pluginname', 'local_peertubeupload'));
}

$api = new local_peertubeupload_api();

echo $OUTPUT->header();

if (!$api->is_configured()) {
    echo $OUTPUT->notification(get_string('notconfigured', 'local_peertubeupload'), 'notifyproblem');
    echo $OUTPUT->footer();
    exit;
}

// Try to auto-detect the user's channel from their personal
// repository_peertubeoauth instance, if they have set one up (see that
// plugin's instance_config_form - field 'channelname').
$detectedchannel = '';
// IMPORTANT: For repository instances created in the USER context
// (personal profile), Moodle stores the owning user via the instance's
// contextid (pointing at that user's CONTEXT_USER context), NOT via the
// userid column - that column is left at 0 for such instances. Using
// userid here previously caused the channel to never be detected.
$usercontext = context_user::instance($USER->id);
$repositoryinstances = $DB->get_records_sql(
    "SELECT ri.id
       FROM {repository_instances} ri
       JOIN {repository} r ON r.id = ri.typeid
      WHERE r.type = :type
        AND ri.contextid = :contextid",
    ['type' => 'peertubeoauth', 'contextid' => $usercontext->id]
);
foreach ($repositoryinstances as $instancerow) {
    $value = $DB->get_field('repository_instance_config', 'value',
        ['instanceid' => $instancerow->id, 'name' => 'channelname']);
    if (!empty($value)) {
        $detectedchannel = trim($value);
        break;
    }
}

// AUTO-CHANNEL SETUP: ensure the channel exists on PeerTube, regardless
// of whether it was detected from an existing repository instance or needs
// to be created fresh.
//
// Three cases are handled here:
// (A) No channel in DB yet      → compute handle, create on PeerTube, save to DB
// (B) Channel in DB, exists on PeerTube → nothing to do
// (C) Channel in DB, missing on PeerTube → create it on PeerTube (e.g. manually
//     entered name that was never actually created, or channel was deleted)
$autocreated = false;
$channelcreatedfromdb = false;

$token = null; // Lazy-load: only fetch when needed below.

if ($detectedchannel === '') {
    // Case (A): No repository instance found – compute handle and set everything up.
    $handle = $api->build_channel_handle($USER);
    if ($handle) {
        $token = $token ?? $api->get_access_token();
        if ($token) {
            if (!$api->channel_exists($handle, $token)) {
                $displayname = $api->build_channel_displayname($USER);
                $api->create_channel($handle, $displayname, $token);
            }
            // Channel now exists (either just created or already existed).
            // Save it as a personal repository instance so the file picker
            // also finds it automatically from now on.
            if ($api->channel_exists($handle, $token)) {
                $repotypeid = $DB->get_field('repository', 'id', ['type' => 'peertubeoauth']);
                if ($repotypeid) {
                    $instancerecord = new stdClass();
                    $instancerecord->name         = fullname($USER);
                    $instancerecord->typeid       = $repotypeid;
                    $instancerecord->userid       = 0; // Moodle uses contextid, not userid
                    $instancerecord->contextid    = $usercontext->id;
                    $instancerecord->timecreated  = time();
                    $instancerecord->timemodified = time();
                    $instancerecord->readonly     = 0;
                    $newinstanceid = $DB->insert_record('repository_instances', $instancerecord);

                    $configrecord = new stdClass();
                    $configrecord->instanceid = $newinstanceid;
                    $configrecord->name       = 'channelname';
                    $configrecord->value      = $handle;
                    $DB->insert_record('repository_instance_config', $configrecord);

                    $detectedchannel = $handle;
                    $autocreated = true;
                }
            }
        }
    }
} else {
    // Case (B)/(C): A channel name is already stored in the DB.
    // Verify it actually exists on PeerTube and create it if not.
    // This covers the situation where a teacher (or admin) manually entered
    // a channel name in the repository instance form but the channel was
    // never actually created on PeerTube.
    $token = $token ?? $api->get_access_token();
    if ($token && !$api->channel_exists($detectedchannel, $token)) {
        $displayname = $api->build_channel_displayname($USER);
        $api->create_channel($detectedchannel, $displayname, $token);
        // Only flag as "created" if PeerTube confirms it now exists.
        if ($api->channel_exists($detectedchannel, $token)) {
            $channelcreatedfromdb = true;
        }
    }
}

$form = new local_peertubeupload_form(null, ['channelname' => $detectedchannel]);

if ($form->is_cancelled()) {
    redirect(new moodle_url('/my/'));
}

if ($data = $form->get_data()) {

    $channelname = $detectedchannel !== '' ? $detectedchannel : trim($data->channelname ?? '');

    if ($channelname === '') {
        echo $OUTPUT->notification(get_string('err_nochannel', 'local_peertubeupload'), 'notifyproblem');
        $form->display();
        echo $OUTPUT->footer();
        exit;
    }

    // Reuse already-fetched token if available.
    $token = $token ?? $api->get_access_token();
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
            'notifyproblem');
        $form->display();
        echo $OUTPUT->footer();
        exit;
    }

    // Retrieve the uploaded file from the filepicker draft area.
    $draftitemid = $data->videofile;
    $usercontext = context_user::instance($USER->id);
    $fs = get_file_storage();
    $files = $fs->get_area_files($usercontext->id, 'user', 'draft', $draftitemid, 'id', false);

    if (empty($files)) {
        echo $OUTPUT->notification(get_string('err_nofile', 'local_peertubeupload'), 'notifyproblem');
        $form->display();
        echo $OUTPUT->footer();
        exit;
    }

    $file = reset($files);
    $tmppath = $file->copy_content_to_temp('local_peertubeupload');

    $result = $api->upload_video($tmppath, $file->get_filename(), $data->title, $channelid, $token);

    @unlink($tmppath);

    if ($result->success) {
        $uuid      = $result->video->uuid ?? $result->video->shortUUID ?? '';
        $baseurl   = rtrim(get_config('peertubeoauth', 'instanceurl'), '/');
        $embedurl  = $baseurl . '/videos/embed/' . $uuid;
        $watchurl  = $baseurl . '/videos/watch/' . $uuid;

        echo $OUTPUT->notification(get_string('uploadsuccess', 'local_peertubeupload'), 'notifysuccess');

        echo html_writer::tag('div',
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
        echo html_writer::tag('div',
            html_writer::tag('input', '', [
                'type'     => 'text',
                'class'    => 'form-control',
                'readonly' => 'readonly',
                'value'    => $embedurl,
                'onclick'  => 'this.select();',
            ]),
            ['class' => 'mb-2']
        );
        echo html_writer::tag('p',
            html_writer::tag('a', get_string('watchonpeertube', 'local_peertubeupload'),
                ['href' => $watchurl, 'target' => '_blank', 'class' => 'btn btn-secondary btn-sm']
            )
        );
    } else {
        echo $OUTPUT->notification(
            get_string('uploadfailed', 'local_peertubeupload', $result->error), 'notifyproblem');
        $form->display();
    }

} else {
    echo html_writer::tag('p', get_string('intro', 'local_peertubeupload'));
    if ($autocreated) {
        echo $OUTPUT->notification(
            get_string('channelautocreated', 'local_peertubeupload', $detectedchannel),
            'notifysuccess');
    } else if ($channelcreatedfromdb) {
        echo $OUTPUT->notification(
            get_string('channelcreatedfromdb', 'local_peertubeupload', $detectedchannel),
            'notifysuccess');
    } else if ($detectedchannel === '') {
        echo $OUTPUT->notification(get_string('nochanneldetected', 'local_peertubeupload'), 'notifymessage');
    }
    $form->display();
}

echo $OUTPUT->footer();
