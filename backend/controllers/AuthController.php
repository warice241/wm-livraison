<?php
declare(strict_types=1);

final class AuthController
{
    public function __construct(private User $users)
    {
    }

    public function register(array $data): never
    {
        $name = $data['nom'] ?? null;
        $email = $data['email'] ?? null;
        $password = $data['mot_de_passe'] ?? null;
        $errors = [];

        if (!is_string($name) || trim($name) === '' || mb_strlen(trim($name), 'UTF-8') > 100) {
            $errors['nom'] = 'Le nom est obligatoire et ne doit pas dépasser 100 caractères.';
        }

        if (
            !is_string($email)
            || strlen(trim($email)) > 191
            || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false
        ) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }

        if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
            $errors['mot_de_passe'] = 'Le mot de passe doit contenir entre 8 et 72 octets.';
        }

        if ($errors !== []) {
            send_json([
                'error' => 'validation_error',
                'message' => 'Vérifiez les champs du formulaire.',
                'fields' => $errors,
            ], 400);
        }

        $name = trim($name);
        $email = strtolower(trim($email));

        try {
            $userId = $this->users->create($name, $email, password_hash($password, PASSWORD_DEFAULT));
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                send_json([
                    'error' => 'email_already_used',
                    'message' => 'Cette adresse e-mail est déjà utilisée.',
                    'fields' => ['email' => 'Utilisez une autre adresse e-mail.'],
                ], 400);
            }

            throw $exception;
        }

        $user = $this->users->findPublicById($userId);

        if ($user === null) {
            throw new RuntimeException('Le compte créé est introuvable.');
        }

        send_json([
            'user' => $user,
            'csrf_token' => $this->startAuthenticatedSession($userId),
        ], 201);
    }

    public function login(array $data): never
    {
        $email = $data['email'] ?? null;
        $password = $data['mot_de_passe'] ?? null;

        if (
            !is_string($email)
            || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false
            || !is_string($password)
            || $password === ''
            || strlen($password) > 72
        ) {
            send_json([
                'error' => 'invalid_credentials',
                'message' => 'Adresse e-mail ou mot de passe incorrect.',
            ], 401);
        }

        $user = $this->users->findByEmail(strtolower(trim($email)));

        if ($user === null || !password_verify($password, $user['mot_de_passe'])) {
            send_json([
                'error' => 'invalid_credentials',
                'message' => 'Adresse e-mail ou mot de passe incorrect.',
            ], 401);
        }

        $publicUser = $this->users->findPublicById((int) $user['id']);

        if ($publicUser === null) {
            throw new RuntimeException('Le compte connecté est introuvable.');
        }

        send_json([
            'user' => $publicUser,
            'csrf_token' => $this->startAuthenticatedSession((int) $user['id']),
        ]);
    }

    public function currentUser(int $userId): never
    {
        $user = $this->users->findPublicById($userId);

        if ($user === null) {
            unset($_SESSION['user_id']);
            send_json([
                'error' => 'authentication_required',
                'message' => 'Vous devez vous reconnecter.',
            ], 401);
        }

        send_json(['user' => $user]);
    }

    public function logout(): never
    {
        $_SESSION = [];
        session_destroy();

        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => '/',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        send_json(['message' => 'Vous êtes déconnecté.']);
    }

    private function startAuthenticatedSession(int $userId): string
    {
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Impossible de renouveler la session.');
        }

        $_SESSION['user_id'] = $userId;
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        return $_SESSION['csrf_token'];
    }
}
