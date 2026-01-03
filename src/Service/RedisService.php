<?php
namespace App\Service;

class RedisService
{
    private \Redis $redis;

    public function __construct()
    {
        $this->redis = new \Redis();
        $this->redis->connect('127.0.0.1', 6379);
    }

    public function set(string $key, $value, int $ttl = 0): bool
    {
        $jsonValue = json_encode($value);
        if ($ttl > 0) {
            return $this->redis->setex($key, $ttl, $jsonValue);
        }
        return $this->redis->set($key, $jsonValue);
    }

    public function get(string $key)
    {
        $value = $this->redis->get($key);
        return $value ? json_decode($value, true) : null;
    }

    public function delete(string $key): int
    {
        return $this->redis->del($key);
    }
}
