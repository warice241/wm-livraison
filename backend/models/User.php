<?php
declare(strict_types=1);

final class User
{
    public function __construct(private PDO $database)
    {
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->database->prepare(
            'SELECT id, nom, email, mot_de_passe FROM utilisateurs WHERE email = :email'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        return $user === false ? null : $user;
    }

    public function findPublicById(int $id): ?array
    {
        $statement = $this->database->prepare(
            'SELECT id, nom, email, date_creation FROM utilisateurs WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();

        return $user === false ? null : $user;
    }

    public function create(string $name, string $email, string $passwordHash): int
    {
        $statement = $this->database->prepare(
            'INSERT INTO utilisateurs (nom, email, mot_de_passe)
             VALUES (:nom, :email, :mot_de_passe)'
        );
        $statement->execute([
            'nom' => $name,
            'email' => $email,
            'mot_de_passe' => $passwordHash,
        ]);

        return (int) $this->database->lastInsertId();
    }
}
