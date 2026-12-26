<?php
namespace App;

use PDO;

final class User
{
    public function __construct(private PDO $pdo)
    {
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT UserID, PasswordHash FROM Users WHERE Email = :email'
        );
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function create(string $firstName, string $lastName, string $email, string $passwordHash): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO Users (FirstName, LastName, Email, PasswordHash)
             VALUES (:first, :last, :email, :hash)'
        );
        $stmt->execute([
            'first' => $firstName,
            'last'  => $lastName,
            'email' => $email,
            'hash'  => $passwordHash,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updatePasswordHash(int $userId, string $passwordHash): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE Users SET PasswordHash = :hash WHERE UserID = :id'
        );
        $stmt->execute([
            'hash' => $passwordHash,
            'id'   => $userId,
        ]);
    }
}
