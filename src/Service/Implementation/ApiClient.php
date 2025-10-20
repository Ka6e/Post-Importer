<?php

namespace App\Service\Implementation;

use App\Service\Interface\IApiClient;
use GuzzleHttp\Pool;
use GuzzleHttp\Client;


class ApiClient implements IApiClient
{
    private const BASE_URL = "https://proof.moneymediagroup.co.uk/api";
    private const MAX_ATTEMPTS = 5;
    private Client $client;
    private array $proxies = [];

    public function __construct()
    {
        $this->client = new Client([
            'verify' => false,
            'http_errors' => false,
            'timeout' => 10,
            'connect_timeout' => 5,
        ]);
        $proxiesEnv = $_ENV['PROXIES'] ?? '';
        $this->proxies = array_filter(array_map('trim', explode(',', $proxiesEnv)));
    }

    public function fetchByPages(array $pages): array
    {
        $results = [];
        $maxAttempts = self::MAX_ATTEMPTS;

        $pagesWithAttempts = array_map(fn($page) => [$page, 1], $pages);

        while (!empty($pagesWithAttempts)) {
            $failedPages = [];

            $requests = function ($pagesWithAttempts) {
                foreach ($pagesWithAttempts as $i => [$page, $attempt]) {
                    $proxyPair = $this->getProxyPair($i);
                    $proxy = $proxyPair[($attempt - 1) % count($proxyPair)];

                    yield function () use ($page, $proxy) {
                        return $this->client->getAsync(self::BASE_URL . "/posts", [
                            'query' => ['page' => $page],
                            'proxy' => $proxy,
                        ])->then(
                            function ($response) use ($page) {
                                $status = $response->getStatusCode();
                                if ($status >= 400) {
                                    throw new \Exception("Retry needed");
                                }
                                return $response;
                            }
                        );
                    };
                }
            };

            $pool = new Pool($this->client, $requests($pagesWithAttempts), [
                'concurrency' => 300,
                'fulfilled' => function ($response, $index) use (&$results, $pagesWithAttempts, &$failedPages) {
                    [$page, $attempt] = $pagesWithAttempts[$index];
                    $data = json_decode($response->getBody()->getContents(), true);
                    if ($data !== null) {
                        $results[$page] = $data;
                    } else {
                        $failedPages[] = [$page, $attempt + 1];
                    }
                },
                'rejected' => function ($reason, $index) use (&$failedPages, $pagesWithAttempts) {
                    [$page, $attempt] = $pagesWithAttempts[$index];
                    if ($attempt < ApiClient::MAX_ATTEMPTS) {
                        $failedPages[] = [$page, $attempt + 1];
                    }
                },
            ]);

            $pool->promise()->wait();

            gc_collect_cycles();
            gc_mem_caches();

            $pagesWithAttempts = $failedPages;

            if (!empty($pagesWithAttempts)) {
                usleep(10000);
            }
        }

        return $results;
    }

    public function fetchByIds(array $ids): array
    {
        $results = [];
        $maxAttempts = self::MAX_ATTEMPTS;

        $idsWithAttemps = array_map(fn($id) => [$id, 1], $ids);

        while (!empty($idsWithAttemps)) {
            $failedIds = [];

            $requests = function ($idsWithAttempts) {
                foreach ($idsWithAttempts as $i => [$id, $attempt]) {
                    $proxyPair = $this->getProxyPair($i);
                    $proxy = $proxyPair[($attempt - 1) % count($proxyPair)];

                    yield function () use ($id, $attempt, $proxy) {
                        return $this->client->getAsync(self::BASE_URL . "/post/{$id}", [
                            'proxy' => $proxy
                        ])->then(
                            function ($response) use ($id, $attempt) {
                                $status = $response->getStatusCode();
                                if ($status >= 400 && $attempt < self::MAX_ATTEMPTS) {
                                    throw new \Exception("Retry needed");
                                }
                                return $response;
                            }
                        );
                    };
                }
            };

            $pool = new Pool($this->client, $requests($idsWithAttemps), [
                'concurrency' => 300,
                'fulfilled' => function ($response, $index) use (&$results, $idsWithAttemps, &$failedIds) {
                    [$id, $attempt] = $idsWithAttemps[$index];
                    $data = json_decode($response->getBody()->getContents(), true);
                    if ($data !== null) {
                        $results[$id] = $data;
                    } else {
                        $failedIds[] = [$id, $attempt + 1];
                    }
                },
                'rejected' => function ($reason, $index) use (&$failedIds, $idsWithAttemps) {
                    [$id, $attempt] = $idsWithAttemps[$index];
                    if ($attempt < ApiClient::MAX_ATTEMPTS) {
                        $failedIds[] = [$id, $attempt + 1];
                    }
                },
            ]);

            $pool->promise()->wait();

            gc_collect_cycles();
            gc_mem_caches();

            $idsWithAttemps = $failedIds;

            if (!empty($idsWithAttemps)) {
                usleep(10000);
            }
        }

        return $results;
    }

    private function getProxyPair(int $index): array
    {
        $i = $index % 10;
        return [$this->proxies[$i], $this->proxies[$i + 10]];
    }
}
