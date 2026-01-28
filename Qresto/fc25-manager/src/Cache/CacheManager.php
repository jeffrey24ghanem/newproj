<?php
namespace FC25Manager\Cache;

/**
 * Simple Cache Manager
 * In-memory caching with TTL support
 */
class CacheManager {
    private static array $cache = [];
    private static array $ttl = [];
    
    /**
     * Remember a value with caching
     */
    public static function remember(string $key, int $ttlSeconds, callable $callback) {
        // Check if cached and not expired
        if (self::has($key)) {
            return self::$cache[$key];
        }
        
        // Execute callback and cache result
        $value = $callback();
        self::put($key, $value, $ttlSeconds);
        
        return $value;
    }
    
    /**
     * Put value in cache
     */
    public static function put(string $key, $value, int $ttlSeconds): void {
        self::$cache[$key] = $value;
        self::$ttl[$key] = time() + $ttlSeconds;
    }
    
    /**
     * Get value from cache
     */
    public static function get(string $key, $default = null) {
        if (self::has($key)) {
            return self::$cache[$key];
        }
        
        return $default;
    }
    
    /**
     * Check if key exists and is not expired
     */
    public static function has(string $key): bool {
        if (!isset(self::$cache[$key])) {
            return false;
        }
        
        // Check if expired
        if (isset(self::$ttl[$key]) && time() > self::$ttl[$key]) {
            self::forget($key);
            return false;
        }
        
        return true;
    }
    
    /**
     * Remove key from cache
     */
    public static function forget(string $key): void {
        unset(self::$cache[$key], self::$ttl[$key]);
    }
    
    /**
     * Clear all cache
     */
    public static function flush(): void {
        self::$cache = [];
        self::$ttl = [];
    }
    
    /**
     * Clear expired entries
     */
    public static function clearExpired(): int {
        $cleared = 0;
        $now = time();
        
        foreach (self::$ttl as $key => $expiry) {
            if ($now > $expiry) {
                self::forget($key);
                $cleared++;
            }
        }
        
        return $cleared;
    }
    
    /**
     * Get cache statistics
     */
    public static function getStats(): array {
        return [
            'total_keys' => count(self::$cache),
            'memory_usage' => memory_get_usage(true),
            'expired_count' => self::clearExpired()
        ];
    }
}
