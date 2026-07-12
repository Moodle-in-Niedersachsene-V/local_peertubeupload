<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Upload PeerTube video';

$string['intro'] = 'Upload a video directly to PeerTube here. The video is automatically set to "Unlisted" and can then be embedded in Moodle.';

$string['videotitle'] = 'Video title';
$string['videotitle_help'] = 'The title must be between 3 and 120 characters long.';
$string['err_titlelength'] = 'The title must be between 3 and 120 characters long.';

$string['channel'] = 'PeerTube channel';
$string['channel_help'] = 'The name of your personal PeerTube channel. Automatically filled in from your repository settings, if available.';

$string['videofile'] = 'Video file';

$string['privacyinfo'] = 'The video is automatically uploaded with "Unlisted" visibility. It will not be publicly discoverable on PeerTube, but can be played via the link in Moodle.';

$string['uploadbutton'] = 'Upload video';

$string['nochanneldetected'] = 'No personal PeerTube channel could be detected automatically. Please set up a personal repository instance in your user profile first, or enter the channel name manually below.';

$string['channelcreatedfromdb'] = 'The PeerTube channel "{$a}" did not exist yet and has been created automatically. You can start uploading immediately.';
$string['channelautocreated'] = 'Your personal PeerTube channel "{$a}" has been set up automatically. You can start uploading immediately.';

$string['notconfigured'] = 'The PeerTube account has not been set up by your administrator yet. Please contact your Moodle administration.';

$string['err_nochannel'] = 'No channel was specified. Please enter a channel name or set up a personal repository instance.';
$string['err_auth'] = 'Login to the PeerTube account failed. Please contact your Moodle administration.';
$string['err_channelnotfound'] = 'The channel "{$a}" was not found on PeerTube. Please check the channel name.';
$string['err_nofile'] = 'No video file was uploaded.';

$string['uploadsuccess'] = 'The video was uploaded successfully.';
$string['embedurl'] = 'Embed URL (for use in Moodle):';
$string['watchonpeertube'] = 'Watch on PeerTube';
$string['uploadfailed'] = 'The upload failed: {$a}';

$string['peertubeupload:upload'] = 'Upload PeerTube videos';
