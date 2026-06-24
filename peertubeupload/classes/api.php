<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Minimal PeerTube API client used to authenticate as the shared
 * moderator account and upload videos.
 *
 * This intentionally re-implements the same OAuth2 token logic as
 * repository_peertubeoauth (rather than depending on that plugin
 * directly), since both plugins read their account configuration from
 * the SAME admin settings (component 'peertubeoauth') by design - the
 * moderator account is configured once, in the repository plugin's
 * admin settings, and reused here.
 *
 * @package local_peertubeupload
 */
class local_peertubeupload_api {

    /** @var string|null PeerTube base URL, no trailing slash. */
    private $instanceurl;

    public function __construct() {
        $url = get_config('peertubeoauth', 'instanceurl');
        $this->instanceurl = $url ? rtrim($url, '/') : null;
    }

    /**
     * Whether the shared moderator account is configured at all (instance
     * URL + username + password all set in repository_peertubeoauth's
     * admin settings).
     *
     * @return bool
     */
    public function is_configured(): bool {
        $username = get_config('peertubeoauth', 'fallbackusername');
        $password = get_config('peertubeoauth', 'fallbackpassword');
        return (bool)($this->instanceurl && $username && $password);
    }

    /**
     * Obtain a valid OAuth2 access token for the shared moderator
     * account, using the session as a cache.
     *
     * @return string|null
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
            debugging('PeerTube upload: failed to fetch client credentials', DEBUG_DEVELOPER);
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
            debugging('PeerTube upload: token request failed', DEBUG_DEVELOPER);
            return null;
        }

        $SESSION->$cachekey = (object)[
            'access_token' => $tokendata->access_token,
            'expiry'       => time() + (int)($tokendata->expires_in ?? 3600),
        ];

        return $tokendata->access_token;
    }

    /**
     * Resolve a PeerTube channel NAME (slug, e.g. "frau-mueller") to its
     * numeric channel ID, which the upload endpoint requires.
     *
     * @param string $channelname
     * @param string $token
     * @return int|null
     */
    public function get_channel_id(string $channelname, string $token): ?int {
        $data = $this->api_call('/api/v1/video-channels/' . rawurlencode($channelname),
            'GET', [], $token);
        if (!$data || empty($data->id)) {
            return null;
        }
        return (int)$data->id;
    }

    /**
     * Check whether a channel with the given handle already exists on
     * the PeerTube instance.
     *
     * @param string $channelhandle  e.g. 'gms-muster-mueller-maria'
     * @param string $token
     * @return bool
     */
    public function channel_exists(string $channelhandle, string $token): bool {
        $data = $this->api_call('/api/v1/video-channels/' . rawurlencode($channelhandle),
            'GET', [], $token);
        return $data !== null && !empty($data->id);
    }

