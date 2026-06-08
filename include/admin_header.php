<?php
// includes/admin_header.php

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}
?>

<!-- HEADER -->
<div class="admin-header">
    <div class="user-info-header">
        <div class="user-details">
            <div class="user-avatar">
                <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
            </div>
            <div class="user-text">
                <h4><?php echo htmlspecialchars($_SESSION['user_name']); ?></h4>
                <p><i class="fas fa-crown"></i> Administrateur</p>
            </div>
        </div>
        <div class="logout-header">
            <a href="logout.php" class="btn btn-danger btn-small">
                <i class="fas fa-sign-out-alt"></i> Déconnexion
            </a>
        </div>
    </div>
</div>

<!-- Messages d'alerte -->
<?php if (!empty($errors)): ?>
    <div class="error-message">
        <strong><i class="fas fa-exclamation-triangle"></i> Erreurs :</strong>
        <ul style="margin-top: 10px; margin-left: 20px;">
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="success-message">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
    </div>
<?php endif; ?>