<?php
final class Database {
    private static ?PDO $pdo=null; private static array $config=[];
    public static function configure(array $config): void { self::$config=$config; }
    public static function connection(): PDO { if (!self::$pdo) { $c=self::$config; self::$pdo=new PDO("mysql:host={$c['host']};dbname={$c['database']};charset=utf8mb4",$c['username'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]); } return self::$pdo; }
}
