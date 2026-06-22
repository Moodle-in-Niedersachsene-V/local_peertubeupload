<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Add a "PeerTube-Video hochladen" entry to the user menu / preferences,
 * but only for users who actually have the upload capability somewhere
 * (avoids showing a dead link to students).
 *
 * @param navigation_node $navigation
 */
function local_peertubeupload_extend_navigation_user(navigation_node $navigation) {
    global $USER;

    if (!isloggedin() || isguestuser()) {
        return;
    }

    if (!local_peertubeupload_user_has_access($USER->id)) {
        return;
    }

    $navigation->add(
        get_string('pluginname', 'local_peertubeupload'),
        new moodle_url('/local/peertubeupload/index.php'),
        navigation_node::TYPE_SETTING,
        null,
        'local_peertubeupload',
        new pix_icon('i/upload', '')
    );
}

/**
 * Also add the link to the user's Preferences page, which is the more
 * reliably visible location across Moodle themes.
 *
 * @param navigation_node $navigation
 * @param stdClass $user
 * @param context $context
 * @param stdClass $course
 * @param context $coursecontext
 */
function local_peertubeupload_myprofile_navigation(\core_user\output\myprofile\tree $tree,
        $user, $iscurrentuser, $course) {

    if (!$iscurrentuser) {
        return;
    }
    if (!local_peertubeupload_user_has_access($user->id)) {
        return;
    }

    $url = new moodle_url('/local/peertubeupload/index.php');
    $node = new \core_user\output\myprofile\node(
        'miscellaneous',
        'local_peertubeupload',
        get_string('pluginname', 'local_peertubeupload'),
        null,
        $url
    );
    $tree->add_node($node);
}

/**
 * Whether the given user has the local/peertubeupload:upload capability
 * in at least one of their enrolled course contexts, or is a site admin.
 *
 * @param int $userid
 * @return bool
 */
function local_peertubeupload_user_has_access(int $userid): bool {
    static $cache = [];
    if (isset($cache[$userid])) {
        return $cache[$userid];
    }

    $systemcontext = context_system::instance();
    if (has_capability('moodle/site:config', $systemcontext, $userid)) {
        return $cache[$userid] = true;
    }

    $courses = enrol_get_users_courses($userid, true);
    foreach ($courses as $course) {
        $coursecontext = context_course::instance($course->id);
        if (has_capability('local/peertubeupload:upload', $coursecontext, $userid)) {
            return $cache[$userid] = true;
        }
    }

    return $cache[$userid] = false;
}
