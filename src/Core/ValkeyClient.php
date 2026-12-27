<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Klien ringan Valkey/Redis dengan dukungan TLS + CA certificate (self-signed Altare).
 * Otomatis memakai ekstensi ext-redis bila tersedia; jika belum terpasang, memakai
 * protokol RESP2 native melalui stream socket TLS sehingga tidak butuh package tambahan.
 *
 * Seluruh operasi bersifat fail-safe: jika Valkey down, aplikasi tetap berjalan.
 */
final class ValkeyClient
{
    private static ?self $instance = null;
    private static int $disabledUntil = 0;

    private bool $enabled;
    private string $host;
    private int $port;
    private string $username;
    private string $password;
    private bool $useTls;
    private string $caCertPath;
    private float $timeout;
    private ?string $lastError = null;

    /** @var object|null Instance \Redis jika ext-redis aktif */
    private ?object $extRedis = null;
    /** @var resource|null Stream socket RESP2 fallback */
    private $socket = null;

    private function __construct()
    {
        $enabledFlag = strtolower(trim(Env::get('VALKEY_ENABLED', '0')));
        $this->enabled = in_array($enabledFlag, ['1', 'true', 'yes', 'on'], true);

        $url = trim(Env::get('VALKEY_URL', ''));
        $parsed = $url !== '' ? parse_url($url) : false;

        if (is_array($parsed) && !empty($parsed['host'])) {
            $scheme = strtolower((string) ($parsed['scheme'] ?? 'redis'));
            $this->host = (string) $parsed['host'];
            $this->port = isset($parsed['port']) ? (int) $parsed['port'] : 6379;
            $this->username = isset($parsed['user']) ? urldecode((string) $parsed['user']) : '';
            $this->password = isset($parsed['pass']) ? urldecode((string) $parsed['pass']) : '';
            $this->useTls = ($scheme === 'rediss' || $scheme === 'tls');
        } else {
            $this->host = trim(Env::get('VALKEY_HOST', ''));
            $this->port = (int) Env::get('VALKEY_PORT', '6379');
            $this->username = trim(Env::get('VALKEY_USERNAME', 'default'));
            $this->password = Env::get('VALKEY_PASSWORD', '');
            $tlsFlag = strtolower(trim(Env::get('VALKEY_TLS', '1')));
            $this->useTls = in_array($tlsFlag, ['1', 'true', 'yes', 'on'], true);
        }

        // Override individual jika diisi eksplisit di .env
        if (Env::get('VALKEY_HOST', '') !== '') {
            $this->host = trim(Env::get('VALKEY_HOST', ''));
        }
        if (Env::get('VALKEY_PORT', '') !== '') {
            $this->port = (int) Env::get('VALKEY_PORT', (string) $this->port);
        }
        if (Env::get('VALKEY_USERNAME', '') !== '') {
            $this->username = trim(Env::get('VALKEY_USERNAME', ''));
        }
        if (Env::get('VALKEY_PASSWORD', '') !== '') {
            $this->password = Env::get('VALKEY_PASSWORD', '');
        }
        if (Env::get('VALKEY_TLS', '') !== '') {
            $tlsFlag = strtolower(trim(Env::get('VALKEY_TLS', '1')));
            $this->useTls = in_array($tlsFlag, ['1', 'true', 'yes', 'on'], true);
        }

        $certSetting = trim(Env::get('VALKEY_CA_CERT', ''));
        $this->caCertPath = self::resolvePath($certSetting);
        $this->timeout = max(0.5, min(10.0, (float) Env::get('VALKEY_TIMEOUT', '2')));

        if ($this->host === '' || $this->port <= 0) {
            $this->enabled = false;
        }
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function resetInstance(): void
    {
        if (self::$instance !== null) {
            self::$instance->close();
        }
        self::$instance = null;
        self::$disabledUntil = 0;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function isAvailable(): bool
    {
        return $this->enabled && time() >= self::$disabledUntil;
    }

    public function lastError(): ?string
    {
        return $this->lastError;
    }

    /**
     * @return array{ok: bool, driver: string, latency_ms: float, host: string, port: int, tls: bool, ca_cert_exists: bool, error?: string}
     */
    public function probe(): array
    {
        $caExists = $this->caCertPath === '' ? false : is_file($this->caCertPath);
        if (!$this->enabled) {
            return [
                'ok' => false,
                'driver' => $this->driverName(),
                'latency_ms' => 0.0,
                'host' => $this->host,
                'port' => $this->port,
                'tls' => $this->useTls,
                'ca_cert_exists' => $caExists,
                'error' => 'VALKEY_ENABLED belum aktif atau host/port kosong.',
            ];
        }

        self::$disabledUntil = 0;
        $start = microtime(true);
        $pong = $this->ping();
        $latency = round((microtime(true) - $start) * 1000, 2);

        return [
            'ok' => $pong,
            'driver' => $this->driverName(),
            'latency_ms' => $latency,
            'host' => $this->host,
            'port' => $this->port,
            'tls' => $this->useTls,
            'ca_cert_exists' => $caExists,
            'error' => $pong ? null : ($this->lastError ?? 'PING gagal.'),
        ];
    }

    public function driverName(): string
    {
        return class_exists(\Redis::class) ? 'ext-redis' : 'resp2-socket';
    }

    public function ping(): bool
    {
        $res = $this->command(['PING']);
        return is_string($res) && strtoupper($res) === 'PONG';
    }

    public function get(string $key): ?string
    {
        $res = $this->command(['GET', $key]);
        return is_string($res) ? $res : null;
    }

    public function set(string $key, string $value, int $ttlSeconds = 0): bool
    {
        $args = ['SET', $key, $value];
        if ($ttlSeconds > 0) {
            $args[] = 'EX';
            $args[] = (string) $ttlSeconds;
        }
        $res = $this->command($args);
        return is_string($res) && strtoupper($res) === 'OK';
    }

    public function setNx(string $key, string $value, int $ttlSeconds = 30): bool
    {
        $args = ['SET', $key, $value, 'NX'];
        if ($ttlSeconds > 0) {
            $args[] = 'EX';
            $args[] = (string) $ttlSeconds;
        }
        $res = $this->command($args);
        return is_string($res) && strtoupper($res) === 'OK';
    }

    public function del(string $key): bool
    {
        $res = $this->command(['DEL', $key]);
        return is_int($res) && $res >= 0;
    }

    public function incr(string $key, int $ttlSeconds = 0): ?int
    {
        $res = $this->command(['INCR', $key]);
        if (!is_int($res)) {
            return null;
        }
        if ($res === 1 && $ttlSeconds > 0) {
            $this->expire($key, $ttlSeconds);
        }
        return $res;
    }

    public function incrBy(string $key, int $amount): ?int
    {
        $res = $this->command(['INCRBY', $key, (string) $amount]);
        return is_int($res) ? $res : null;
    }

    public function decrBy(string $key, int $amount): ?int
    {
        $res = $this->command(['DECRBY', $key, (string) $amount]);
        return is_int($res) ? $res : null;
    }

    public function expire(string $key, int $ttlSeconds): bool
    {
        $res = $this->command(['EXPIRE', $key, (string) max(1, $ttlSeconds)]);
        return is_int($res) && $res === 1;
    }

    public function ttl(string $key): ?int
    {
        $res = $this->command(['TTL', $key]);
        return is_int($res) ? $res : null;
    }

    public function sAdd(string $key, string $member): bool
    {
        $res = $this->command(['SADD', $key, $member]);
        return is_int($res) && $res >= 0;
    }

    /**
     * @return list<string>
     */
    public function sPopMany(string $key, int $count = 200): array
    {
        $res = $this->command(['SPOP', $key, (string) max(1, $count)]);
        if (is_array($res)) {
            return array_values(array_map('strval', $res));
        }
        if (is_string($res) && $res !== '') {
            return [$res];
        }
        return [];
    }

    public function close(): void
    {
        if ($this->extRedis !== null) {
            try {
                if (method_exists($this->extRedis, 'close')) {
                    $this->extRedis->close();
                }
            } catch (\Throwable) {
            }
            $this->extRedis = null;
        }
        if (is_resource($this->socket)) {
            @fclose($this->socket);
        }
        $this->socket = null;
    }

    /**
     * @param list<string> $args
     */
    private function command(array $args): mixed
    {
        if (!$this->isAvailable()) {
            return null;
        }

        try {
            if (class_exists(\Redis::class)) {
                return $this->commandViaExtRedis($args);
            }
            return $this->commandViaSocket($args);
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            $this->close();
            self::$disabledUntil = time() + 15;
            return null;
        }
    }

    /**
     * @param list<string> $args
     */
    private function commandViaExtRedis(array $args): mixed
    {
        if ($this->extRedis === null) {
            $redis = new \Redis();
            $context = [];
            if ($this->useTls) {
                $sslOpts = [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                    'allow_self_signed' => false,
                ];
                if ($this->caCertPath !== '' && is_file($this->caCertPath)) {
                    $sslOpts['cafile'] = $this->caCertPath;
                }
                $context['stream'] = $sslOpts;
            }
            $target = $this->useTls ? 'tls://' . $this->host : $this->host;
            $ok = $redis->connect($target, $this->port, $this->timeout, null, 0, $this->timeout, $context);
            if (!$ok) {
                throw new \RuntimeException('Gagal terhubung ke Valkey (ext-redis).');
            }
            if ($this->password !== '') {
                $auth = $this->username !== '' ? [$this->username, $this->password] : $this->password;
                if (!$redis->auth($auth)) {
                    throw new \RuntimeException('Autentikasi Valkey gagal (ext-redis).');
                }
            }
            $this->extRedis = $redis;
        }

        /** @var \Redis $client */
        $client = $this->extRedis;
        $cmd = strtoupper($args[0] ?? '');

        return match ($cmd) {
            'PING' => $client->ping() ? 'PONG' : null,
            'GET' => ($val = $client->get($args[1])) === false ? null : (string) $val,
            'SET' => $this->execExtRedisSet($client, $args),
            'DEL' => (int) $client->del($args[1]),
            'INCR' => (int) $client->incr($args[1]),
            'INCRBY' => (int) $client->incrBy($args[1], (int) $args[2]),
            'DECRBY' => (int) $client->decrBy($args[1], (int) $args[2]),
            'EXPIRE' => $client->expire($args[1], (int) $args[2]) ? 1 : 0,
            'TTL' => (int) $client->ttl($args[1]),
            'SADD' => (int) $client->sAdd($args[1], $args[2]),
            'SPOP' => $client->sPop($args[1], (int) ($args[2] ?? 1)),
            default => $client->rawCommand(...$args),
        };
    }

    /**
     * @param list<string> $args
     */
    private function execExtRedisSet(\Redis $client, array $args): ?string
    {
        $key = $args[1];
        $val = $args[2];
        $opts = [];
        $count = count($args);
        for ($i = 3; $i < $count; $i++) {
            $flag = strtoupper($args[$i]);
            if ($flag === 'NX') {
                $opts[] = 'nx';
            } elseif ($flag === 'EX' && isset($args[$i + 1])) {
                $opts['ex'] = (int) $args[$i + 1];
                $i++;
            }
        }
        return $client->set($key, $val, $opts !== [] ? $opts : null) ? 'OK' : null;
    }

    /**
     * @param list<string> $args
     */
    private function commandViaSocket(array $args): mixed
    {
        if (!is_resource($this->socket)) {
            $this->openSocket();
        }

        $payload = '*' . count($args) . "\r\n";
        foreach ($args as $arg) {
            $payload .= '$' . strlen($arg) . "\r\n" . $arg . "\r\n";
        }

        $written = @fwrite($this->socket, $payload);
        if ($written === false || $written === 0) {
            throw new \RuntimeException('Gagal mengirim perintah RESP2 ke Valkey.');
        }

        return $this->readResp();
    }

    private function openSocket(): void
    {
        $scheme = $this->useTls ? 'tls' : 'tcp';
        $sslOpts = [];
        if ($this->useTls) {
            $sslOpts = [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ];
            if ($this->caCertPath !== '' && is_file($this->caCertPath)) {
                $sslOpts['cafile'] = $this->caCertPath;
            }
        }

        $ctx = stream_context_create(['ssl' => $sslOpts]);
        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client(
            "{$scheme}://{$this->host}:{$this->port}",
            $errno,
            $errstr,
            $this->timeout,
            STREAM_CLIENT_CONNECT,
            $ctx
        );
        if (!is_resource($fp)) {
            throw new \RuntimeException("Gagal terhubung ke Valkey ({$errno}): {$errstr}");
        }

        $sec = (int) floor($this->timeout);
        $usec = (int) (($this->timeout - $sec) * 1_000_000);
        stream_set_timeout($fp, $sec, $usec);
        $this->socket = $fp;

        if ($this->password !== '') {
            $authArgs = $this->username !== ''
                ? ['AUTH', $this->username, $this->password]
                : ['AUTH', $this->password];
            $payload = '*' . count($authArgs) . "\r\n";
            foreach ($authArgs as $arg) {
                $payload .= '$' . strlen($arg) . "\r\n" . $arg . "\r\n";
            }
            @fwrite($this->socket, $payload);
            $res = $this->readResp();
            if (!is_string($res) || strtoupper($res) !== 'OK') {
                throw new \RuntimeException('Autentikasi Valkey gagal.');
            }
        }
    }

    private function readResp(): mixed
    {
        if (!is_resource($this->socket)) {
            throw new \RuntimeException('Socket Valkey tertutup.');
        }

        $line = @fgets($this->socket);
        if ($line === false || $line === '') {
            throw new \RuntimeException('Tidak ada respons dari Valkey.');
        }

        $prefix = $line[0];
        $body = rtrim(substr($line, 1), "\r\n");

        return match ($prefix) {
            '+' => $body,
            '-' => throw new \RuntimeException('Valkey error: ' . $body),
            ':' => (int) $body,
            '$' => $this->readBulkString((int) $body),
            '*' => $this->readArray((int) $body),
            default => throw new \RuntimeException('Respons RESP2 tidak dikenal: ' . $prefix),
        };
    }

    private function readBulkString(int $length): ?string
    {
        if ($length < 0) {
            return null;
        }
        $data = '';
        $remaining = $length + 2; // termasuk \r\n
        while ($remaining > 0) {
            $chunk = @fread($this->socket, $remaining);
            if ($chunk === false || $chunk === '') {
                throw new \RuntimeException('Respons bulk string Valkey terpotong.');
            }
            $data .= $chunk;
            $remaining -= strlen($chunk);
        }
        return substr($data, 0, $length);
    }

    /**
     * @return list<mixed>|null
     */
    private function readArray(int $count): ?array
    {
        if ($count < 0) {
            return null;
        }
        $items = [];
        for ($i = 0; $i < $count; $i++) {
            $items[] = $this->readResp();
        }
        return $items;
    }

    private static function resolvePath(string $path): string
    {
        if ($path === '') {
            return '';
        }
        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1) {
            return $path;
        }
        return BASE_PATH . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
    }
}
