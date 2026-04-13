<?php

namespace Sublink\Parsers\Protocols;

use Sublink\Models\ProxyNode;
use Sublink\Models\TLSConfig;
use Sublink\Models\TransportConfig;
use Sublink\Utils\Base64Decoder;
use InvalidArgumentException;

/**
 * VMess Protocol Parser
 *
 * Parses vmess:// URLs into unified ProxyNode format
 */
class VmessParser {
    /**
     * Parse vmess URL
     *
     * @param string $url vmess:// URL
     * @return ProxyNode
     * @throws InvalidArgumentException
     */
    public function parse(string $url): ProxyNode {
        // Validate URL format
        if (!$this->validate($url)) {
            throw new InvalidArgumentException("Invalid vmess URL format");
        }

        // Remove vmess:// prefix
        $base64 = substr($url, 8);

        // Decode Base64
        $json = Base64Decoder::decode($base64);
        $config = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new InvalidArgumentException("Failed to parse vmess JSON: " . json_last_error_msg());
        }

        // Build ProxyNode
        $node = new ProxyNode();
        $node->type = 'vmess';
        $node->tag = $config['ps'] ?? 'Unnamed';
        $node->server = $config['add'];
        $node->server_port = (int)($config['port'] ?? 443);
        $node->uuid = $config['id'];

        // Parse TLS configuration
        $node->tls = $this->parseTLS($config);

        // Parse transport layer
        $node->transport = $this->parseTransport($config);

        // Validate
        $node->validate();

        return $node;
    }

    /**
     * Validate vmess URL format
     *
     * @param string $url
     * @return bool
     */
    public function validate(string $url): bool {
        return strpos($url, 'vmess://') === 0;
    }

    /**
     * Parse TLS configuration
     *
     * @param array $config
     * @return TLSConfig|null
     */
    private function parseTLS(array $config): ?TLSConfig {
        $tls = $config['tls'] ?? '';

        if (empty($tls) || $tls === 'none') {
            return null;
        }

        return new TLSConfig(
            enabled: true,
            server_name: $config['sni'] ?? $config['host'] ?? $config['add'],
            insecure: (bool)($config['skip-cert-verify'] ?? false),
            alpn: isset($config['alpn']) ? explode(',', $config['alpn']) : null
        );
    }

    /**
     * Parse transport layer configuration
     *
     * @param array $config
     * @return TransportConfig|null
     */
    private function parseTransport(array $config): ?TransportConfig {
        $network = $config['net'] ?? 'tcp';

        if ($network === 'tcp') {
            return null;
        }

        switch ($network) {
            case 'ws':
                return new TransportConfig(
                    type: 'ws',
                    path: $config['path'] ?? '/',
                    host: $config['host'] ?? null,
                    headers: isset($config['host']) ? ['Host' => $config['host']] : []
                );

            case 'grpc':
                return new TransportConfig(
                    type: 'grpc',
                    service_name: $config['path'] ?? $config['serviceName'] ?? ''
                );

            case 'http':
            case 'h2':
                return new TransportConfig(
                    type: 'http',
                    path: $config['path'] ?? '/',
                    host: $config['host'] ?? null
                );

            case 'quic':
                return new TransportConfig(
                    type: 'quic',
                    service_name: $config['path'] ?? ''
                );

            default:
                return null;
        }
    }
}
