<?php

namespace Sublink\Parsers\Protocols;

use Sublink\Models\ProxyNode;
use Sublink\Models\TransportConfig;
use Sublink\Utils\Base64Decoder;
use InvalidArgumentException;

/**
 * Shadowsocks Protocol Parser
 *
 * Parses ss:// URLs (SIP002 and Legacy formats) into unified ProxyNode format
 */
class ShadowsocksParser {
    /**
     * Parse shadowsocks URL
     *
     * @param string $url ss:// URL
     * @return ProxyNode
     * @throws InvalidArgumentException
     */
    public function parse(string $url): ProxyNode {
        if (!$this->validate($url)) {
            throw new InvalidArgumentException("Invalid shadowsocks URL format");
        }

        // Remove ss:// prefix
        $urlBody = substr($url, 5);

        // Try SIP002 format first
        if (strpos($urlBody, '@') !== false) {
            return $this->parseSIP002($urlBody);
        }

        // Try Legacy format
        return $this->parseLegacy($urlBody);
    }

    /**
     * Parse SIP002 format
     * Format: ss://base64(method:password)@host:port#name
     *
     * @param string $urlBody
     * @return ProxyNode
     */
    private function parseSIP002(string $urlBody): ProxyNode {
        // Extract fragment (node name)
        $parts = explode('#', $urlBody, 2);
        $mainPart = $parts[0];
        $name = isset($parts[1]) ? urldecode($parts[1]) : 'Unnamed';

        // Split userinfo and server info
        $atPos = strrpos($mainPart, '@');
        $userInfoEncoded = substr($mainPart, 0, $atPos);
        $serverInfo = substr($mainPart, $atPos + 1);

        // Decode userinfo
        $userInfo = Base64Decoder::decode($userInfoEncoded);
        $colonPos = strpos($userInfo, ':');
        $method = substr($userInfo, 0, $colonPos);
        $password = substr($userInfo, $colonPos + 1);

        // Parse server info
        $serverParts = $this->parseServerInfo($serverInfo);
        $server = $serverParts['host'];
        $port = $serverParts['port'];

        // Build ProxyNode
        $node = new ProxyNode();
        $node->type = 'shadowsocks';
        $node->tag = $name;
        $node->server = $server;
        $node->server_port = $port;
        $node->method = $method;
        $node->password = $password;

        // Parse plugin if present
        if (isset($serverParts['plugin'])) {
            $node->transport = $this->parsePlugin($serverParts['plugin']);
        }

        $node->validate();
        return $node;
    }

    /**
     * Parse Legacy format
     * Format: ss://base64(method:password@host:port)#name
     *
     * @param string $urlBody
     * @return ProxyNode
     */
    private function parseLegacy(string $urlBody): ProxyNode {
        // Extract fragment
        $parts = explode('#', $urlBody, 2);
        $encoded = $parts[0];
        $name = isset($parts[1]) ? urldecode($parts[1]) : 'Unnamed';

        // Decode
        $decoded = Base64Decoder::decode($encoded);

        // Parse method:password@host:port
        $atPos = strrpos($decoded, '@');
        $methodPassword = substr($decoded, 0, $atPos);
        $serverPort = substr($decoded, $atPos + 1);

        // Extract method and password
        $colonPos = strpos($methodPassword, ':');
        $method = substr($methodPassword, 0, $colonPos);
        $password = substr($methodPassword, $colonPos + 1);

        // Extract server and port
        $lastColon = strrpos($serverPort, ':');
        $server = substr($serverPort, 0, $lastColon);
        $port = (int)substr($serverPort, $lastColon + 1);

        // Build ProxyNode
        $node = new ProxyNode();
        $node->type = 'shadowsocks';
        $node->tag = $name;
        $node->server = $server;
        $node->server_port = $port;
        $node->method = $method;
        $node->password = $password;

        $node->validate();
        return $node;
    }

    /**
     * Parse server info (host:port or [ipv6]:port)
     *
     * @param string $serverInfo
     * @return array
     */
    private function parseServerInfo(string $serverInfo): array {
        $result = [
            'host' => '',
            'port' => 443,
            'plugin' => null
        ];

        // Check for IPv6
        if (strpos($serverInfo, '[') === 0) {
            $closeBracket = strpos($serverInfo, ']');
            $result['host'] = substr($serverInfo, 1, $closeBracket - 1);
            $portPart = substr($serverInfo, $closeBracket + 2);
        } else {
            $lastColon = strrpos($serverInfo, ':');
            $result['host'] = substr($serverInfo, 0, $lastColon);
            $portPart = substr($serverInfo, $lastColon + 1);
        }

        // Parse port and plugin
        $questionMark = strpos($portPart, '?');
        if ($questionMark !== false) {
            $result['port'] = (int)substr($portPart, 0, $questionMark);
            $queryStr = substr($portPart, $questionMark + 1);
            parse_str($queryStr, $params);
            if (isset($params['plugin'])) {
                $result['plugin'] = $params['plugin'];
            }
        } else {
            $result['port'] = (int)$portPart;
        }

        return $result;
    }

    /**
     * Parse plugin string
     *
     * @param string $pluginStr
     * @return TransportConfig|null
     */
    private function parsePlugin(string $pluginStr): ?TransportConfig {
        $parts = explode(';', $pluginStr);
        $pluginName = $parts[0];

        if ($pluginName === 'obfs' || $pluginName === 'simple-obfs') {
            $opts = [];
            for ($i = 1; $i < count($parts); $i++) {
                $kv = explode('=', $parts[$i], 2);
                if (count($kv) === 2) {
                    $opts[$kv[0]] = $kv[1];
                }
            }

            $type = $opts['obfs'] ?? 'http';
            return new TransportConfig(
                type: 'http',
                path: $opts['path'] ?? '/',
                host: $opts['obfs-host'] ?? 'www.bing.com'
            );
        }

        return null;
    }

    /**
     * Validate shadowsocks URL format
     *
     * @param string $url
     * @return bool
     */
    public function validate(string $url): bool {
        return strpos($url, 'ss://') === 0;
    }
}
