<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publication Automatique - Ghostroar</title>
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Century Gothic', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 15px;
            padding: 40px;
            max-width: 800px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        
        h1 {
            color: #0ea603;
            text-align: center;
            margin-bottom: 30px;
            font-size: 32px;
        }
        
        .result-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid #0ea603;
        }
        
        .result-box h2 {
            color: #333;
            font-size: 20px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .result-box h2 i {
            color: #0ea603;
        }
        
        .stat {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #ddd;
        }
        
        .stat:last-child {
            border-bottom: none;
        }
        
        .stat-label {
            color: #666;
            font-weight: 600;
        }
        
        .stat-value {
            color: #0ea603;
            font-weight: bold;
            font-size: 18px;
        }
        
        .success {
            color: #28a745;
        }
        
        .error {
            color: #dc3545;
        }
        
        .timestamp {
            text-align: center;
            color: #666;
            font-size: 14px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
        }
        
        .btn {
            display: inline-block;
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            color: white;
            padding: 12px 30px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            margin: 10px 5px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(14, 166, 3, 0.3);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #6c757d, #5a6268);
        }
        
        .actions {
            text-align: center;
            margin-top: 30px;
        }
        
        .loading {
            text-align: center;
            padding: 40px;
        }
        
        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #0ea603;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .icon-success {
            color: #28a745;
            font-size: 48px;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .icon-error {
            color: #dc3545;
            font-size: 48px;
            text-align: center;
            margin-bottom: 20px;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-robot"></i> Publication Automatique</h1>
        
        <div id="loading" class="loading">
            <div class="spinner"></div>
            <p>Traitement en cours...</p>
        </div>
        
        <div id="results" style="display: none;">
            <!-- Les résultats seront affichés ici -->
        </div>
        
        <div class="actions">
            <button class="btn" onclick="runAutoPublish()">
                <i class="fas fa-sync-alt"></i> Relancer
            </button>
            <a href="admin_ecrire_article.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>
    </div>
    
    <script>
        function runAutoPublish() {
            document.getElementById('loading').style.display = 'block';
            document.getElementById('results').style.display = 'none';
            
            fetch('auto_publish_articles.php')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('loading').style.display = 'none';
                    displayResults(data);
                })
                .catch(error => {
                    document.getElementById('loading').style.display = 'none';
                    displayError(error);
                });
        }
        
        function displayResults(data) {
            const resultsDiv = document.getElementById('results');
            
            let html = '';
            
            // Résultats de publication
            if (data.publish) {
                const publishSuccess = data.publish.success;
                const publishCount = data.publish.published_count;
                
                html += `
                    <div class="result-box">
                        <h2>
                            <i class="fas fa-${publishSuccess ? 'check-circle success' : 'exclamation-circle error'}"></i>
                            Publication des articles programmés
                        </h2>
                        <div class="stat">
                            <span class="stat-label">Articles publiés :</span>
                            <span class="stat-value ${publishSuccess ? 'success' : 'error'}">${publishCount}</span>
                        </div>
                        <div class="stat">
                            <span class="stat-label">Statut :</span>
                            <span class="stat-value ${publishSuccess ? 'success' : 'error'}">
                                ${publishSuccess ? 'Succès' : 'Erreur'}
                            </span>
                        </div>
                        ${data.publish.message ? `
                        <div class="stat">
                            <span class="stat-label">Message :</span>
                            <span style="color: #666;">${data.publish.message}</span>
                        </div>
                        ` : ''}
                    </div>
                `;
            }
            
            // Résultats d'archivage
            if (data.archive) {
                const archiveSuccess = data.archive.success;
                const archiveCount = data.archive.archived_count;
                
                html += `
                    <div class="result-box">
                        <h2>
                            <i class="fas fa-${archiveSuccess ? 'check-circle success' : 'exclamation-circle error'}"></i>
                            Archivage des anciens articles
                        </h2>
                        <div class="stat">
                            <span class="stat-label">Articles archivés :</span>
                            <span class="stat-value ${archiveSuccess ? 'success' : 'error'}">${archiveCount}</span>
                        </div>
                        <div class="stat">
                            <span class="stat-label">Statut :</span>
                            <span class="stat-value ${archiveSuccess ? 'success' : 'error'}">
                                ${archiveSuccess ? 'Succès' : 'Erreur'}
                            </span>
                        </div>
                        ${data.archive.message ? `
                        <div class="stat">
                            <span class="stat-label">Message :</span>
                            <span style="color: #666;">${data.archive.message}</span>
                        </div>
                        ` : ''}
                    </div>
                `;
            }
            
            // Timestamp
            if (data.timestamp) {
                html += `
                    <div class="timestamp">
                        <i class="far fa-clock"></i> Exécuté le ${data.timestamp}
                    </div>
                `;
            }
            
            resultsDiv.innerHTML = html;
            resultsDiv.style.display = 'block';
        }
        
        function displayError(error) {
            const resultsDiv = document.getElementById('results');
            
            resultsDiv.innerHTML = `
                <div class="icon-error">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="result-box">
                    <h2><i class="fas fa-exclamation-circle error"></i> Erreur</h2>
                    <div class="stat">
                        <span class="stat-label">Message :</span>
                        <span class="error">Une erreur est survenue lors de l'exécution</span>
                    </div>
                    <div class="stat">
                        <span class="stat-label">Détails :</span>
                        <span style="color: #666;">${error.message || 'Erreur inconnue'}</span>
                    </div>
                </div>
            `;
            
            resultsDiv.style.display = 'block';
        }
        
        // Exécuter automatiquement au chargement de la page
        window.addEventListener('DOMContentLoaded', function() {
            runAutoPublish();
        });
    </script>
</body>
</html>
