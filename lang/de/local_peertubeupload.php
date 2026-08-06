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
 * German language strings for local_peertubeupload.
 *
 * @package    local_peertubeupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @author     Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['channel'] = 'PeerTube-Kanal';
$string['channel_help'] = 'Der Name Ihres persönlichen PeerTube-Kanals. Wurde automatisch aus Ihrer Repository-Einstellung übernommen, falls vorhanden.';
$string['channelautocreated'] = 'Ihr persönlicher PeerTube-Kanal "{$a}" wurde automatisch eingerichtet. Sie können sofort mit dem Hochladen beginnen.';
$string['channelcreatedfromdb'] = 'Der PeerTube-Kanal "{$a}" wurde auf PeerTube neu angelegt, da er noch nicht vorhanden war. Sie können sofort mit dem Hochladen beginnen.';
$string['embedurl'] = 'Embed-Adresse (zum Einbinden in Moodle):';
$string['err_auth'] = 'Die Anmeldung beim PeerTube-Konto ist fehlgeschlagen. Bitte wenden Sie sich an Ihre Moodle-Administration.';
$string['err_channelnotfound'] = 'Der Kanal "{$a}" wurde auf PeerTube nicht gefunden. Bitte prüfen Sie den Kanalnamen.';
$string['err_nochannel'] = 'Es wurde kein Kanal angegeben. Bitte geben Sie einen Kanalnamen ein oder richten Sie eine persönliche Repository-Instanz ein.';
$string['err_nofile'] = 'Es wurde keine Videodatei hochgeladen.';
$string['err_titlelength'] = 'Der Titel muss zwischen 3 und 120 Zeichen lang sein.';
$string['intro'] = 'Laden Sie hier ein Video direkt zu PeerTube hoch. Das Video wird automatisch auf "Nicht gelistet" gesetzt und ist danach in Moodle einbettbar.';
$string['nochanneldetected'] = 'Es konnte kein persönlicher PeerTube-Kanal automatisch erkannt werden. Bitte richten Sie zunächst eine persönliche Repository-Instanz in Ihrem Nutzerprofil ein, oder geben Sie den Kanalnamen unten manuell ein.';
$string['notconfigured'] = 'Das PeerTube-Konto wurde von der Administration noch nicht eingerichtet. Bitte wenden Sie sich an Ihre Moodle-Administration.';
$string['peertubeupload:upload'] = 'PeerTube-Videos hochladen';
$string['pluginname'] = 'PeerTube-Video hochladen';
$string['privacy:metadata'] = 'Das Plugin local_peertubeupload speichert keine personenbezogenen Daten. Kanal- und Zugangsdaten werden durch repository_peertubeoauth verwaltet.';
$string['privacyinfo'] = 'Das Video wird automatisch mit der Sichtbarkeit "Nicht gelistet" hochgeladen. Es ist damit nicht öffentlich auf PeerTube auffindbar, aber über den Link in Moodle abspielbar.';
$string['uploadbutton'] = 'Video hochladen';
$string['uploadfailed'] = 'Der Upload ist fehlgeschlagen: {$a}';
$string['uploadsuccess'] = 'Das Video wurde erfolgreich hochgeladen.';
$string['videofile'] = 'Videodatei';
$string['videotitle'] = 'Videotitel';
$string['videotitle_help'] = 'Der Titel muss zwischen 3 und 120 Zeichen lang sein.';
$string['watchonpeertube'] = 'Video auf PeerTube ansehen';
