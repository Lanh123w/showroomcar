<?php
final class Database {
    private static ?PDO $pdo=null; private static array $config=[];
    public static function configure(array $config): void {
        $env = static fn(string $key, mixed $fallback): mixed => (($value = getenv($key)) !== false && $value !== '') ? $value : $fallback;
        self::$config = [
            'host'=>(string)$env('DB_HOST', $config['host'] ?? '127.0.0.1'),
            'port'=>(int)$env('DB_PORT', $config['port'] ?? 3306),
            'database'=>(string)$env('DB_NAME', $config['database'] ?? ''),
            'username'=>(string)$env('DB_USER', $config['username'] ?? ''),
            'password'=>(string)$env('DB_PASSWORD', $config['password'] ?? ''),
            'ssl_ca'=>(string)$env('DB_SSL_CA', $config['ssl_ca'] ?? ''),
            'ssl_verify'=>(bool)filter_var($env('DB_SSL_VERIFY', $config['ssl_verify'] ?? false), FILTER_VALIDATE_BOOL),
        ];
    }
    public static function connection(): PDO {
        if (!self::$pdo) {
            $c=self::$config;
            $dsn="mysql:host={$c['host']};port={$c['port']};dbname={$c['database']};charset=utf8mb4";
            $options=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false];
            if ($c['ssl_verify']) {
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT]=true;
                $ca=$c['ssl_ca'] ?: '/etc/ssl/certs/ca-certificates.crt';
                if (is_file($ca)) $options[PDO::MYSQL_ATTR_SSL_CA]=$ca;
            }
            self::$pdo=new PDO($dsn,$c['username'],$c['password'],$options);
        }
        return self::$pdo;
    }
}
