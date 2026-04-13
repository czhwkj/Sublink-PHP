<?php

namespace Sublink\Storage;

use Predis\Client;

/**
 * Redis Storage Adapter
 *
 * Implements storage using Redis
 */
class RedisAdapter implements StorageInterface {
    private Client $client;
    private string $prefix;

    /**
     * Constructor
     *
     * @param array $config Redis configuration
     */
    public function __construct(array $config = []) {
        $this->client = new Client([
            'scheme' => $config['scheme'] ?? 'tcp',
            'host' => $config['host'] ?? '127.0.0.1',
            'port' => $config['port'] ?? 6379,
            'password' => $config['password'] ?? null,
            'database' => $config['database'] ?? 0,
        ]);

        $this->prefix = $config['prefix'] ?? 'sublink:';
    }

    /**
     * Get value by key
     *
     * @param string $key
     * @return string|null
     */
    public function get(string $key): ?string {
        $value = $this->client->get($this->prefix . $key);
        return $value;
    }

    /**
     * Set value with optional TTL
     *
     * @param string $key
     * @param string $value
     * @param int|null $ttl
     * @return void
     */
    public function set(string $key, string $value, ?int $ttl = null): void {
        $fullKey = $this->prefix . $key;

        if ($ttl !== null) {
            $this->client->setex($fullKey, $ttl, $value);
        } else {
            $this->client->set($fullKey, $value);
        }
    }

    /**
     * Delete key
     *
     * @param string $key
     * @return void
     */
    public function delete(string $key): void {
        $this->client->del($this->prefix . $key);
    }

    /**
     * Check if key exists
     *
     * @param string $key
     * @return bool
     */
    public function exists(string $key): bool {
        return (bool)$this->client->exists($this->prefix . $key);
    }
}
