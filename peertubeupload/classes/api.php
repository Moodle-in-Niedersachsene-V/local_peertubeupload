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
