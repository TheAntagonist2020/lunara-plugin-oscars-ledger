<?php
/**
 * A stand-in for the part of WordPress that asks several addresses at the same time. The test gives
 * the answers with the function tmdb($url): array(code, body), or null when the line fails.
 */

namespace WpOrg\Requests;

class Response {
    public $status_code;
    public $body;
}

class Requests {
    public static $most = 0; // Questions at the same time.

    public static function request_multiple($requests, $options = array()) {
        self::$most = max(self::$most, count($requests));
        return array_map(function ($request) {
            $came = \tmdb($request['url']);
            if ($came === null) {
                return new \Exception('Timed out');
            }
            $response = new Response();
            list($response->status_code, $response->body) = $came;
            return $response;
        }, $requests);
    }
}
