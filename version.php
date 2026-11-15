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
 * Plugin version information.
 *
 * @package    local_peertubeupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @author     Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->version   = 2026071211;
$plugin->requires  = 2025100600;
$plugin->component = 'local_peertubeupload';
$plugin->maturity  = MATURITY_STABLE;
$plugin->release   = '1.2.0';

// The channel handle and the channel display name are both produced by
// repository_peertubeoauth. The version required here is the first one that
// provides build_channel_displayname_for_user(), which this plugin calls.
$plugin->dependencies = [
    'repository_peertubeoauth' => 2026062809,
];
