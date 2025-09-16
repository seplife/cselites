<?php
// =====================================
// config/database.php
// Configuration de la base de données
// =====================================

// Configuration de la base de données
$db_host = 'localhost';
$db_name = 'db_webelites';
$db_user = 'root';
$db_pass = '';
$db_charset = 'utf8mb4';

// Configuration PDO
$pdo_options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$db_charset}"
];

// Fonction pour créer une connexion PDO
function getDatabase() {
    global $db_host, $db_name, $db_user, $db_pass, $db_charset, $pdo_options;
    
    try {
        $dsn = "mysql:host={$db_host};dbname={$db_name};charset={$db_charset}";
        $pdo = new PDO($dsn, $db_user, $db_pass, $pdo_options);
        return $pdo;
    } catch(PDOException $e) {
        // En mode développement, afficher l'erreur
        if (defined('DEBUG') && DEBUG === true) {
            die("Erreur de connexion à la base de données : " . $e->getMessage());
        } else {
            // En production, log l'erreur et afficher un message générique
            error_log("Erreur de connexion BDD : " . $e->getMessage());
            die("Erreur de connexion à la base de données. Veuillez réessayer plus tard.");
        }
    }
}

// Initialisation de la connexion globale
try {
    $pdo = getDatabase();
} catch(Exception $e) {
    $pdo = null;
}

// Fonction pour vérifier la connexion
function verifierConnexionBDD() {
    global $pdo;
    return $pdo !== null;
}

// Configuration des constantes
define('DB_HOST', $db_host);
define('DB_NAME', $db_name);
define('DB_USER', $db_user);
define('DB_CHARSET', $db_charset);

// Mode debug (à désactiver en production)
define('DEBUG', true);

?>