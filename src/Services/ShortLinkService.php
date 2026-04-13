<?php

namespace Sublink\Services;

use Sublink\Storage\StorageInterface;
use InvalidArgumentException;

/**
 * Short Link Service
 *
 * Manages short link creation and resolution
 */
class ShortLinkService {
    private StorageInterface $storage;
    private int $codeLength;
    private int $maxRetry;
    private int $defaultTtl;

    private const CHARS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';

    /**
     * Constructor
     *
     * @param StorageInterface $storage
     * @param array $config
     */
    public function __construct(StorageInterface $storage, array $config = []) {
        $this->storage = $storage;
        $this->codeLength = $config['code_length'] ?? 7;
        $this->maxRetry = $config['max_retry'] ?? 10;
        $this->defaultTtl = $config['default_ttl'] ?? 2592000; // 30 days
    }

    /**
     * Create short link
     *
     * @param string $longUrl Original URL
     * @param string|null $customCode Custom short code
     * @param int|null $ttl Time to live in seconds
     * @return string Short code
     * @throws InvalidArgumentException
     */
    public function create(string $longUrl, ?string $customCode = null, ?int $ttl = null): string {
        // Validate URL
        if (!filter_var($longUrl, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException("Invalid URL format");
        }

        // Use custom code or generate one
        $shortCode = $customCode ?? $this->generateShortCode();

        // Validate custom code
        if ($customCode !== null) {
            if (!$this->isValidCode($customCode)) {
                throw new InvalidArgumentException("Invalid short code format");
            }

            if ($this->storage->exists($shortCode)) {
                throw new InvalidArgumentException("Short code already exists");
            }
        } else {
            // Handle collision for generated codes
            $retry = 0;
            while ($this->storage->exists($shortCode) && $retry < $this->maxRetry) {
                $shortCode = $this->generateShortCode();
                $retry++;
            }

            if ($retry >= $this->maxRetry) {
                throw new InvalidArgumentException("Failed to generate unique short code");
            }
        }

        // Store mapping
        $data = json_encode([
            'original_url' => $longUrl,
            'created_at' => time(),
            'access_count' => 0
        ]);

        $this->storage->set($shortCode, $data, $ttl ?? $this->defaultTtl);

        return $shortCode;
    }

    /**
     * Resolve short link
     *
     * @param string $shortCode
     * @return string|null Original URL
     */
    public function resolve(string $shortCode): ?string {
        $data = $this->storage->get($shortCode);

        if ($data === null) {
            return null;
        }

        $decoded = json_decode($data, true);

        // Update access count
        $decoded['access_count'] = ($decoded['access_count'] ?? 0) + 1;
        $this->storage->set($shortCode, json_encode($decoded));

        return $decoded['original_url'] ?? null;
    }

    /**
     * Generate random short code
     *
     * @return string
     */
    private function generateShortCode(): string {
        $code = '';
        $max = strlen(self::CHARS) - 1;

        for ($i = 0; $i < $this->codeLength; $i++) {
            $code .= self::CHARS[random_int(0, $max)];
        }

        return $code;
    }

    /**
     * Validate short code format
     *
     * @param string $code
     * @return bool
     */
    private function isValidCode(string $code): bool {
        return preg_match('/^[a-zA-Z0-9]{3,20}$/', $code) === 1;
    }

    /**
     * Delete short link
     *
     * @param string $shortCode
     * @return void
     */
    public function delete(string $shortCode): void {
        $this->storage->delete($shortCode);
    }

    /**
     * Get short link info
     *
     * @param string $shortCode
     * @return array|null
     */
    public function getInfo(string $shortCode): ?array {
        $data = $this->storage->get($shortCode);

        if ($data === null) {
            return null;
        }

        return json_decode($data, true);
    }
}
