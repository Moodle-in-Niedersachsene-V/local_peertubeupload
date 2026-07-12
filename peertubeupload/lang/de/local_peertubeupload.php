<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'PeerTube-Video hochladen';

$string['intro'] = 'Laden Sie hier ein Video direkt zu PeerTube hoch. Das Video wird automatisch auf „Nicht gelistet“ gesetzt und ist danach in Moodle einbettbar.';

$string['videotitle'] = 'Videotitel';
$string['videotitle_help'] = 'Der Titel muss zwischen 3 und 120 Zeichen lang sein.';
$string['err_titlelength'] = 'Der Titel muss zwischen 3 und 120 Zeichen lang sein.';

$string['channel'] = 'PeerTube-Kanal';
$string['channel_help'] = 'Der Name Ihres persönlichen PeerTube-Kanals. Wurde automatisch aus Ihrer Repository-Einstellung übernommen, falls vorhanden.';

$string['videofile'] = 'Videodatei';

$string['privacyinfo'] = 'Das Video wird automatisch mit der Sichtbarkeit „Nicht gelistet“ hochgeladen. Es ist damit nicht öffentlich auf PeerTube auffindbar, aber über den Link in Moodle abspielbar.';

$string['uploadbutton'] = 'Video hochladen';

$string['nochanneldetected'] = 'Es konnte kein persönlicher PeerTube-Kanal automatisch erkannt werden. Bitte richten Sie zunächst eine persönliche Repository-Instanz in Ihrem Nutzerprofil ein, oder geben Sie den Kanalnamen unten manuell ein.';

$string['channelautocreated'] = 'Ihr persönlicher PeerTube-Kanal "{$a}" wurde automatisch eingerichtet. Sie können sofort mit dem Hochladen beginnen.';

$string['channelcreatedfromdb'] = 'Der PeerTube-Kanal "{$a}" wurde auf PeerTube neu angelegt, da er noch nicht vorhanden war. Sie können sofort mit dem Hochladen beginnen.';

$string['notconfigured'] = 'Das PeerTube-Konto wurde von der Administration noch nicht eingerichtet. Bitte wenden Sie sich an Ihre Moodle-Administration.';

$string['err_nochannel'] = 'Es wurde kein Kanal angegeben. Bitte geben Sie einen Kanalnamen ein oder richten Sie eine persönliche Repository-Instanz ein.';
$string['err_auth'] = 'Die Anmeldung beim PeerTube-Konto ist fehlgeschlagen. Bitte wenden Sie sich an Ihre Moodle-Administration.';
$string['err_channelnotfound'] = 'Der Kanal "{$a}" wurde auf PeerTube nicht gefunden. Bitte prüfen Sie den Kanalnamen.';
$string['err_nofile'] = 'Es wurde keine Videodatei hochgeladen.';

$string['uploadsuccess'] = 'Das Video wurde erfolgreich hochgeladen.';
$string['embedurl'] = 'Embed-Adresse (zum Einbinden in Moodle):';
$string['watchonpeertube'] = 'Video auf PeerTube ansehen';
$string['uploadfailed'] = 'Der Upload ist fehlgeschlagen: {$a}';

$string['peertubeupload:upload'] = 'PeerTube-Videos hochladen';
