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
 * Library functions for local_peertubeupload.
 *
 * Adds a navigation link to the user profile and user menu for
 * teachers who have the upload capability in at least one course.
 *
 * @package    local_peertubeupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @author     Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Add a navigation entry to the user menu for eligible users.
 *
 * @param navigation_node $navigation The navigation node to extend.
 * @return void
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
 * Add a link to the user profile page for eligible users.
 *
 * @param core_user\output\myprofile\tree $tree The profile tree.
 * @param stdClass $user The user being viewed.
 * @param bool $iscurrentuser Whether the viewer is viewing their own profile.
 * @param stdClass|null $course The current course, if any.
 * @return void
 */
function local_peertubeupload_myprofile_navigation(
    \core_user\output\myprofile\tree $tree,
    $user,
    $iscurrentuser,
    $course
) {
    if (!$iscurrentuser) {
        return;
    }
    if (!local_peertubeupload_user_has_access($user->id)) {
        return;
    }

    $url  = new moodle_url('/local/peertubeupload/index.php');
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
 * Return whether the given user has the upload capability in at least
 * one enrolled course context, or is a site administrator.
 *
 * @param int $userid The Moodle user ID.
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
