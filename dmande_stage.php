<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/mail_config.php';

$pdo = getConnection();
$stageErrors = [];
$stageSuccess = '';
$stageInfo = '';
$isLoggedInUser = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$currentUserEmail = (string)($_SESSION['user_email'] ?? '');

function stageSanitize(?string $value): string
{
    return trim((string)$value);
}

function stageRandomPassword(int $length = 12): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%*';
    $max = strlen($alphabet) - 1;
    $result = '';
    for ($i = 0; $i < $length; $i++) {
        $result .= $alphabet[random_int(0, $max)];
    }
    return $result;
}

function ensureStagiaireRoleColumn(PDO $pdo): void
{
    $sql = "
        SELECT DATA_TYPE, COLUMN_TYPE, IS_NULLABLE
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'utilisateurs'
          AND COLUMN_NAME = 'role'
        LIMIT 1
    ";
    $stmt = $pdo->query($sql);
    $meta = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
    if (!$meta) {
        return;
    }

    $dataType = strtolower((string)$meta['DATA_TYPE']);
    $columnType = strtolower((string)$meta['COLUMN_TYPE']);
    $isNullable = strtoupper((string)$meta['IS_NULLABLE']) === 'YES';

    // Cas classique: role en ENUM sans "stagiaire" -> MySQL peut stocker ''.
    if ($dataType === 'enum' && strpos($columnType, "'stagiaire'") === false) {
        $nullSql = $isNullable ? 'NULL' : 'NOT NULL';
        $pdo->exec("
            ALTER TABLE utilisateurs
            MODIFY COLUMN role ENUM('visiteur','redacteur','admin','stagiaire') {$nullSql} DEFAULT 'visiteur'
        ");
    }
}

function stageUploadPdf(string $fieldName, ?string $existingPath = null): ?string
{
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return $existingPath;
    }

    if ($_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException("Erreur upload pour le document: {$fieldName}");
    }

    $tmp = $_FILES[$fieldName]['tmp_name'];
    $size = (int)($_FILES[$fieldName]['size'] ?? 0);
    if ($size > 5 * 1024 * 1024) {
        throw new RuntimeException("Le fichier {$fieldName} depasse 5MB.");
    }

    $mime = mime_content_type($tmp);
    if ($mime !== 'application/pdf') {
        throw new RuntimeException("Le fichier {$fieldName} doit etre un PDF.");
    }

    $targetDir = __DIR__ . '/uploads/stage_docs/';
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        throw new RuntimeException('Impossible de creer le dossier uploads/stage_docs.');
    }

    $filename = $fieldName . '_' . bin2hex(random_bytes(8)) . '.pdf';
    $targetPath = $targetDir . $filename;

    if (!move_uploaded_file($tmp, $targetPath)) {
        throw new RuntimeException("Impossible de sauvegarder {$fieldName}.");
    }

    return 'uploads/stage_docs/' . $filename;
}

