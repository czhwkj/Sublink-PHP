<?php

namespace Sublink\Parsers\Protocols;

use Sublink\Models\ProxyNode;
use Sublink\Models\TLSConfig;
use Sublink\Models\TransportConfig;
use InvalidArgumentException;

/**
 * Trojan Protocol Parser
 *
 * Parses trojan:// URLs into unified ProxyNode format
 */
class TrojanParser {
    /**
     * Parse trojan URL
     *
     * @param string $url trojan:// URL
     * @return ProxyNode
     * @throws InvalidArgumentException
     */
    public function parse(string $url): ProxyNode {
        if (!$this->validate($url)) {
            throw new InvalidArgumentException("Invalid trojan URL format");
        }

        // Parse URL components
        $parsed = parse_url($url);
        if ($parsed === false) {
            throw new InvalidArgumentException("Failed to parse trojan URL");
        }

        // Extract password and server info
        $password = $parsed['user'] ?? '';
        $server = $parsed['host'] ?? '';
        $port = (int)($parsed['port'] ?? 443);

        // Parse query parameters
        $params = [];
        if (isset($parsed['query'])) {
            parse_str($parsed['query'], $params);
        }

        // Extract node name from fragment
        $name = isset($parsed['fragment']) ? urldecode($parsed['fragment']) : 'Unnamed';

        // Build ProxyNode
        $node = new ProxyNode();
        $node->type = 'trojan';
        $node->tag = $name;
        $node->server = $server;
        $node->server_port = $port;
        $node->password = urldecode($password);

        // Trojan always uses TLS
        $node->tls = $this->parseTLS($params);

        // Parse transport layer
        $node->transport = $this->parseTransport($params);

        // Validate
        $node->validate();

        return $node;
    }

    /**
     * Validate trojan URL format
     *
     * @param string $url
     * @return bool
     */
    public function validate(string $url): bool {
        return strpos($url, 'trojan://') === 0;
    }

    /**
     * Parse TLS configuration
     *
     * @param array $params
     * @return TLSConfig
     */
    private function parseTLS(array $params): TLSConfig {
        return new TLSConfig(
            enabled: true,
            server_name: $params['sni'] ?? $params['peer'] ?? null,
            insecure: (bool)($params['allowInsecure'] ?? false),
            alpn: isset($params['alpn']) ? explode(',', $params['alpn']) : null
        );
    }

    /**
     * Parse transport layer configuration
     *
     * @param array $params
     * @return TransportConfig|null
     */
    private function parseTransport(array $params): ?TransportConfig {
        $type = $params['type'] ?? 'tcp';

        if ($type === 'tcp') {
            return null;
        }

        switch ($type) {
            case 'ws':
                return new TransportConfig(
                    type: 'ws',
                    path: $params['path'] ?? '/',
                    host: $params['host'] ?? null,
                    headers: isset($params['host']) ? ['Host' => $params['host']] : []
                );

            case 'grpc':
                return new TransportConfig(
                    type: 'grpc',
                    service_name: $params['serviceName'] ?? $params['path'] ?? ''
                );

            default:
                return null;
        }
    }
}
