<?php

namespace Sublink\Models;

/**
 * TLS Configuration Model
 *
 * Represents TLS/SSL settings for proxy connections
 */
class TLSConfig {
    public bool $enabled = false;
    public ?string $server_name = null;
    public bool $insecure = false;
    public ?array $alpn = null;

    /**
     * Constructor
     *
     * @param bool $enabled Whether TLS is enabled
     * @param string|null $server_name SNI (Server Name Indication)
     * @param bool $insecure Skip certificate verification
     * @param array|null $alpn ALPN protocols
     */
    public function __construct(
        bool $enabled = false,
        ?string $server_name = null,
        bool $insecure = false,
        ?array $alpn = null
    ) {
        $this->enabled = $enabled;
        $this->server_name = $server_name;
        $this->insecure = $insecure;
        $this->alpn = $alpn;
    }

    /**
     * Convert to array
     *
     * @return array
     */
    public function toArray(): array {
        $result = [
            'enabled' => $this->enabled,
        ];

        if ($this->server_name !== null) {
            $result['server_name'] = $this->server_name;
        }

        if ($this->insecure) {
            $result['insecure'] = true;
        }

        if ($this->alpn !== null) {
            $result['alpn'] = $this->alpn;
        }

        return $result;
    }
}
