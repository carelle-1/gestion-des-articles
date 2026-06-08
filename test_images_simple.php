<?php
// Test SIMPLE pour voir les images
echo '<h1>Test Simple des Images</h1>';
echo '<p>Vérifiez que les URLs suivantes fonctionnent :</p>';

$images = [
    '692d7b4eed5a4_1764588366.jpg',
    '692e115323de1_1764626771.jpg',
    '692e11dcccda4_1764626908.jpg',
    '692e1950bc992_1764628816.jpg',
    '692e32f16e4b8_1764635377.jpg'
];

foreach ($images as $image) {
    $path = 'uploads/images/' . $image;
    $url = 'http://' . $_SERVER['HTTP_HOST'] . '/' . $path;
    
    echo '<div style="margin:20px; padding:20px; border:1px solid #ddd; border-radius:10px;">';
    echo '<h3>Image : ' . $image . '</h3>';
    echo '<p>Chemin : ' . $path . '</p>';
    echo '<p>URL : <a href="' . $url . '" target="_blank">' . $url . '</a></p>';
    
    if (file_exists($path)) {
        echo '<p style="color:green;">✓ Fichier existe sur le serveur</p>';
        echo '<img src="' . $path . '" style="max-width:300px; border:2px solid green;">';
    } else {
        echo '<p style="color:red;">✗ Fichier NON TROUVÉ</p>';
    }
    
    echo '</div>';
}

// Test direct avec HTML simple
echo '<h2>Test direct HTML :</h2>';
echo '<div style="display:flex; flex-wrap:wrap; gap:20px;">';
foreach ($images as $image) {
    echo '<div>';
    echo '<p>' . $image . '</p>';
    echo '<img src="uploads/images/' . $image . '" style="width:200px; height:150px; object-fit:cover; border:1px solid #ccc;" 
          onerror="this.onerror=null; this.style.border=\'2px solid red\'; this.alt=\'ERREUR\'; console.error(\'Erreur image: \' + this.src)">';
    echo '</div>';
}
echo '</div>';
?>