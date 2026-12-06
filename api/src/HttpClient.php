<?php
declare(strict_types=1);

/**
 * Lightweight parallel HTTP client using curl_multi_* (with stream fallback).
 */

namespace EsportesNaTv;

final class HttpClient
{
    public const MOBILE_UA = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Mobile Safari/537.36';

    /**
     * Fetch a single URL. Returns body string on HTTP 2xx, or null on failure.
     */
    public static function get(
        string $url,
        string $accept = 'text/html,application/xhtml+xml,application/json;q=0.9,*/*;q=0.8',
        int $timeout = 12,
        string $userAgent = self::MOBILE_UA
    ): ?string {
        $res = self::getMulti(['single' => ['url' => $url, 'accept' => $accept, 'timeout' => $timeout, 'ua' => $userAgent]]);
        return $res['single']['body'] ?? null;
    }

    /**
     * Fetch multiple URLs in parallel.
     *
     * @param array<string, array{url:string,accept?:string,timeout?:int,ua?:string}> $requests
     * @return array<string, array{ok:bool,status:int,body:?string,error:?string}>
     */
    public static function getMulti(array $requests): array
    {
        if (count($requests) === 0) {
            return [];
        }

        if (!function_exists('curl_multi_init')) {
            return self::getMultiStreamFallback($requests);
        }

        $mh = curl_multi_init();
        $handles = [];
        $results = [];

        foreach ($requests as $key => $req) {
            $ch = curl_init();
            $accept = $req['accept'] ?? 'text/html,application/xhtml+xml,application/json;q=0.9,*/*;q=0.8';
            $timeout = (int) ($req['timeout'] ?? 12);
            $ua = $req['ua'] ?? self::MOBILE_UA;

            curl_setopt_array($ch, [
                CURLOPT_URL => $req['url'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => min(8, $timeout),
                CURLOPT_ENCODING => '', // Auto gzip/deflate
                CURLOPT_HTTPHEADER => [
                    'Accept: ' . $accept,
                    'Accept-Language: pt-BR,pt;q=0.9,en;q=0.8',
                ],
                CURLOPT_USERAGENT => $ua,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[$key] = $ch;
        }

        $running = null;
        do {
            $status = curl_multi_exec($mh, $running);
            if ($running > 0 && $status === CURLM_OK) {
                curl_multi_select($mh, 0.2);
            }
        } while ($running > 0 && $status === CURLM_OK);

        foreach ($handles as $key => $ch) {
            $body = curl_multi_getcontent($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            $ok = $err === '' && $code >= 200 && $code < 300 && is_string($body) && $body !== '';

            $results[$key] = [
                'ok' => $ok,
                'status' => $code,
                'body' => $ok ? $body : null,
                'error' => $ok ? null : ($err !== '' ? $err : "HTTP {$code}"),
            ];

            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }

        curl_multi_close($mh);
        return $results;
    }

    /**
     * @param array<string, array{url:string,accept?:string,timeout?:int,ua?:string}> $requests
     * @return array<string, array{ok:bool,status:int,body:?string,error:?string}>
     */
    private static function getMultiStreamFallback(array $requests): array
    {
        $results = [];
        foreach ($requests as $key => $req) {
            $accept = $req['accept'] ?? 'text/html,application/xhtml+xml,application/json;q=0.9,*/*;q=0.8';
            $timeout = (int) ($req['timeout'] ?? 12);
            $ua = $req['ua'] ?? self::MOBILE_UA;

            $ctx = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'timeout' => $timeout,
                    'header' => "User-Agent: {$ua}\r\nAccept: {$accept}\r\nAccept-Language: pt-BR,pt;q=0.9\r\n",
                ],
            ]);
            $body = @file_get_contents($req['url'], false, $ctx);
            $ok = is_string($body) && $body !== '';
            $results[$key] = [
                'ok' => $ok,
                'status' => $ok ? 200 : 0,
                'body' => $ok ? $body : null,
                'error' => $ok ? null : 'Falha na requisição HTTP',
            ];
        }
        return $results;
    }
}
