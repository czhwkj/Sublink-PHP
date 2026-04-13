<?php

namespace Sublink\Parsers\Protocols;

use Sublink\Models\ProxyNode;
use Sublink\Models\TLSConfig;
use Sublink\Models\TransportConfig;
use InvalidArgumentException;

/**
 * VLESS Protocol Parser
 *
 * Parses vless:// URLs into unified ProxyNode format
 */
class VlessParser {
    /**
     * Parse vless URL
     *
     * @param string $url vless:// URL
     * @return ProxyNode
     * @throws InvalidArgumentException
     */
    public function parse(string $url): ProxyNode {
        if (!$this->validate($url)) {
            throw new InvalidArgumentException("Invalid vless URL format");
        }

        // Parse URL components
        $parsed = parse_url($url);
        if ($parsed === false) {
            throw new InvalidArgumentException("Failed to parse vless URL");
        }

        // Extract UUID and server info
        $uuid = $parsed['user'] ?? '';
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
        $node->type = 'vless';
        $node->tag = $name;
        $node->server = $server;
        $node->server_port = $port;
        $node->uuid = urldecode($uuid);

        // Parse flow control
        if (isset($params['flow'])) {
            $node->flow = $params['flow'];
        }

        // Parse TLS configuration
        $node->tls = $this->parseTLS($params);

        // Parse transport layer
        $node->transport = $this->parseTransport($params);

        // Validate
        $node->validate();

        return $node;
    }

    /**
     * Validate vless URL format
     *
     * @param string $url
     * @return bool
     */
    public function validate(string $url): bool {
        return strpos($url, 'vless://') === 0;
    }

    /**
     * Parse TLS configuration
     *
     * @param array $params
     * @return TLSConfig|null
     */
    private function parseTLS(array $params): ?TLSConfig {
        $security = $params['security'] ?? '';

        if (empty($security) || $security === 'none') {
            return null;
        }

        return new TLSConfig(
            enabled: $security === 'tls' || $security === 'reality',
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

            case 'http':
            case 'h2':
                return new TransportConfig(
                    type: 'http',
                    path: $params['path'] ?? '/',
                    host: $params['host'] ?? null
                );

            default:
                return null;
        }
    }
}
