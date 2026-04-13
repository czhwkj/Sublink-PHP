<?php

namespace Sublink\Storage;

/**
 * Storage Interface
 *
 * Unified interface for different storage backends
 */
interface StorageInterface {
    /**
     * Get value by key
     *
     * @param string $key
     * @return string|null
     */
    public function get(string $key): ?string;

    /**
     * Set value with optional TTL
     *
     * @param string $key
     * @param string $value
     * @param int|null $ttl Time to live in seconds
     * @return void
     */
    public function set(string $key, string $value, ?int $ttl = null): void;

    /**
     * Delete key
     *
     * @param string $key
     * @return void
     */
    public function delete(string $key): void;

    /**
     * Check if key exists
     *
     * @param string $key
     * @return bool
     */
    public function exists(string $key): bool;
}
