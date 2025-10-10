<?php
namespace Storage;
use PDO;

final class Db {
  private static ?PDO $pdo = null;
  public static function get(): PDO {
    if (!self::$pdo) {
      $path = __DIR__ . '/../../var/data.sqlite';
      self::$pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
      ]);
    }
    return self::$pdo;
  }
}
