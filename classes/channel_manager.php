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
 * Channel detection and provisioning for local_peertubeupload.
 *
 * @package    local_peertubeupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @author     Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/peertubeupload/classes/api.php');

/**
 * Resolves and provisions a user's personal PeerTube channel.
 *
 * The channel name is stored as a repository_peertubeoauth instance in
 * the user's own CONTEXT_USER context, so that the Moodle file picker
 * finds it too. This class encapsulates the detection of an existing
 * channel and the creation of a missing one, keeping index.php slim.
 *
 * @package    local_peertubeupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @author     Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_peertubeupload_channel_manager {

    /** @var int Channel was already present in Moodle and on PeerTube. */
    const RESULT_EXISTING = 0;

    /** @var int Channel was provisioned from scratch and stored in Moodle. */
    const RESULT_AUTOCREATED = 1;

    /** @var int Channel name was already stored but had to be created on PeerTube. */
    const RESULT_CREATED_FROM_DB = 2;

    /** @var local_peertubeupload_api The PeerTube API client. */
    private $api;

    /** @var string|null Cached OAuth2 token for the duration of this request. */
    private $token = null;

    /**
     * Constructor.
     *
     * @param local_peertubeupload_api $api The PeerTube API client to use.
     */
    public function __construct(local_peertubeupload_api $api) {
        $this->api = $api;
    }

    /**
     * Return the OAuth2 token, fetching it only once per request.
     *
     * @return string|null The bearer token, or null if authentication failed.
     */
    public function get_token(): ?string {
        if ($this->token === null) {
            $this->token = $this->api->get_access_token();
        }
        return $this->token;
    }

    /**
     * Ensure the given user has a usable PeerTube channel.
     *
     * Three cases are handled:
     * - The channel is already stored in Moodle and exists on PeerTube.
     * - No channel is stored: a handle is derived from the school code and
     *   the user's name, created on PeerTube and stored as a personal
     *   repository instance.
     * - A channel name is stored but does not exist on PeerTube (for
     *   example a manually entered name that was never provisioned): the
     *   channel is created on PeerTube under the stored name.
     *
     * No sesskey check is performed here. All writes are confined to the
     * given user's own context, the channel handle is derived from
     * server-side configuration and the user record rather than from
     * request input, and nothing is modified or deleted for other users.
     *
     * @param stdClass $user The Moodle user to provision a channel for.
     * @return object Object with properties: channel (string) and status (int constant).
     */
    public function ensure_channel(\stdClass $user): object {
        $channel = $this->detect_channel($user);

        if ($channel === '') {
            return $this->provision_new_channel($user);
        }

        return $this->verify_existing_channel($user, $channel);
    }

    /**
     * Look up the channel name stored for this user in Moodle.
     *
     * For repository instances created in the USER context, Moodle records
     * the owner through the instance contextid; the userid column stays 0.
     *
     * @param stdClass $user The Moodle user.
     * @return string The stored channel name, or an empty string if none.
     */
    private function detect_channel(\stdClass $user): string {
        global $DB;

        $usercontext = context_user::instance($user->id);

        $instances = $DB->get_records_sql(
            "SELECT ri.id
               FROM {repository_instances} ri
               JOIN {repository} r ON r.id = ri.typeid
              WHERE r.type = :type
                AND ri.contextid = :contextid",
            ['type' => 'peertubeoauth', 'contextid' => $usercontext->id]
        );

        foreach ($instances as $instance) {
            $value = $DB->get_field(
                'repository_instance_config',
                'value',
                ['instanceid' => $instance->id, 'name' => 'channelname']
            );
            if (!empty($value)) {
                return trim($value);
            }
        }

        return '';
    }

    /**
     * Derive a channel handle, create it on PeerTube and store it in Moodle.
     *
     * @param stdClass $user The Moodle user.
     * @return object Object with properties: channel (string) and status (int constant).
     */
    private function provision_new_channel(\stdClass $user): object {
        $handle = $this->api->build_channel_handle($user);
        if (!$handle) {
            return $this->result('', self::RESULT_EXISTING);
        }

        $token = $this->get_token();
        if (!$token) {
            return $this->result('', self::RESULT_EXISTING);
        }

        if (!$this->api->channel_exists($handle, $token)) {
            $displayname = $this->api->build_channel_displayname($user);
            $this->api->create_channel($handle, $displayname, $token);
        }

        if (!$this->api->channel_exists($handle, $token)) {
            return $this->result('', self::RESULT_EXISTING);
        }

        if (!$this->store_repository_instance($user, $handle)) {
            return $this->result('', self::RESULT_EXISTING);
        }

        return $this->result($handle, self::RESULT_AUTOCREATED);
    }

    /**
     * Check a stored channel name against PeerTube and create it if missing.
     *
     * @param stdClass $user    The Moodle user.
     * @param string   $channel The channel name stored in Moodle.
     * @return object Object with properties: channel (string) and status (int constant).
     */
    private function verify_existing_channel(\stdClass $user, string $channel): object {
        $token = $this->get_token();
        if (!$token || $this->api->channel_exists($channel, $token)) {
            return $this->result($channel, self::RESULT_EXISTING);
        }

        $displayname = $this->api->build_channel_displayname($user);
        $this->api->create_channel($channel, $displayname, $token);

        if ($this->api->channel_exists($channel, $token)) {
            return $this->result($channel, self::RESULT_CREATED_FROM_DB);
        }

        return $this->result($channel, self::RESULT_EXISTING);
    }

    /**
     * Store the channel as a personal repository instance for this user.
     *
     * @param stdClass $user   The Moodle user who owns the instance.
     * @param string   $handle The PeerTube channel handle to store.
     * @return bool True if the instance was stored.
     */
    private function store_repository_instance(\stdClass $user, string $handle): bool {
        global $DB;

        $repotypeid = $DB->get_field('repository', 'id', ['type' => 'peertubeoauth']);
        if (!$repotypeid) {
            return false;
        }

        $usercontext = context_user::instance($user->id);

        $instance               = new stdClass();
        $instance->name         = fullname($user);
        $instance->typeid       = $repotypeid;
        $instance->userid       = 0;
        $instance->contextid    = $usercontext->id;
        $instance->timecreated  = time();
        $instance->timemodified = time();
        $instance->readonly     = 0;
        $instanceid = $DB->insert_record('repository_instances', $instance);

        $config             = new stdClass();
        $config->instanceid = $instanceid;
        $config->name       = 'channelname';
        $config->value      = $handle;
        $DB->insert_record('repository_instance_config', $config);

        return true;
    }

    /**
     * Build the return value for the ensure_channel() call chain.
     *
     * @param string $channel The resolved channel name, possibly empty.
     * @param int    $status  One of the RESULT_* constants.
     * @return object Object with properties: channel (string) and status (int).
     */
    private function result(string $channel, int $status): object {
        return (object)['channel' => $channel, 'status' => $status];
    }
}
