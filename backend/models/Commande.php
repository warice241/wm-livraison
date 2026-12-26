<?php
declare(strict_types=1);

final class Commande
{
    public function __construct(private PDO $database)
    {
    }

    public function listForUser(int $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT id, nom_client, telephone, lieu_depart, lieu_arrivee,
                    description, prix, statut, date_creation
             FROM commandes
             WHERE utilisateur_id = :utilisateur_id
             ORDER BY date_creation DESC, id DESC'
        );
        $statement->execute(['utilisateur_id' => $userId]);

        return $statement->fetchAll();
    }

    public function findForUser(int $id, int $userId): ?array
    {
        $statement = $this->database->prepare(
            'SELECT id, nom_client, telephone, lieu_depart, lieu_arrivee,
                    description, prix, statut, date_creation
             FROM commandes
             WHERE id = :id AND utilisateur_id = :utilisateur_id'
        );
        $statement->execute([
            'id' => $id,
            'utilisateur_id' => $userId,
        ]);
        $commande = $statement->fetch();

        return $commande === false ? null : $commande;
    }

    public function create(int $userId, array $fields): ?array
    {
        $statement = $this->database->prepare(
            'INSERT INTO commandes (
                utilisateur_id, nom_client, telephone, lieu_depart,
                lieu_arrivee, description, prix
             ) VALUES (
                :utilisateur_id, :nom_client, :telephone, :lieu_depart,
                :lieu_arrivee, :description, :prix
             )'
        );
        $statement->execute([
            'utilisateur_id' => $userId,
            'nom_client' => $fields['nom_client'],
            'telephone' => $fields['telephone'],
            'lieu_depart' => $fields['lieu_depart'],
            'lieu_arrivee' => $fields['lieu_arrivee'],
            'description' => $fields['description'],
            'prix' => $fields['prix'],
        ]);

        return $this->findForUser((int) $this->database->lastInsertId(), $userId);
    }

    public function updateForUser(int $id, int $userId, array $fields): ?array
    {
        $statement = $this->database->prepare(
            'UPDATE commandes
             SET nom_client = :nom_client,
                 telephone = :telephone,
                 lieu_depart = :lieu_depart,
                 lieu_arrivee = :lieu_arrivee,
                 description = :description,
                 prix = :prix
             WHERE id = :id AND utilisateur_id = :utilisateur_id'
        );
        $statement->execute([
            'nom_client' => $fields['nom_client'],
            'telephone' => $fields['telephone'],
            'lieu_depart' => $fields['lieu_depart'],
            'lieu_arrivee' => $fields['lieu_arrivee'],
            'description' => $fields['description'],
            'prix' => $fields['prix'],
            'id' => $id,
            'utilisateur_id' => $userId,
        ]);

        return $this->findForUser($id, $userId);
    }

    public function updateStatusForUser(int $id, int $userId, string $status): ?array
    {
        $statement = $this->database->prepare(
            'UPDATE commandes
             SET statut = :statut
             WHERE id = :id AND utilisateur_id = :utilisateur_id'
        );
        $statement->execute([
            'statut' => $status,
            'id' => $id,
            'utilisateur_id' => $userId,
        ]);

        return $this->findForUser($id, $userId);
    }

    public function deleteForUser(int $id, int $userId): bool
    {
        $statement = $this->database->prepare(
            'DELETE FROM commandes WHERE id = :id AND utilisateur_id = :utilisateur_id'
        );
        $statement->execute([
            'id' => $id,
            'utilisateur_id' => $userId,
        ]);

        return $statement->rowCount() === 1;
    }

    public function statisticsForUser(int $userId): array
    {
        $statement = $this->database->prepare(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(statut = 'En attente'), 0) AS en_attente,
                    COALESCE(SUM(statut = 'En cours'), 0) AS en_cours,
                    COALESCE(SUM(statut = 'Livrée'), 0) AS livrees,
                    COALESCE(SUM(statut = 'Annulée'), 0) AS annulees
             FROM commandes
             WHERE utilisateur_id = :utilisateur_id"
        );
        $statement->execute(['utilisateur_id' => $userId]);
        $statistics = $statement->fetch();

        return array_map('intval', $statistics);
    }
}
