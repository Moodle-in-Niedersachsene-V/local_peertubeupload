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
 * PeerTube API client for local_peertubeupload.
 *
 * @package    local_peertubeupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @author     Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Minimal PeerTube API client used to authenticate as the shared
 * moderator account and upload videos.
 *
 * Reads its configuration from the repository_peertubeoauth admin
 * settings (component 'peertubeoauth') so that the moderator account
 * only needs to be configured once.
 *
 * @package    local_peertubeupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @author     Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_peertubeupload_api {
    /** @var string|null PeerTube base URL without trailing slash. */
    private $instanceurl;

    /**
     * Constructor.
     */
    public function __construct() {
        $url = get_config('peertubeoauth', 'instanceurl');
        $this->instanceurl = $url ? rtrim($url, '/') : null;
    }

    /**
     * Return whether the shared moderator account is fully configured.
     *
     * @return bool
     */
    public function is_configured(): bool {
        $username = get_config('peertubeoauth', 'fallbackusername');
        $password = get_config('peertubeoauth', 'fallbackpassword');
        return (bool)($this->instanceurl && $username && $password);
    }

    /**
     * Obtain a valid OAuth2 access token for the shared moderator account.
     *
     * Uses the PHP session as a cache to avoid re-authenticating on every
     * request. The cache key is shared with repository_peertubeoauth so
     * that only one token fetch is needed per session across both plugins.
     *
     * @return string|null Access token, or null if authentication fails.
     */
    public function get_access_token(): ?string {
        global $SESSION;

        if (!$this->is_configured()) {
            return null;
        }

        $username = get_config('peertubeoauth', 'fallbackusername');
        $password = get_config('peertubeoauth', 'fallbackpassword');

        $cachekey = 'repository_peertubeoauth_token_shared';
        if (!empty($SESSION->$cachekey)) {
            $cached = $SESSION->$cachekey;
            if (!empty($cached->expiry) && $cached->expiry > time() + 60) {
                return $cached->access_token;
            }
        }

        $clientdata = $this->api_call('/api/v1/oauth-clients/local', 'GET');
        if (!$clientdata || empty($clientdata->client_id) || empty($clientdata->client_secret)) {
            debugging('PeerTube upload: failed to fetch client credentials.', DEBUG_DEVELOPER);
            return null;
        }

        $postfields = [
            'client_id'     => $clientdata->client_id,
            'client_secret' => $clientdata->client_secret,
            'grant_type'    => 'password',
            'response_type' => 'code',
            'username'      => $username,
            'password'      => $password,
        ];

        $tokendata = $this->api_call('/api/v1/users/token', 'POST', $postfields);
        if (!$tokendata || empty($tokendata->access_token)) {
            debugging('PeerTube upload: token request failed.', DEBUG_DEVELOPER);
            return null;
        }

        $SESSION->$cachekey = (object)[
            'access_token' => $tokendata->access_token,
            'expiry'       => time() + (int)($tokendata->expires_in ?? 3600),
        ];

        return $tokendata->access_token;
    }

    /**
     * Resolve a PeerTube channel handle to its numeric channel ID.
     *
     * @param string $channelname The channel handle, e.g. 'moodle_531_mueller_maria'.
     * @param string $token       A valid OAuth2 bearer token.
     * @return int|null The numeric channel ID, or null if not found.
     */
    public function get_channel_id(string $channelname, string $token): ?int {
        $data = $this->api_call(
            '/api/v1/video-channels/' . rawurlencode($channelname),
            'GET',
            [],
            $token
        );
        if (!$data || empty($data->id)) {
            return null;
        }
        return (int)$data->id;
    }

    /**
     * Return whether a channel with the given handle exists on PeerTube.
     *
     * @param string $channelhandle The channel handle to check.
     * @param string $token         A valid OAuth2 bearer token.
     * @return bool
     */
    public function channel_exists(string $channelhandle, string $token): bool {
        $data = $this->api_call(
            '/api/v1/video-channels/' . rawurlencode($channelhandle),
            'GET',
            [],
            $token
        );
        return $data !== null && !empty($data->id);
    }

    /**
     * Create a new video channel under the shared moderator account.
     *
     * Uses Moodle's curl wrapper so that proxy settings and SSRF
     * protections apply. The JSON body is passed as a raw string to
     * prevent it being re-encoded as multipart/form-data.
     *
     * @param string $channelhandle URL-safe channel name, e.g. 'moodle_531_mueller_maria'.
     * @param string $displayname   Human-readable name shown on PeerTube.
     * @param string $token         A valid OAuth2 bearer token.
     * @return bool True on success.
     */
    public function create_channel(string $channelhandle, string $displayname, string $token): bool {
        if (!$this->instanceurl) {
            return false;
        }

        $body = json_encode([
            'name'        => $channelhandle,
            'displayName' => $displayname,
        ]);

        // Moodle's curl wrapper is used here to respect proxy settings and
        // SSRF protections. The JSON body is passed via CURLOPT_POSTFIELDS
        // as a raw string together with CURLOPT_CUSTOMREQUEST so that cURL
        // sends it as-is without re-encoding it as multipart/form-data.
        $curl = new \curl();
        $curl->setHeader([
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json',
            'Content-Length: ' . strlen($body),
        ]);

        $options = [
            'CURLOPT_RETURNTRANSFER' => true,
            'CURLOPT_TIMEOUT'        => 15,
            'CURLOPT_CUSTOMREQUEST'  => 'POST',
            'CURLOPT_POSTFIELDS'     => $body,
        ];

        $response = $curl->post(
            $this->instanceurl . '/api/v1/video-channels',
            $body,
            $options
        );

        if ($curl->get_errno()) {
            debugging(
                'PeerTube upload: create_channel cURL error ' . $curl->get_errno() . '.',
                DEBUG_DEVELOPER
            );
            return false;
        }

        $httpcode = (int)($curl->info['http_code'] ?? 0);
        if ($httpcode < 200 || $httpcode >= 300) {
            debugging(
                'PeerTube upload: create_channel HTTP ' . $httpcode . ': ' . $response . '.',
                DEBUG_DEVELOPER
            );
            return false;
        }

        return true;
    }

    /**
     * Build a canonical PeerTube channel handle for a Moodle user.
     *
     * Delegates to repository_peertubeoauth::build_channel_handle_for_user()
     * to keep the naming logic in one place.
     *
     * @param stdClass $user Moodle user object (needs firstname and lastname).
     * @return string|null Null if the school code is not configured.
     */
    public function build_channel_handle(\stdClass $user): ?string {
        global $CFG;

        $schoolcode = get_config('peertubeoauth', 'schoolcode');
        if (!$schoolcode) {
            return null;
        }
        if (!class_exists('repository_peertubeoauth')) {
            require_once($CFG->dirroot . '/repository/peertubeoauth/lib.php');
        }
        return repository_peertubeoauth::build_channel_handle_for_user($user, $schoolcode);
    }

    /**
     * Build a human-readable PeerTube channel display name.
     *
     * Delegates to repository_peertubeoauth::build_channel_displayname_for_user()
     * so that the naming logic lives in one place. The repository plugin
     * decides whether the real name or a pseudonym such as
     * "Lehrkraft 4711 (HUB)" is used, based on its own setting.
     *
     * @param stdClass $user Moodle user object (needs firstname and lastname).
     * @return string The display name shown for the channel on PeerTube.
     */
    public function build_channel_displayname(\stdClass $user): string {
        global $CFG;

        $schoolcode = get_config('peertubeoauth', 'schoolcode') ?: '';

        if (!class_exists('repository_peertubeoauth')) {
            require_once($CFG->dirroot . '/repository/peertubeoauth/lib.php');
        }

        return repository_peertubeoauth::build_channel_displayname_for_user($user, $schoolcode);
    }

    /**
     * Upload a video to PeerTube using the legacy single-request endpoint.
     *
     * The video is always uploaded with privacy=2 (Unlisted) so that it
     * is embeddable in Moodle but not publicly discoverable on PeerTube.
     *
     * @param string $filepath  Local path to the temporary video file.
     * @param string $filename  Original filename (used for MIME detection).
     * @param string $title     Video title (3–120 characters).
     * @param int    $channelid Numeric PeerTube channel ID.
     * @param string $token     A valid OAuth2 bearer token.
     * @return object Object with properties: success (bool), video (object|null), error (string|null).
     */
    public function upload_video(
        string $filepath,
        string $filename,
        string $title,
        int $channelid,
        string $token
    ): object {
        if (!$this->instanceurl) {
            return (object)['success' => false, 'video' => null, 'error' => 'no_instance_url'];
        }

        $curl = new curl();
        $curl->setHeader(['Authorization: Bearer ' . $token]);

        $postfields = [
            'videofile'       => new CURLFile(
                $filepath,
                mime_content_type($filepath) ?: 'video/mp4',
                $filename
            ),
            'channelId'       => $channelid,
            'name'            => $title,
            'privacy'         => 2,
            'commentsEnabled' => 0,
            'downloadEnabled' => 0,
            'waitTranscoding' => 0,
        ];

        $options = [
            'CURLOPT_RETURNTRANSFER' => true,
            'CURLOPT_TIMEOUT'        => 600,
        ];

        $response = $curl->post(
            $this->instanceurl . '/api/v1/videos/upload',
            $postfields,
            $options
        );

        if ($curl->get_errno()) {
            return (object)[
                'success' => false,
                'video'   => null,
                'error'   => 'curl_error_' . $curl->get_errno(),
            ];
        }

        $decoded  = json_decode($response);
        $httpcode = (int)($curl->info['http_code'] ?? 0);

        if ($httpcode < 200 || $httpcode >= 300 || empty($decoded->video)) {
            $detail = $decoded->detail ?? $decoded->error ?? $response;
            return (object)['success' => false, 'video' => null, 'error' => (string)$detail];
        }

        return (object)['success' => true, 'video' => $decoded->video, 'error' => null];
    }

    /**
     * Perform an API call against the PeerTube instance.
     *
     * For POST requests, the body is sent as application/x-www-form-urlencoded
     * using an explicitly encoded string (not an array) to prevent PHP's cURL
     * from switching to multipart/form-data, which PeerTube's OAuth2 endpoint
     * rejects.
     *
     * @param string      $path        API path, e.g. '/api/v1/users/token'.
     * @param string      $method      HTTP method: 'GET' or 'POST'.
     * @param array       $postfields  Fields for POST requests.
     * @param string|null $bearertoken Optional OAuth2 bearer token.
     * @return object|null Decoded JSON response, or null on failure.
     */
    private function api_call(
        string $path,
        string $method = 'GET',
        array $postfields = [],
        ?string $bearertoken = null
    ): ?object {
        if (!$this->instanceurl) {
            return null;
        }

        $curl = new curl();
        $options = [
            'CURLOPT_RETURNTRANSFER' => true,
            'CURLOPT_TIMEOUT'        => 15,
            'CURLOPT_SSL_VERIFYPEER' => true,
        ];

        if ($bearertoken) {
            $curl->setHeader(['Authorization: Bearer ' . $bearertoken]);
        }

        $url = $this->instanceurl . $path;

        if ($method === 'POST') {
            $curl->setHeader(['Content-Type: application/x-www-form-urlencoded']);
            $encoded  = http_build_query($postfields, '', '&', PHP_QUERY_RFC1738);
            $response = $curl->post($url, $encoded, $options);
        } else {
            $response = $curl->get($url, [], $options);
        }

        if ($curl->get_errno()) {
            debugging(
                'PeerTube upload: cURL error ' . $curl->get_errno() . ' for ' . $url . '.',
                DEBUG_DEVELOPER
            );
            return null;
        }

        $decoded = json_decode($response);
        return $decoded ?: null;
    }
}
