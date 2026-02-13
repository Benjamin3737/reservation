<?php

// Crear la base de datos SQLite
$dbPath = __DIR__ . '/var/app.db';
$dir = dirname($dbPath);

if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

// Créer la base de données SQLite
$db = new PDO('sqlite:' . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Créer les tables
$db->exec('
CREATE TABLE IF NOT EXISTS "user" (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email VARCHAR(255) NOT NULL UNIQUE,
    roles VARCHAR(255) NOT NULL DEFAULT "ROLE_USER",
    password VARCHAR(255) NOT NULL
)
');

$db->exec('
CREATE TABLE IF NOT EXISTS service (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(255) NOT NULL,
    description VARCHAR(255) NOT NULL
)
');

$db->exec('
CREATE TABLE IF NOT EXISTS reservation (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    start_at DATETIME NOT NULL,
    end_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES service (id) ON DELETE CASCADE
)
');

// Insérer les services par défaut
$services = [
    ['name' => 'Spa', 'description' => 'Détente et relaxation au spa'],
    ['name' => 'Massage', 'description' => 'Massage thérapeutique professionnel'],
    ['name' => 'Salle de sport', 'description' => 'Accès complet à la salle de sport'],
    ['name' => 'Espace détente', 'description' => 'Accès privatif à un espace détente'],
];

$stmt = $db->prepare('SELECT COUNT(*) as count FROM service');
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);

if ($result['count'] == 0) {
    $stmt = $db->prepare('INSERT INTO service (name, description) VALUES (?, ?)');
    foreach ($services as $service) {
        $stmt->execute([$service['name'], $service['description']]);
    }
    echo "✓ Services créés\n";
} else {
    echo "✓ Services déjà existants\n";
}

echo "✓ Base de données SQLite créée avec succès: " . $dbPath . "\n";