try {
    ensureStagiaireRoleColumn($pdo);

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS demandes_stage (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL UNIQUE,
            nom_prenom VARCHAR(150) NOT NULL,
            email VARCHAR(150) NOT NULL,
            telephone VARCHAR(40) DEFAULT NULL,
            date_naissance DATE DEFAULT NULL,
            lieu_naissance VARCHAR(120) DEFAULT NULL,
            adresse VARCHAR(255) DEFAULT NULL,
            etablissement VARCHAR(180) DEFAULT NULL,
            filiere VARCHAR(180) DEFAULT NULL,
            niveau VARCHAR(80) DEFAULT NULL,
            stage_debut DATE DEFAULT NULL,
            stage_fin DATE DEFAULT NULL,
            duree_semaines INT DEFAULT NULL,
            domaine VARCHAR(120) DEFAULT NULL,
            lettre_motivation TEXT,
            cv_path VARCHAR(255) DEFAULT NULL,
            reco_path VARCHAR(255) DEFAULT NULL,
            intro_path VARCHAR(255) DEFAULT NULL,
            statut VARCHAR(30) NOT NULL DEFAULT 'soumis',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            last_submitted_at DATETIME DEFAULT NULL,
            INDEX idx_stage_email (email),
            INDEX idx_stage_updated (updated_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Reparer les comptes deja lies a une demande de stage avec role vide/null.
    $pdo->exec("
        UPDATE utilisateurs u
        INNER JOIN demandes_stage ds ON ds.user_id = u.id
        SET u.role = 'stagiaire'
        WHERE u.role IS NULL OR u.role = ''
    ");
} catch (Throwable $e) {
    $stageErrors[] = "Erreur technique lors de l'initialisation du dossier de stage.";
    error_log('demandes_stage init error: ' . $e->getMessage());
}

$existingStage = null;
if ($isLoggedInUser) {
    $stmt = $pdo->prepare("SELECT * FROM demandes_stage WHERE user_id = ? LIMIT 1");
    $stmt->execute([$currentUserId]);
    $existingStage = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['stage_action'])) {
    $action = $_POST['stage_action'];

    if ($action === 'change_password' && $isLoggedInUser) {
        $oldPassword = (string)($_POST['old_password'] ?? '');
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if ($oldPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $stageErrors[] = "Tous les champs mot de passe sont obligatoires.";
        } elseif (strlen($newPassword) < 6) {
            $stageErrors[] = "Le nouveau mot de passe doit contenir au moins 6 caracteres.";
        } elseif ($newPassword !== $confirmPassword) {
            $stageErrors[] = "La confirmation du nouveau mot de passe ne correspond pas.";
        } else {
            $u = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id = ? LIMIT 1");
            $u->execute([$currentUserId]);
            $userRow = $u->fetch(PDO::FETCH_ASSOC);

            if (!$userRow || !password_verify($oldPassword, (string)$userRow['mot_de_passe'])) {
                $stageErrors[] = "Ancien mot de passe incorrect.";
            } else {
                $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                $up = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ?, date_modification = NOW() WHERE id = ?");
                $up->execute([$hash, $currentUserId]);
                $stageSuccess = "Mot de passe modifie avec succes.";
            }
        }
    }

    if ($action === 'submit_stage') {
        $nomPrenom = stageSanitize($_POST['nom_prenom'] ?? '');
        $email = stageSanitize($_POST['email'] ?? '');
        $telephone = stageSanitize($_POST['telephone'] ?? '');
        $dateNaissance = stageSanitize($_POST['date_naissance'] ?? '');
        $lieuNaissance = stageSanitize($_POST['lieu_naissance'] ?? '');
        $adresse = stageSanitize($_POST['adresse'] ?? '');
        $etablissement = stageSanitize($_POST['etablissement'] ?? '');
        $filiere = stageSanitize($_POST['filiere'] ?? '');
        $niveau = stageSanitize($_POST['niveau'] ?? '');
        $stageDebut = stageSanitize($_POST['stage_debut'] ?? '');
        $stageFin = stageSanitize($_POST['stage_fin'] ?? '');
        $duree = stageSanitize($_POST['duree_semaines'] ?? '');
        $domaine = stageSanitize($_POST['domaine'] ?? '');
        $lettre = stageSanitize($_POST['lettre_motivation'] ?? '');

        if ($nomPrenom === '') {
            $stageErrors[] = "Le nom et prenom est obligatoire.";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $stageErrors[] = "Email invalide.";
        }

        $targetUserId = $currentUserId;
        $tempPassword = null;

        if (empty($stageErrors)) {
            try {
                $pdo->beginTransaction();

                if (!$isLoggedInUser) {
                    $existingUserStmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ? LIMIT 1");
                    $existingUserStmt->execute([$email]);
                    $existingUser = $existingUserStmt->fetch(PDO::FETCH_ASSOC);

                    if ($existingUser) {
                        throw new RuntimeException("Un compte existe deja avec cet email. Connectez-vous pour modifier votre dossier.");
                    }

                    $tempPassword = stageRandomPassword(12);
                    $passwordHash = password_hash($tempPassword, PASSWORD_DEFAULT);

                    $insertUser = $pdo->prepare("
                        INSERT INTO utilisateurs (nom, email, mot_de_passe, role, date_inscription, statut)
                        VALUES (?, ?, ?, 'stagiaire', NOW(), 'actif')
                    ");
                    $insertUser->execute([$nomPrenom, $email, $passwordHash]);
                    $targetUserId = (int)$pdo->lastInsertId();
                } else {
                    if (strtolower($email) !== strtolower($currentUserEmail)) {
                        throw new RuntimeException("Vous ne pouvez pas soumettre avec un email different de votre compte connecte.");
                    }

                    // Si un utilisateur connecte (hors admin/redacteur) soumet une demande de stage,
                    // il passe automatiquement au role stagiaire.
                    $roleStmt = $pdo->prepare("SELECT role FROM utilisateurs WHERE id = ? LIMIT 1");
                    $roleStmt->execute([$targetUserId]);
                    $currentRole = (string)($roleStmt->fetchColumn() ?: '');
                    if (!in_array($currentRole, ['admin', 'redacteur', 'stagiaire'], true)) {
                        $setRoleStmt = $pdo->prepare("UPDATE utilisateurs SET role = 'stagiaire', date_modification = NOW() WHERE id = ?");
                        $setRoleStmt->execute([$targetUserId]);
                        $_SESSION['user_role'] = 'stagiaire';
                    }
                }

                $checkStage = $pdo->prepare("SELECT * FROM demandes_stage WHERE user_id = ? LIMIT 1");
                $checkStage->execute([$targetUserId]);
                $rowStage = $checkStage->fetch(PDO::FETCH_ASSOC) ?: null;

                $cvPath = stageUploadPdf('cv_file', $rowStage['cv_path'] ?? null);
                $recoPath = stageUploadPdf('reco_file', $rowStage['reco_path'] ?? null);
                $introPath = stageUploadPdf('intro_file', $rowStage['intro_path'] ?? null);

                if ($rowStage) {
                    $updateStage = $pdo->prepare("
                        UPDATE demandes_stage
                        SET nom_prenom = ?, email = ?, telephone = ?, date_naissance = ?, lieu_naissance = ?,
                            adresse = ?, etablissement = ?, filiere = ?, niveau = ?, stage_debut = ?, stage_fin = ?,
                            duree_semaines = ?, domaine = ?, lettre_motivation = ?, cv_path = ?, reco_path = ?,
                            intro_path = ?, statut = 'mis_a_jour', last_submitted_at = NOW()
                        WHERE user_id = ?
                    ");
                    $updateStage->execute([
                        $nomPrenom,
                        $email,
                        $telephone ?: null,
                        $dateNaissance ?: null,
                        $lieuNaissance ?: null,
                        $adresse ?: null,
                        $etablissement ?: null,
                        $filiere ?: null,
                        $niveau ?: null,
                        $stageDebut ?: null,
                        $stageFin ?: null,
                        $duree !== '' ? (int)$duree : null,
                        $domaine ?: null,
                        $lettre ?: null,
                        $cvPath,
                        $recoPath,
                        $introPath,
                        $targetUserId
                    ]);
                    $stageSuccess = "Votre dossier a ete mis a jour et resoumis avec succes.";
                } else {
                    $insertStage = $pdo->prepare("
                        INSERT INTO demandes_stage (
                            user_id, nom_prenom, email, telephone, date_naissance, lieu_naissance, adresse,
                            etablissement, filiere, niveau, stage_debut, stage_fin, duree_semaines, domaine,
                            lettre_motivation, cv_path, reco_path, intro_path, statut, last_submitted_at
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'soumis', NOW())
                    ");
                    $insertStage->execute([
                        $targetUserId,
                        $nomPrenom,
                        $email,
                        $telephone ?: null,
                        $dateNaissance ?: null,
                        $lieuNaissance ?: null,
                        $adresse ?: null,
                        $etablissement ?: null,
                        $filiere ?: null,
                        $niveau ?: null,
                        $stageDebut ?: null,
                        $stageFin ?: null,
                        $duree !== '' ? (int)$duree : null,
                        $domaine ?: null,
                        $lettre ?: null,
                        $cvPath,
                        $recoPath,
                        $introPath
                    ]);
                    $stageSuccess = "Votre dossier de stage a ete enregistre avec succes.";
                }

                $pdo->commit();

                if ($tempPassword !== null) {
                    $emailSent = sendStageAccountEmail($email, $nomPrenom, $tempPassword);
                    if ($emailSent) {
                        $stageInfo = "Votre compte a ete cree. Un mot de passe temporaire a ete envoye par email.";
                    } else {
                        $stageInfo = "Compte cree, mais l'email n'a pas pu etre envoye. Mot de passe temporaire: " . htmlspecialchars($tempPassword, ENT_QUOTES, 'UTF-8');
                    }
                }

                if ($isLoggedInUser) {
                    $stmt = $pdo->prepare("SELECT * FROM demandes_stage WHERE user_id = ? LIMIT 1");
                    $stmt->execute([$currentUserId]);
                    $existingStage = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $stageErrors[] = $e->getMessage();
                error_log('stage submit error: ' . $e->getMessage());
            }
        }
    }
}

$prefill = [
    'nom_prenom' => $existingStage['nom_prenom'] ?? '',
    'email' => $existingStage['email'] ?? ($currentUserEmail ?: ''),
    'telephone' => $existingStage['telephone'] ?? '',
    'date_naissance' => $existingStage['date_naissance'] ?? '',
    'lieu_naissance' => $existingStage['lieu_naissance'] ?? '',
    'adresse' => $existingStage['adresse'] ?? '',
    'etablissement' => $existingStage['etablissement'] ?? '',
    'filiere' => $existingStage['filiere'] ?? '',
    'niveau' => $existingStage['niveau'] ?? '',
    'stage_debut' => $existingStage['stage_debut'] ?? '',
    'stage_fin' => $existingStage['stage_fin'] ?? '',
    'duree_semaines' => $existingStage['duree_semaines'] ?? '',
    'domaine' => $existingStage['domaine'] ?? '',
    'lettre_motivation' => $existingStage['lettre_motivation'] ?? '',
];
?>

<style>
  .stage-form-wrap {
    background: #0f6f1a;
    padding: 120px 16px 28px;
    margin-top: -1px;
  }

  .stage-form-wrap .stage-card {
    max-width: 980px;
    margin: 0 auto;
    padding: 28px;
    border-radius: 26px;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.25);
    box-shadow: 0 18px 36px rgba(0, 0, 0, 0.2);
    color: #fff;
  }

  .stage-form-wrap .stage-alert {
    border-radius: 12px;
    padding: 12px 14px;
    margin-bottom: 14px;
    font-size: 14px;
    line-height: 1.4;
  }

  .stage-form-wrap .stage-alert-error {
    background: rgba(153, 27, 27, 0.75);
    border: 1px solid rgba(254, 202, 202, 0.45);
  }

  .stage-form-wrap .stage-alert-success {
    background: rgba(6, 95, 70, 0.75);
    border: 1px solid rgba(167, 243, 208, 0.45);
  }

  .stage-form-wrap .stage-alert-info {
    background: rgba(30, 64, 175, 0.75);
    border: 1px solid rgba(191, 219, 254, 0.45);
  }

  .stage-form-wrap .stage-header {
    display: flex;
    gap: 12px;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
    flex-wrap: wrap;
  }

  .stage-form-wrap .stage-title {
    margin: 0;
    font-size: 34px;
    font-weight: 700;
    line-height: 1.1;
    color: #fff;
  }

  .stage-form-wrap .stage-auth-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
  }

  .stage-form-wrap .stage-link-btn {
    display: inline-block;
    background: rgba(255, 255, 255, 0.18);
    border: 1px solid rgba(255, 255, 255, 0.35);
    color: #fff;
    border-radius: 999px;
    padding: 8px 14px;
    text-decoration: none;
    font-weight: 700;
    font-size: 13px;
  }

  .stage-form-wrap .stage-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
  }

  .stage-form-wrap .full-row {
    grid-column: 1 / -1;
  }

  .stage-form-wrap .stage-field {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }

  .stage-form-wrap .stage-label {
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    color: #fff;
  }

  .stage-form-wrap .stage-input,
  .stage-form-wrap .stage-select,
  .stage-form-wrap .stage-textarea {
    width: 100%;
    border: 1px solid rgba(255, 255, 255, 0.45);
    border-radius: 14px;
    padding: 12px 14px;
    background: rgba(255, 255, 255, 0.92);
    color: #202124;
    font-size: 15px;
  }

  .stage-form-wrap .stage-input:focus,
  .stage-form-wrap .stage-select:focus,
  .stage-form-wrap .stage-textarea:focus {
    outline: none;
    border-color: #b6ffb6;
    box-shadow: 0 0 0 3px rgba(182, 255, 182, 0.25);
  }

  .stage-form-wrap .stage-files {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin-top: 10px;
  }

  .stage-form-wrap .stage-file {
    background: rgba(255, 255, 255, 0.18);
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 14px;
    padding: 10px;
    font-size: 13px;
  }

  .stage-form-wrap .stage-file input {
    width: 100%;
    margin-top: 8px;
  }

  .stage-form-wrap .stage-actions {
    margin-top: 20px;
    display: flex;
    justify-content: flex-end;
  }

  .stage-form-wrap .stage-btn {
    border: none;
    border-radius: 999px;
    padding: 11px 18px;
    font-weight: 700;
    cursor: pointer;
    background: #12b312;
    color: #fff;
  }

  .stage-form-wrap .stage-section-title {
    margin: 24px 0 10px;
    font-size: 19px;
    font-weight: 700;
  }

  .stage-form-wrap .stage-muted {
    font-size: 13px;
    opacity: 0.92;
  }

  @media (max-width: 900px) {
    .stage-form-wrap .stage-grid,
    .stage-form-wrap .stage-files {
      grid-template-columns: 1fr;
    }
  }

  @media (max-width: 600px) {
    .stage-form-wrap {
      padding-top: 80px;
    }

    .stage-form-wrap .stage-card {
      padding: 18px;
    }

    .stage-form-wrap .stage-title {
      font-size: 26px;
    }
  }
</style>

<section class="stage-form-wrap">
  <div class="stage-card">
    <div class="stage-header">
      <h1 class="stage-title">Demande de Stage</h1>
      <div class="stage-auth-actions">
        <?php if (!$isLoggedInUser): ?>
          <a class="stage-link-btn" href="login.php?redirect=<?php echo urlencode('demande_stage.php'); ?>">Connexion</a>
        <?php else: ?>
          <a class="stage-link-btn" href="logout.php">Deconnexion</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!empty($stageErrors)): ?>
      <div class="stage-alert stage-alert-error">
        <?php foreach ($stageErrors as $err): ?>
          <div><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($stageSuccess !== ''): ?>
      <div class="stage-alert stage-alert-success"><?php echo htmlspecialchars($stageSuccess, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <?php if ($stageInfo !== ''): ?>
      <div class="stage-alert stage-alert-info"><?php echo $stageInfo; ?></div>
    <?php endif; ?>

    <div class="stage-muted">
      <?php if ($isLoggedInUser): ?>
        Connecte en tant que <strong><?php echo htmlspecialchars($currentUserEmail, ENT_QUOTES, 'UTF-8'); ?></strong>.
        Vous pouvez modifier et resoumettre votre dossier.
      <?php else: ?>
        Premiere soumission: votre compte sera cree automatiquement et un mot de passe temporaire sera envoye par email.
      <?php endif; ?>
    </div>

    <form method="post" enctype="multipart/form-data" style="margin-top:16px;">
      <input type="hidden" name="stage_action" value="submit_stage">

      <div class="stage-grid">
        <div class="stage-field">
          <label class="stage-label">Nom et prenom *</label>
          <input class="stage-input" type="text" name="nom_prenom" required value="<?php echo htmlspecialchars($prefill['nom_prenom'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="stage-field">
          <label class="stage-label">Email *</label>
          <input class="stage-input" type="email" name="email" required value="<?php echo htmlspecialchars($prefill['email'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo $isLoggedInUser ? 'readonly' : ''; ?>>
        </div>
        <div class="stage-field">
          <label class="stage-label">Telephone</label>
          <input class="stage-input" type="text" name="telephone" value="<?php echo htmlspecialchars($prefill['telephone'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="stage-field">
          <label class="stage-label">Adresse</label>
          <input class="stage-input" type="text" name="adresse" value="<?php echo htmlspecialchars($prefill['adresse'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="stage-field">
          <label class="stage-label">Date de naissance</label>
          <input class="stage-input" type="date" name="date_naissance" value="<?php echo htmlspecialchars($prefill['date_naissance'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="stage-field">
          <label class="stage-label">Lieu de naissance</label>
          <input class="stage-input" type="text" name="lieu_naissance" value="<?php echo htmlspecialchars($prefill['lieu_naissance'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="stage-field">
          <label class="stage-label">Etablissement</label>
          <input class="stage-input" type="text" name="etablissement" value="<?php echo htmlspecialchars($prefill['etablissement'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="stage-field">
          <label class="stage-label">Filiere / specialite</label>
          <input class="stage-input" type="text" name="filiere" value="<?php echo htmlspecialchars($prefill['filiere'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="stage-field">
          <label class="stage-label">Niveau</label>
          <select class="stage-select" name="niveau">
            <?php
              $niveaux = ['Licence 2', 'Licence 3', 'Master 1', 'Master 2', 'Ingenieur', 'Autre'];
              foreach ($niveaux as $nv):
                $selected = ($prefill['niveau'] === $nv) ? 'selected' : '';
            ?>
              <option value="<?php echo htmlspecialchars($nv, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $selected; ?>><?php echo htmlspecialchars($nv, ENT_QUOTES, 'UTF-8'); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="stage-field">
          <label class="stage-label">Domaine</label>
          <select class="stage-select" name="domaine">
            <?php
              $domaines = ['Developpement web', 'Developpement mobile', 'Marketing digital', 'Comptabilite', 'Data / IA'];
              foreach ($domaines as $dm):
                $selected = ($prefill['domaine'] === $dm) ? 'selected' : '';
            ?>
              <option value="<?php echo htmlspecialchars($dm, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $selected; ?>><?php echo htmlspecialchars($dm, ENT_QUOTES, 'UTF-8'); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="stage-field">
          <label class="stage-label">Debut stage</label>
          <input class="stage-input" type="date" name="stage_debut" value="<?php echo htmlspecialchars($prefill['stage_debut'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="stage-field">
          <label class="stage-label">Fin stage</label>
          <input class="stage-input" type="date" name="stage_fin" value="<?php echo htmlspecialchars($prefill['stage_fin'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="stage-field">
          <label class="stage-label">Duree (semaines)</label>
          <input class="stage-input" type="number" min="1" max="52" name="duree_semaines" value="<?php echo htmlspecialchars((string)$prefill['duree_semaines'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="stage-field full-row">
          <label class="stage-label">Lettre de motivation</label>
          <textarea class="stage-textarea" rows="5" name="lettre_motivation"><?php echo htmlspecialchars($prefill['lettre_motivation'], ENT_QUOTES, 'UTF-8'); ?></textarea>
        </div>
      </div>

      <div class="stage-section-title">Documents PDF (optionnels)</div>
      <div class="stage-files">
        <div class="stage-file">
          <div>CV</div>
          <?php if (!empty($existingStage['cv_path'])): ?>
            <div><a class="stage-link-btn" target="_blank" href="<?php echo htmlspecialchars($existingStage['cv_path'], ENT_QUOTES, 'UTF-8'); ?>">Voir actuel</a></div>
          <?php endif; ?>
          <input type="file" name="cv_file" accept="application/pdf">
        </div>
        <div class="stage-file">
          <div>Lettre de recommandation</div>
          <?php if (!empty($existingStage['reco_path'])): ?>
            <div><a class="stage-link-btn" target="_blank" href="<?php echo htmlspecialchars($existingStage['reco_path'], ENT_QUOTES, 'UTF-8'); ?>">Voir actuel</a></div>
          <?php endif; ?>
          <input type="file" name="reco_file" accept="application/pdf">
        </div>
        <div class="stage-file">
          <div>Introduction ecole</div>
          <?php if (!empty($existingStage['intro_path'])): ?>
            <div><a class="stage-link-btn" target="_blank" href="<?php echo htmlspecialchars($existingStage['intro_path'], ENT_QUOTES, 'UTF-8'); ?>">Voir actuel</a></div>
          <?php endif; ?>
          <input type="file" name="intro_file" accept="application/pdf">
        </div>
      </div>

      <div class="stage-actions">
        <button class="stage-btn" type="submit"><?php echo $isLoggedInUser ? 'Mettre a jour et resoumettre' : 'Soumettre ma demande'; ?></button>
      </div>
    </form>

    <?php if ($isLoggedInUser): ?>
      <div class="stage-section-title">Changer mon mot de passe</div>
      <form method="post">
        <input type="hidden" name="stage_action" value="change_password">
        <div class="stage-grid">
          <div class="stage-field">
            <label class="stage-label">Ancien mot de passe</label>
            <input class="stage-input" type="password" name="old_password" required>
          </div>
          <div class="stage-field">
            <label class="stage-label">Nouveau mot de passe</label>
            <input class="stage-input" type="password" name="new_password" required minlength="6">
          </div>
          <div class="stage-field">
            <label class="stage-label">Confirmer nouveau mot de passe</label>
            <input class="stage-input" type="password" name="confirm_password" required minlength="6">
          </div>
        </div>
        <div class="stage-actions">
          <button class="stage-btn" type="submit">Changer le mot de passe</button>
        </div>
      </form>
    <?php endif; ?>
  </div>
</section>
