<?php
// hash_password.php - À exécuter une seule fois pour créer les mots de passe hachés
$passwords = [
    'jean@example.com' => 'mdp123',
    'marie@example.com' => 'mdp123',
    'admin@example.com' => 'mdp123'
];

foreach ($passwords as $email => $password) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    echo "Email: $email | Hash: $hash<br>";
}
?>