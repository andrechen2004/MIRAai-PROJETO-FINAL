<?php

/**
 * Database — wrapper fino à volta do PDO.
 *
 * Só serve para abrir a ligação MySQL com as credenciais do config.php e
 * devolver o objeto PDO já configurado (erros como exceções, fetch em array
 * associativo por defeito). Todo o resto do projeto usa getConnection() para
 * obter o PDO e faz as queries diretamente.
 */
class Database
{
    private PDO $pdo;

    public function __construct()
    {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

        $this->pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    public function getConnection(): PDO
    {
        return $this->pdo;
    }
}