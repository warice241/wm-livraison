<?php
declare(strict_types=1);

final class CommandeController
{
    private const STATUSES = ['En attente', 'En cours', 'Livrée', 'Annulée'];

    public function __construct(private Commande $commandes)
    {
    }

    public function list(int $userId): never
    {
        send_json(['commandes' => $this->commandes->listForUser($userId)]);
    }

    public function show(int $userId, int $id): never
    {
        $commande = $this->commandes->findForUser($id, $userId);

        if ($commande === null) {
            $this->notFound();
        }

        send_json(['commande' => $commande]);
    }

    public function create(int $userId, array $data): never
    {
        $commande = $this->commandes->create($userId, $this->validateFields($data));

        if ($commande === null) {
            throw new RuntimeException('La commande créée est introuvable.');
        }

        send_json(['commande' => $commande], 201);
    }

    public function update(int $userId, int $id, array $data): never
    {
        $fields = $this->validateFields($data);
        $commande = $this->commandes->updateForUser($id, $userId, $fields);

        if ($commande === null) {
            $this->notFound();
        }

        send_json(['commande' => $commande]);
    }

    public function updateStatus(int $userId, int $id, array $data): never
    {
        $status = $data['statut'] ?? null;

        if (!is_string($status) || !in_array($status, self::STATUSES, true)) {
            send_json([
                'error' => 'validation_error',
                'message' => 'Choisissez un statut de livraison valide.',
                'fields' => ['statut' => 'Statut invalide.'],
            ], 400);
        }

        $commande = $this->commandes->updateStatusForUser($id, $userId, $status);

        if ($commande === null) {
            $this->notFound();
        }

        send_json(['commande' => $commande]);
    }

    public function delete(int $userId, int $id): never
    {
        if (!$this->commandes->deleteForUser($id, $userId)) {
            $this->notFound();
        }

        send_json(['message' => 'La commande a été supprimée.']);
    }

    public function statistics(int $userId): never
    {
        send_json(['statistiques' => $this->commandes->statisticsForUser($userId)]);
    }

    private function validateFields(array $data): array
    {
        $limits = [
            'nom_client' => 150,
            'telephone' => 30,
            'lieu_depart' => 255,
            'lieu_arrivee' => 255,
            'description' => 3000,
        ];
        $fields = [];
        $errors = [];

        foreach ($limits as $name => $maximumLength) {
            $value = $data[$name] ?? null;

            if (!is_string($value)) {
                $errors[$name] = 'Ce champ est obligatoire.';
                continue;
            }

            $value = trim($value);

            if ($value === '' || mb_strlen($value, 'UTF-8') > $maximumLength) {
                $errors[$name] = 'Ce champ est obligatoire et sa longueur doit être valide.';
                continue;
            }

            $fields[$name] = $value;
        }

        $price = $data['prix'] ?? null;
        $priceString = is_int($price) || is_float($price) || is_string($price)
            ? (string) $price
            : '';

        if (
            !is_numeric($priceString)
            || !is_finite((float) $priceString)
            || (float) $priceString < 0
            || (float) $priceString > 99999999.99
            || preg_match('/^\d+(?:\.\d{1,2})?$/D', $priceString) !== 1
        ) {
            $errors['prix'] = 'Le prix doit être positif et comporter au maximum deux décimales.';
        } else {
            $fields['prix'] = $priceString;
        }

        if ($errors !== []) {
            send_json([
                'error' => 'validation_error',
                'message' => 'Vérifiez les champs du formulaire.',
                'fields' => $errors,
            ], 400);
        }

        return $fields;
    }

    private function notFound(): never
    {
        send_json([
            'error' => 'not_found',
            'message' => 'Cette commande est introuvable.',
        ], 404);
    }
}
