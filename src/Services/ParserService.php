<?php

namespace Sublink\Services;

use Sublink\Models\ProxyNode;
use Sublink\Parsers\Protocols\VmessParser;
use Sublink\Parsers\Protocols\VlessParser;
use Sublink\Parsers\Protocols\ShadowsocksParser;
use Sublink\Parsers\Protocols\TrojanParser;
use Sublink\Utils\Base64Decoder;
use GuzzleHttp\Client;
use InvalidArgumentException;

/**
 * Parser Service
 *
 * Unified service for parsing subscriptions and proxy URLs
 */
class ParserService {
    private Client $httpClient;
    private array $config;

    /**
     * Constructor
     *
     * @param array $config Parser configuration
     */
    public function __construct(array $config = []) {
        $this->config = $config;
        $this->httpClient = new Client([
            'timeout' => $config['timeout'] ?? 10,
            'headers' => [
                'User-Agent' => $config['user_agent'] ?? 'Sublink-PHP/1.0'
            ]
        ]);
    }

    /**
     * Parse subscription or single URL
     *
     * @param string $input Subscription URL or proxy URL
     * @return array Array of ProxyNode
     */
    public function parse(string $input): array {
        // Check if it's a proxy protocol URI (should be parsed directly, not fetched)
        $proxyProtocols = ['vmess://', 'vless://', 'ss://', 'trojan://', 'hysteria2://', 'tuic://'];
        foreach ($proxyProtocols as $protocol) {
            if (strpos($input, $protocol) === 0) {
                // Parse as direct content
                return $this->parseContent($input);
            }
        }

        // Check if it's a HTTP/HTTPS URL
        if (filter_var($input, FILTER_VALIDATE_URL) && (strpos($input, 'http://') === 0 || strpos($input, 'https://') === 0)) {
            // Fetch content
            $content = $this->fetchContent($input);
            return $this->parseContent($content);
        }

        // Parse as direct content
        return $this->parseContent($input);
    }

    /**
     * Parse multiple subscriptions
     *
     * @param array $inputs Array of subscription URLs or content
     * @return array Array of ProxyNode
     */
    public function parseMultiple(array $inputs): array {
        $allNodes = [];

        foreach ($inputs as $input) {
            try {
                $nodes = $this->parse($input);
                $allNodes = array_merge($allNodes, $nodes);
            } catch (\Exception $e) {
                // Log error and continue
                error_log("Failed to parse input: " . $e->getMessage());
            }
        }

        return $this->deduplicate($allNodes);
    }

    /**
     * Parse content string
     *
     * @param string $content Content to parse
     * @return array Array of ProxyNode
     */
    private function parseContent(string $content): array {
        // Try to detect format
        $format = $this->detectFormat($content);

        switch ($format) {
            case 'uri_list':
                return $this->parseUriList($content);

            case 'base64':
                $decoded = Base64Decoder::decode($content);
                return $this->parseContent($decoded);

            case 'clash_yaml':
                return $this->parseClashYaml($content);

            case 'singbox_json':
                return $this->parseSingboxJson($content);

            default:
                // Try as URI list
                return $this->parseUriList($content);
        }
    }

    /**
     * Detect content format
     *
     * @param string $content
     * @return string Format type
     */
    private function detectFormat(string $content): string {
        $trimmed = trim($content);

        // Check if JSON
        if (substr($trimmed, 0, 1) === '{' || substr($trimmed, 0, 1) === '[') {
            json_decode($trimmed);
            if (json_last_error() === JSON_ERROR_NONE) {
                return 'singbox_json';
            }
        }

        // Check if YAML (Clash)
        if (strpos($trimmed, 'proxies:') !== false || strpos($trimmed, 'Proxy:') !== false) {
            return 'clash_yaml';
        }

        // Check if Base64
        if (Base64Decoder::isValid($trimmed)) {
            return 'base64';
        }

        // Check if URI list
        if (preg_match('/^(vmess|vless|ss|trojan|hysteria2|tuic):\/\//m', $trimmed)) {
            return 'uri_list';
        }

        return 'unknown';
    }

    /**
     * Parse URI list
     *
     * @param string $content
     * @return array
     */
    private function parseUriList(string $content): array {
        $nodes = [];
        $lines = explode("\n", $content);

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || $line[0] === '#') {
                continue;
            }

            try {
                $node = $this->parseSingleUri($line);
                if ($node !== null) {
                    $nodes[] = $node;
                }
            } catch (\Exception $e) {
                error_log("Failed to parse URI: " . $e->getMessage());
            }
        }

        return $nodes;
    }

    /**
     * Parse single proxy URI
     *
     * @param string $uri
     * @return ProxyNode|null
     */
    private function parseSingleUri(string $uri): ?ProxyNode {
        // Detect protocol
        if (strpos($uri, 'vmess://') === 0) {
            $parser = new VmessParser();
            return $parser->parse($uri);
        }

        if (strpos($uri, 'vless://') === 0) {
            $parser = new VlessParser();
            return $parser->parse($uri);
        }

        if (strpos($uri, 'ss://') === 0) {
            $parser = new ShadowsocksParser();
            return $parser->parse($uri);
        }

        if (strpos($uri, 'trojan://') === 0) {
            $parser = new TrojanParser();
            return $parser->parse($uri);
        }

        // Unsupported protocol
        return null;
    }

    /**
     * Parse Clash YAML format
     *
     * @param string $content
     * @return array
     */
    private function parseClashYaml(string $content): array {
        // TODO: Implement YAML parsing
        // For now, return empty array
        return [];
    }

    /**
     * Parse Sing-box JSON format
     *
     * @param string $content
     * @return array
     */
    private function parseSingboxJson(string $content): array {
        // TODO: Implement JSON parsing
        // For now, return empty array
        return [];
    }

    /**
     * Fetch content from URL
     *
     * @param string $url
     * @return string
     */
    private function fetchContent(string $url): string {
        try {
            $response = $this->httpClient->get($url);
            return (string)$response->getBody();
        } catch (\Exception $e) {
            throw new InvalidArgumentException("Failed to fetch URL: " . $e->getMessage());
        }
    }

    /**
     * Deduplicate nodes
     *
     * @param array $nodes
     * @return array
     */
    private function deduplicate(array $nodes): array {
        $seen = [];
        $result = [];

        foreach ($nodes as $node) {
            $key = $node->getKey();
            if (!isset($seen[$key])) {
                $result[] = $node;
                $seen[$key] = true;
            }
        }

        return $result;
    }

    /**
     * Group nodes by country
     *
     * @param array $nodes
     * @return array
     */
    public function groupByCountry(array $nodes): array {
        $groups = [];

        foreach ($nodes as $node) {
            // Extract country code from tag
            $country = $this->extractCountry($node->tag);

            if (!isset($groups[$country])) {
                $groups[$country] = [];
            }

            $groups[$country][] = $node;
        }

        return $groups;
    }

    /**
     * Extract country code from node name
     *
     * @param string $tag
     * @return string
     */
    private function extractCountry(string $tag): string {
        // Common patterns: HK, US, JP, SG, TW, etc.
        if (preg_match('/\b([A-Z]{2})\b/', $tag, $matches)) {
            return $matches[1];
        }

        return 'Other';
    }
}