    /**
     * Create a new video channel on the PeerTube instance under the
     * shared moderator account.
     *
     * Uses native PHP cURL (not Moodle's curl wrapper) because the
     * wrapper does not reliably pass a raw JSON string as the POST body -
     * it may re-encode it or add unwanted headers.
     *
     * @param string $channelhandle  URL-safe channel name, e.g. 'gms-muster-mueller-maria'
     * @param string $displayname    Human-readable name, e.g. 'Maria Mueller (GMS Muster)'
     * @param string $token          Bearer token for the moderator account
     * @return bool  true on success
     */
    public function create_channel(string $channelhandle, string $displayname, string $token): bool {
        if (!$this->instanceurl) {
            return false;
        }

        $body = json_encode([
            'name'        => $channelhandle,
            'displayName' => $displayname,
        ]);

        $ch = curl_init($this->instanceurl . '/api/v1/video-channels');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
                'Content-Length: ' . strlen($body),
            ],
        ]);

        $response = curl_exec($ch);
        $httpcode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlerror = curl_errno($ch);
        curl_close($ch);

        if ($curlerror) {
            debugging('PeerTube upload: create_channel cURL error ' . $curlerror, DEBUG_DEVELOPER);
            return false;
        }

        if ($httpcode < 200 || $httpcode >= 300) {
            debugging('PeerTube upload: create_channel HTTP ' . $httpcode . ' – ' . $response,
                DEBUG_DEVELOPER);
            return false;
        }

        return true;
    }

    /**
     * Build a canonical PeerTube channel handle for a Moodle user,
     * delegating to repository_peertubeoauth::build_channel_handle_for_user()
     * to keep the naming logic in one place.
     *
     * @param stdClass $user  Moodle user object (needs firstname, lastname)
     * @return string|null  null if school code is not configured
     */
    public function build_channel_handle(\stdClass $user): ?string {
        $schoolcode = get_config('peertubeoauth', 'schoolcode');
        if (!$schoolcode) {
            return null;
        }
        // Load the repository plugin class if not already loaded.
        global $CFG;
        if (!class_exists('repository_peertubeoauth')) {
            require_once($CFG->dirroot . '/repository/peertubeoauth/lib.php');
        }
        return repository_peertubeoauth::build_channel_handle_for_user($user, $schoolcode);
    }

    /**
     * Build a human-readable channel display name.
     * Format: {Firstname} {Lastname} ({Schoolcode})
     *
     * @param stdClass $user
     * @return string
     */
    public function build_channel_displayname(\stdClass $user): string {
        $schoolcode = get_config('peertubeoauth', 'schoolcode') ?: '';
        $name = trim($user->firstname . ' ' . $user->lastname);
        return $schoolcode ? $name . ' (' . strtoupper($schoolcode) . ')' : $name;
    }

    /**
     * Upload a video file to PeerTube using the "legacy" single-request
     * upload endpoint (simpler and sufficient for moderate file sizes;
     * the alternative "resumable" chunked protocol is not implemented
     * here to keep this plugin simple).
     *
     * @param string $filepath    Local path to the video file
     * @param string $filename    Original filename (for mimetype detection)
     * @param string $title       Video title (3-120 characters, enforced by PeerTube)
     * @param int    $channelid   Numeric PeerTube channel id
     * @param string $token       OAuth2 bearer token
     * @return object  ['success' => bool, 'video' => object|null, 'error' => string|null]
     */
    public function upload_video(string $filepath, string $filename, string $title,
            int $channelid, string $token): object {

        if (!$this->instanceurl) {
            return (object)['success' => false, 'video' => null, 'error' => 'no_instance_url'];
        }

        $curl = new curl();
        $curl->setHeader(['Authorization: Bearer ' . $token]);

        $postfields = [
            'videofile'        => new CURLFile($filepath, mime_content_type($filepath) ?: 'video/mp4', $filename),
            'channelId'        => $channelid,
            'name'             => $title,
            // Fixed privacy level: 2 = Unlisted. This plugin deliberately
            // does not expose a privacy choice in the form - all uploads
            // through this page are unlisted, matching the only privacy
            // level that is actually embeddable in Moodle (see
            // repository_peertubeoauth, which warns about private videos
            // being unplayable for anonymous viewers).
            'privacy'          => 2,
            'commentsEnabled'  => 0,
            'downloadEnabled'  => 0,
            'waitTranscoding'  => 0,
        ];

        $options = [
            'CURLOPT_RETURNTRANSFER' => true,
            // Generous timeout: legacy upload is a single blocking
            // request for the whole file, so this must outlast the
            // upload itself for larger videos.
            'CURLOPT_TIMEOUT'        => 600,
        ];

        $response = $curl->post($this->instanceurl . '/api/v1/videos/upload', $postfields, $options);

        if ($curl->get_errno()) {
            return (object)['success' => false, 'video' => null,
                'error' => 'curl_error_' . $curl->get_errno()];
        }

        $decoded = json_decode($response);

        $httpcode = (int)($curl->info['http_code'] ?? 0);
        if ($httpcode < 200 || $httpcode >= 300 || empty($decoded->video)) {
            $detail = $decoded->detail ?? $decoded->error ?? $response;
            return (object)['success' => false, 'video' => null, 'error' => (string)$detail];
        }

        return (object)['success' => true, 'video' => $decoded->video, 'error' => null];
    }

    /**
     * Perform a PeerTube API call (GET or POST with array body).
     *
     * @param string $path    API path, e.g. '/api/v1/users/token'
     * @param string $method  'GET' or 'POST'
     * @param array  $postfields
     * @param string|null $bearertoken
     * @return object|null
     */
    private function api_call(string $path, string $method = 'GET', array $postfields = [],
            ?string $bearertoken = null): ?object {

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
            // IMPORTANT: explicitly URL-encoded STRING, not an array -
            // see repository_peertubeoauth for the full explanation of
            // why passing an array here breaks PeerTube's OAuth2 token
            // endpoint (PHP's cURL switches to multipart/form-data).
            $encoded = http_build_query($postfields, '', '&', PHP_QUERY_RFC1738);
            $response = $curl->post($url, $encoded, $options);
        } else {
            $response = $curl->get($url, [], $options);
        }

        if ($curl->get_errno()) {
            debugging('PeerTube upload: cURL error ' . $curl->get_errno() . ' for ' . $url,
                DEBUG_DEVELOPER);
            return null;
        }

        $decoded = json_decode($response);
        return $decoded ?: null;
    }
}
