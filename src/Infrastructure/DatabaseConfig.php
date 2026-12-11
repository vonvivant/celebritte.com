<?php
declare(strict_types=1);

namespace Celebritte\Infrastructure;

/** Load only from trusted bootstrap/CLI paths, never from a request parameter. */
final readonly class DatabaseConfig
{
    private function __construct(
        public string $host, public int $port, public string $database,
        private string $user, #[\SensitiveParameter] private string $password,
    ) {}

    public static function load(string $path, string $webRoot, string $appRoot): self
    {
        clearstatcache();
        $file = realpath($path);
        $web = realpath($webRoot);
        $app = realpath($appRoot);
        if ($file === false || $file !== $path || $web === false || $app === false || !is_dir($web) || !is_dir($app)) {
            throw new \RuntimeException('Invalid private configuration location');
        }
        foreach ([$web, $app] as $root) {
            if ($file === $root || str_starts_with($file, rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
                throw new \RuntimeException('Configuration must be outside application and web roots');
            }
        }
        // Parent directories must be trusted; the hosting preflight must verify their ownership/ACLs.
        // Require a single-link private regular file and compare its opened identity to lstat.
        $before = @lstat($file);
        if ($before === false || ($before['mode'] & 0170000) !== 0100000 || $before['nlink'] !== 1
            || !in_array($before['mode'] & 07777, [0400,0600], true) || $before['size'] > 16384) {
            throw new \RuntimeException('Unsafe configuration metadata');
        }
        $handle = @fopen($file, 'rb');
        if ($handle === false) { throw new \RuntimeException('Cannot read private configuration'); }
        try {
            $stat = fstat($handle);
            if ($stat === false || $stat['dev'] !== $before['dev'] || $stat['ino'] !== $before['ino']
                || $stat['uid'] !== $before['uid'] || ($stat['mode'] & 0170000) !== 0100000 || $stat['nlink'] !== 1
                || !in_array($stat['mode'] & 07777, [0400,0600], true) || $stat['size'] > 16384) {
                throw new \RuntimeException('Unsafe configuration permissions or size');
            }
            $raw = stream_get_contents($handle, 16385);
            if ($raw === false || strlen($raw) > 16384) { throw new \RuntimeException('Invalid configuration size'); }
            try { $data = json_decode($raw, true, 8, JSON_THROW_ON_ERROR); }
            catch (\JsonException) { throw new \RuntimeException('Invalid configuration JSON'); }
        } finally { fclose($handle); }
        if (!is_array($data) || count($data) !== 5 || array_diff(['host','port','database','user','password'], array_keys($data))) {
            throw new \RuntimeException('Unexpected configuration fields');
        }
        // First supported transport is local only; remote TLS needs a separate verified contract.
        if (!in_array($data['host'], ['localhost','127.0.0.1'], true)
            || !is_int($data['port']) || $data['port'] < 1 || $data['port'] > 65535
            || !is_string($data['database']) || preg_match('/\A[a-zA-Z0-9_]{1,64}\z/', $data['database']) !== 1
            || !is_string($data['user']) || preg_match('/\A[a-zA-Z0-9_]{1,80}\z/', $data['user']) !== 1
            || !is_string($data['password']) || strlen($data['password']) < 1 || strlen($data['password']) > 1024
            || str_contains($data['password'], "\0")) {
            throw new \RuntimeException('Invalid database configuration');
        }
        return new self($data['host'], $data['port'], $data['database'], $data['user'], $data['password']);
    }

    /** Avoid leaking credentials through var_dump; never serialize this object. */
    public function __debugInfo(): array { return ['host'=>$this->host, 'port'=>$this->port, 'database'=>'[redacted]', 'user'=>'[redacted]', 'password'=>'[redacted]']; }
    public function __serialize(): array { throw new \LogicException('Configuration cannot be serialized'); }

    public function connect(): \PDO
    {
        // Every connection path, including FPM and standalone CLI tools, uses the same PHP gate.
        require_once __DIR__.'/PhpRuntime.php';
        PhpRuntime::assertSupported();
        if (!in_array('mysql', \PDO::getAvailableDrivers(), true)) { throw new \RuntimeException('PDO MySQL unavailable'); }
        $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->database};charset=utf8mb4";
        // PHP 8.5: use the driver class, not a deprecated PDO driver-specific constant.
        $multi = \Pdo\Mysql::ATTR_MULTI_STATEMENTS;
        try {
            $pdo = new \PDO($dsn, $this->user, $this->password, [
                \PDO::ATTR_ERRMODE=>\PDO::ERRMODE_EXCEPTION, \PDO::ATTR_EMULATE_PREPARES=>false,
                \PDO::ATTR_DEFAULT_FETCH_MODE=>\PDO::FETCH_ASSOC, \PDO::ATTR_STRINGIFY_FETCHES=>false,
                \PDO::ATTR_PERSISTENT=>false, $multi=>false,
            ]);
            $pdo->exec("SET SESSION time_zone = '+00:00'");
            $mode = (string)$pdo->query('SELECT @@SESSION.sql_mode')->fetchColumn();
            if (!preg_match('/(?:^|,)(STRICT_TRANS_TABLES|STRICT_ALL_TABLES)(?:,|$)/', $mode)) {
                throw new \RuntimeException('Strict SQL mode required');
            }
            return $pdo;
        } catch (\PDOException) {
            // Do not chain provider messages: they may contain account names and server details.
            throw new \RuntimeException('Database connection or initialization failed');
        }
    }
}
