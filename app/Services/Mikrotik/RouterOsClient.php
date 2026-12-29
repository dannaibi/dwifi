<?php

namespace App\Services\Mikrotik;

/**
 * Lightweight, zero-dependency MikroTik RouterOS Binary API client.
 * Implements length-prefixed sentence framing per:
 * https://help.mikrotik.com/docs/display/ROS/API
 *
 * Supports RouterOS v6.43+/v7 direct login and legacy MD5 challenge-response login.
 */
class RouterOsClient
{
    /** @var resource|null */
    private $socket = null;

    public function __construct(
        private string $host,
        private int $port = 8728,
        private bool $useTls = false,
        private int $timeoutSeconds = 5,
    ) {}

    public function connect(string $username, string $password): void
    {
        $scheme = $this->useTls ? 'tls://' : 'tcp://';
        $errno = 0;
        $errstr = '';

        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
        ]);

        $socket = @stream_socket_client(
            "{$scheme}{$this->host}:{$this->port}",
            $errno,
            $errstr,
            $this->timeoutSeconds,
            STREAM_CLIENT_CONNECT,
            $context,
        );

        if (! $socket) {
            throw new \RuntimeException("Unable to connect to RouterOS API at {$this->host}:{$this->port} ({$errstr} / {$errno})");
        }

        stream_set_timeout($socket, $this->timeoutSeconds);
        $this->socket = $socket;

        // RouterOS v6.43+ and v7 plaintext login
        $response = $this->execute('/login', [
            'name' => $username,
            'password' => $password,
        ]);

        // Fallback for legacy RouterOS (< v6.43) challenge-response
        if (isset($response[0]['ret'])) {
            $challenge = hex2bin($response[0]['ret']);
            $hash = '00' . md5("\0" . $password . $challenge);
            $this->execute('/login', [
                'name' => $username,
                'response' => $hash,
            ]);
        }
    }

    /**
     * Execute a RouterOS API command and return parsed !re rows.
     *
     * @param  array<string, string|int|null>  $params
     * @param  array<int, string>  $queries  Optional ?key=value query filters
     * @return array<int, array<string, string>>
     */
    public function execute(string $command, array $params = [], array $queries = []): array
    {
        if (! $this->socket) {
            throw new \RuntimeException('RouterOS client is not connected.');
        }

        $words = [$command];
        foreach ($params as $key => $value) {
            if ($value !== null) {
                $words[] = '=' . $key . '=' . (string) $value;
            }
        }
        foreach ($queries as $q) {
            $words[] = $q;
        }

        $this->writeSentence($words);

        $rows = [];
        $errorMessage = null;

        while (true) {
            $sentence = $this->readSentence();
            if ($sentence === []) {
                break;
            }

            $reply = $sentence[0];
            $attrs = $this->parseAttributes(array_slice($sentence, 1));

            if ($reply === '!re') {
                $rows[] = $attrs;
            } elseif ($reply === '!trap' || $reply === '!fatal') {
                $errorMessage = $attrs['message'] ?? 'RouterOS returned ' . $reply;
                if ($reply === '!fatal') {
                    throw new \RuntimeException($errorMessage);
                }
            } elseif ($reply === '!done') {
                if (! empty($attrs)) {
                    $rows[] = $attrs;
                }
                break;
            }
        }

        if ($errorMessage !== null) {
            throw new \RuntimeException('RouterOS API error: ' . $errorMessage);
        }

        return $rows;
    }

    public function close(): void
    {
        if ($this->socket) {
            @fclose($this->socket);
            $this->socket = null;
        }
    }

    public function __destruct()
    {
        $this->close();
    }

    /** @param array<int, string> $words */
    private function writeSentence(array $words): void
    {
        foreach ($words as $word) {
            $this->writeLength(strlen($word));
            $this->writeExact($word);
        }
        $this->writeExact("\x00");
    }

    /** @return array<int, string> */
    private function readSentence(): array
    {
        $words = [];
        while (true) {
            $len = $this->readLength();
            if ($len === 0) {
                break;
            }
            $words[] = $this->readExact($len);
        }

        return $words;
    }

    /** @param array<int, string> $words */
    private function parseAttributes(array $words): array
    {
        $attrs = [];
        foreach ($words as $word) {
            if (str_starts_with($word, '=')) {
                $pos = strpos($word, '=', 1);
                if ($pos !== false) {
                    $key = substr($word, 1, $pos - 1);
                    $val = substr($word, $pos + 1);
                    $attrs[$key] = $val;
                }
            }
        }

        return $attrs;
    }

    private function writeLength(int $len): void
    {
        if ($len < 0x80) {
            $this->writeExact(chr($len));
        } elseif ($len < 0x4000) {
            $len |= 0x8000;
            $this->writeExact(chr(($len >> 8) & 0xFF) . chr($len & 0xFF));
        } elseif ($len < 0x200000) {
            $len |= 0xC00000;
            $this->writeExact(
                chr(($len >> 16) & 0xFF) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF)
            );
        } elseif ($len < 0x10000000) {
            $len |= 0xE0000000;
            $this->writeExact(
                chr(($len >> 24) & 0xFF) . chr(($len >> 16) & 0xFF) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF)
            );
        } else {
            $this->writeExact(
                chr(0xF0) . chr(($len >> 24) & 0xFF) . chr(($len >> 16) & 0xFF) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF)
            );
        }
    }

    private function readLength(): int
    {
        $c = ord($this->readExact(1));
        if (($c & 0x80) === 0x00) {
            return $c;
        }
        if (($c & 0xC0) === 0x80) {
            $c2 = ord($this->readExact(1));
            return (($c & ~0xC0) << 8) + $c2;
        }
        if (($c & 0xE0) === 0xC0) {
            $b = $this->readExact(2);
            return (($c & ~0xE0) << 16) + (ord($b[0]) << 8) + ord($b[1]);
        }
        if (($c & 0xF0) === 0xE0) {
            $b = $this->readExact(3);
            return (($c & ~0xF0) << 24) + (ord($b[0]) << 16) + (ord($b[1]) << 8) + ord($b[2]);
        }
        if (($c & 0xF8) === 0xF0) {
            $b = $this->readExact(4);
            return (ord($b[0]) << 24) + (ord($b[1]) << 16) + (ord($b[2]) << 8) + ord($b[3]);
        }

        throw new \RuntimeException('Invalid RouterOS API word length prefix.');
    }

    private function writeExact(string $data): void
    {
        $total = strlen($data);
        $written = 0;
        while ($written < $total) {
            $n = @fwrite($this->socket, substr($data, $written));
            if ($n === false || $n === 0) {
                throw new \RuntimeException('Failed writing to RouterOS API socket.');
            }
            $written += $n;
        }
    }

    private function readExact(int $length): string
    {
        $buffer = '';
        while (strlen($buffer) < $length) {
            $chunk = @fread($this->socket, $length - strlen($buffer));
            if ($chunk === false || $chunk === '') {
                $meta = stream_get_meta_data($this->socket);
                if (! empty($meta['timed_out'])) {
                    throw new \RuntimeException('Timed out reading from RouterOS API socket.');
                }
                throw new \RuntimeException('RouterOS API connection closed unexpectedly.');
            }
            $buffer .= $chunk;
        }

        return $buffer;
    }
}
