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
 * English language strings for local_peertubeupload.
 *
 * @package    local_peertubeupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @author     Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['channel'] = 'PeerTube channel';
$string['channel_help'] = 'The name of your personal PeerTube channel. Automatically filled in from your repository settings, if available.';
$string['channelautocreated'] = 'Your personal PeerTube channel "{$a}" has been set up automatically. You can start uploading immediately.';
$string['channelcreatedfromdb'] = 'The PeerTube channel "{$a}" did not exist yet and has been created automatically. You can start uploading immediately.';
$string['embedurl'] = 'Embed URL (for use in Moodle):';
$string['err_auth'] = 'Login to the PeerTube account failed. Please contact your Moodle administration.';
$string['err_channelnotfound'] = 'The channel "{$a}" was not found on PeerTube. Please check the channel name.';
$string['err_nochannel'] = 'No channel was specified. Please enter a channel name or set up a personal repository instance.';
$string['err_nofile'] = 'No video file was uploaded.';
$string['err_titlelength'] = 'The title must be between 3 and 120 characters long.';
$string['intro'] = 'Upload a video directly to PeerTube here. The video is automatically set to "Unlisted" and can then be embedded in Moodle.';
$string['nochanneldetected'] = 'No personal PeerTube channel could be detected automatically. Please set up a personal repository instance in your user profile first, or enter the channel name manually below.';
$string['notconfigured'] = 'The PeerTube account has not been set up by your administrator yet. Please contact your Moodle administration.';
$string['peertubeupload:upload'] = 'Upload PeerTube videos';
$string['pluginname'] = 'Upload PeerTube video';
$string['privacy:metadata'] = 'The local_peertubeupload plugin does not store any personal data. Channel and credential data are managed by repository_peertubeoauth.';
$string['privacyinfo'] = 'The video is automatically uploaded with "Unlisted" visibility. It will not be publicly discoverable on PeerTube, but can be played via the link in Moodle.';
$string['uploadbutton'] = 'Upload video';
$string['uploadfailed'] = 'The upload failed: {$a}';
$string['uploadsuccess'] = 'The video was uploaded successfully.';
$string['videofile'] = 'Video file';
$string['videotitle'] = 'Video title';
$string['videotitle_help'] = 'The title must be between 3 and 120 characters long.';
$string['watchonpeertube'] = 'Watch on PeerTube';
