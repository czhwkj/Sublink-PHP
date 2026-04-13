<?php

namespace Sublink\Models;

use InvalidArgumentException;

/**
 * Transport Layer Configuration Model
 *
 * Represents transport layer settings (WebSocket, gRPC, HTTP/2, QUIC)
 */
class TransportConfig {
    public string $type;
    public ?string $path = null;
    public ?string $host = null;
    public ?string $service_name = null;
    public array $headers = [];

    /**
     * Constructor
     *
     * @param string $type Transport type (ws, grpc, http, quic)
     * @param string|null $path Path for WebSocket
     * @param string|null $host Host header
     * @param string|null $service_name Service name for gRPC
     * @param array $headers Custom headers
     */
    public function __construct(
        string $type,
        ?string $path = null,
        ?string $host = null,
        ?string $service_name = null,
        array $headers = []
    ) {
        $this->type = $type;
        $this->path = $path;
        $this->host = $host;
        $this->service_name = $service_name;
        $this->headers = $headers;
    }

    /**
     * Validate transport configuration
     *
     * @return bool
     * @throws InvalidArgumentException
     */
    public function validate(): bool {
        $validTypes = ['ws', 'grpc', 'http', 'quic', 'tcp'];

        if (!in_array($this->type, $validTypes)) {
            throw new InvalidArgumentException("Invalid transport type: {$this->type}");
        }

        // WebSocket requires path
        if ($this->type === 'ws' && $this->path === null) {
            throw new InvalidArgumentException("WebSocket transport requires path");
        }

        // gRPC requires service name
        if ($this->type === 'grpc' && $this->service_name === null) {
            throw new InvalidArgumentException("gRPC transport requires service_name");
        }

        return true;
    }

    /**
     * Convert to array
     *
     * @return array
     */
    public function toArray(): array {
        $result = [
            'type' => $this->type,
        ];

        if ($this->path !== null) {
            $result['path'] = $this->path;
        }

        if ($this->host !== null) {
            $result['host'] = $this->host;
        }

        if ($this->service_name !== null) {
            $result['service_name'] = $this->service_name;
        }

        if (!empty($this->headers)) {
            $result['headers'] = $this->headers;
        }

        return $result;
    }
}
