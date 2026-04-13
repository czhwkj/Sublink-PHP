<?php

namespace Sublink\Models;

use InvalidArgumentException;

/**
 * Proxy Node Model
 *
 * Unified proxy node representation for all protocols
 */
class ProxyNode {
    public string $type;
    public string $tag;
    public string $server;
    public int $server_port;
    public ?string $uuid = null;
    public ?string $password = null;
    public ?string $method = null;
    public ?TLSConfig $tls = null;
    public ?TransportConfig $transport = null;
    public ?string $flow = null;
    public array $extra = [];

    /**
     * Supported protocol types
     */
    private const VALID_TYPES = [
        'vmess',
        'vless',
        'shadowsocks',
        'trojan',
        'hysteria2',
        'tuic',
        'ss' // alias for shadowsocks
    ];

    /**
     * Validate proxy node configuration
     *
     * @return bool
     * @throws InvalidArgumentException
     */
    public function validate(): bool {
        // Validate protocol type
        if (!in_array($this->type, self::VALID_TYPES)) {
            throw new InvalidArgumentException("Invalid protocol type: {$this->type}");
        }

        // Normalize ss to shadowsocks
        if ($this->type === 'ss') {
            $this->type = 'shadowsocks';
        }

        // Validate tag (node name)
        if (empty($this->tag) || strlen($this->tag) > 256) {
            throw new InvalidArgumentException("Invalid node name: must be non-empty and max 256 characters");
        }

        // Validate server address
        if (!$this->isValidServer($this->server)) {
            throw new InvalidArgumentException("Invalid server address: {$this->server}");
        }

        // Validate port
        if ($this->server_port < 1 || $this->server_port > 65535) {
            throw new InvalidArgumentException("Invalid port number: {$this->server_port}");
        }

        // Protocol-specific validation
        $this->validateProtocolSpecific();

        // Validate TLS config if present
        if ($this->tls !== null && !($this->tls instanceof TLSConfig)) {
            throw new InvalidArgumentException("TLS config must be instance of TLSConfig");
        }

        // Validate transport config if present
        if ($this->transport !== null) {
            if (!($this->transport instanceof TransportConfig)) {
                throw new InvalidArgumentException("Transport config must be instance of TransportConfig");
            }
            $this->transport->validate();
        }

        return true;
    }

    /**
     * Validate server address (domain or IP)
     *
     * @param string $server
     * @return bool
     */
    private function isValidServer(string $server): bool {
        // Check if valid IP
        if (filter_var($server, FILTER_VALIDATE_IP)) {
            return true;
        }

        // Check if valid domain
        if (filter_var($server, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            return true;
        }

        return false;
    }

    /**
     * Protocol-specific validation
     *
     * @throws InvalidArgumentException
     */
    private function validateProtocolSpecific(): void {
        switch ($this->type) {
            case 'vmess':
            case 'vless':
                if (empty($this->uuid)) {
                    throw new InvalidArgumentException("{$this->type} requires uuid");
                }
                if (!$this->isValidUUID($this->uuid)) {
                    throw new InvalidArgumentException("Invalid UUID format");
                }
                break;

            case 'shadowsocks':
                if (empty($this->password)) {
                    throw new InvalidArgumentException("shadowsocks requires password");
                }
                if (empty($this->method)) {
                    throw new InvalidArgumentException("shadowsocks requires encryption method");
                }
                break;

            case 'trojan':
            case 'hysteria2':
                if (empty($this->password)) {
                    throw new InvalidArgumentException("{$this->type} requires password");
                }
                break;

            case 'tuic':
                if (empty($this->uuid)) {
                    throw new InvalidArgumentException("tuic requires uuid");
                }
                if (empty($this->password)) {
                    throw new InvalidArgumentException("tuic requires password");
                }
                break;
        }
    }

    /**
     * Validate UUID format
     *
     * @param string $uuid
     * @return bool
     */
    private function isValidUUID(string $uuid): bool {
        $pattern = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
        return preg_match($pattern, $uuid) === 1;
    }

    /**
     * Convert to array representation
     *
     * @return array
     */
    public function toArray(): array {
        $result = [
            'type' => $this->type,
            'tag' => $this->tag,
            'server' => $this->server,
            'server_port' => $this->server_port,
        ];

        if ($this->uuid !== null) {
            $result['uuid'] = $this->uuid;
        }

        if ($this->password !== null) {
            $result['password'] = $this->password;
        }

        if ($this->method !== null) {
            $result['method'] = $this->method;
        }

        if ($this->tls !== null) {
            $result['tls'] = $this->tls->toArray();
        }

        if ($this->transport !== null) {
            $result['transport'] = $this->transport->toArray();
        }

        if ($this->flow !== null) {
            $result['flow'] = $this->flow;
        }

        if (!empty($this->extra)) {
            $result['extra'] = $this->extra;
        }

        return $result;
    }

    /**
     * Generate unique key for deduplication
     *
     * @return string
     */
    public function getKey(): string {
        return md5($this->server . ':' . $this->server_port . ':' . $this->type);
    }
}
