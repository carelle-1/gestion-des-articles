<?php
// track_share.php - Enregistrer les partages sur réseaux sociaux
session_start();
// $host = 'localhost';
// $dbname = 'article_publication';
// $username = 'root';
// $password = '';

require_once 'conn.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (isset($data['article_id']) && isset($data['platform'])) {
        try {
            $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            $query = "INSERT INTO partages (article_id, reseau_social, ip_address) VALUES (?, ?, ?)";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$data['article_id'], $data['platform'], $_SERVER['REMOTE_ADDR']]);
            
            echo json_encode(['success' => true]);
        } catch(PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
}
?>