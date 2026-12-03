<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
use PDO;
use RuntimeException;
final class BancoDados {
    private static array $conexoes=[];
    public static function central(): PDO {
        return self::conectar(Ambiente::obter('DB_CENTRAL_HOST'), (int) Ambiente::obter('DB_CENTRAL_PORTA', '3306'), Ambiente::obter('DB_CENTRAL_NOME'), Ambiente::obter('DB_CENTRAL_USUARIO'), Ambiente::obter('DB_CENTRAL_SENHA'));
    }
    public static function conectar(string $host, int $porta, string $nome, string $usuario, string $senha): PDO {
        if ($host === '' || $nome === '' || $usuario === '') throw new RuntimeException('Banco de dados não configurado.');
        $chave=hash('sha256',serialize([$host,$porta,$nome,$usuario,$senha]));
        if(isset(self::$conexoes[$chave]))return self::$conexoes[$chave];
        return self::$conexoes[$chave]=new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $porta, $nome), $usuario, $senha, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
    }
}
