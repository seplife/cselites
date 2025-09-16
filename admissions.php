<?php
session_start();

require_once 'config/database.php';
require_once 'includes/functions.php';

try {
    $pdo = getDatabase();
    $frais_scolarite = [];

    if ($pdo) {
        $stmt = $pdo->prepare("SELECT nom, frais_scolarite FROM classes ORDER BY niveau");
        $stmt->execute();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $classe) {
            $frais_scolarite[$classe['nom']] = $classe['frais_scolarite'];
        }
    }

    if (empty($frais_scolarite)) {
        $frais_scolarite = [
            '6ème' => 65000,
            '5ème' => 65000,
            '4ème' => 65000,
            '3ème' => 85000,
            '2nde' => 85000,
            '1ère' => 105000,
            'Tle A & D' => 105000
        ];
    }

    $annees_disponibles = [];
    if ($pdo) {
        $stmt = $pdo->prepare("SELECT annee FROM annees_scolaires ORDER BY date_debut DESC");
        $stmt->execute();
        $annees_disponibles = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    if (empty($annees_disponibles)) {
        $annees_disponibles = ['2025-2026', '2024-2025'];
    }
} catch (Exception $e) {
    error_log("Erreur page admissions : " . $e->getMessage());
    $frais_scolarite = [
        '6ème' => 65000,
        '5ème' => 65000,
        '4ème' => 65000,
        '3ème' => 85000,
        '2nde' => 85000,
        '1ère' => 105000,
        'Tle A & D' => 105000
    ];
    $annees_disponibles = ['2025-2026', '2024-2025'];
}

// CSRF
if (function_exists('generateCSRFToken')) {
    $csrf_token = generateCSRFToken();
} else {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    $csrf_token = $_SESSION['csrf_token'];
}

$form_submitted = false;
$form_success = false;
$form_errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admission_form'])) {
    $form_submitted = true;

    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        $form_errors[] = 'Erreur de sécurité. Veuillez recharger la page.';
    } else {
        $required_fields = ['nom', 'prenoms', 'date_naissance', 'sexe', 'classe', 'telephone'];

        foreach ($required_fields as $field) {
            if (empty($_POST[$field] ?? '')) {
                $form_errors[] = "Le champ " . str_replace('_', ' ', $field) . " est requis.";
            }
        }

        if (!empty($_POST['email']) && !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            $form_errors[] = "L'adresse email n'est pas valide.";
        }

        if (!empty($_POST['telephone']) && !preg_match('/^\+?\d{8,15}$/', $_POST['telephone'])) {
            $form_errors[] = "Le numéro de téléphone n'est pas valide.";
        }

        if (!empty($_POST['date_naissance'])) {
            $date_naissance = DateTime::createFromFormat('Y-m-d', $_POST['date_naissance']);
            if (!$date_naissance) {
                $form_errors[] = "La date de naissance n'est pas valide.";
            } else {
                $age = $date_naissance->diff(new DateTime())->y;
                if ($age < 10 || $age > 18) {
                    $form_errors[] = "L'âge doit être compris entre 10 et 18 ans.";
                }
            }
        }

        if (empty($form_errors) && $pdo) {
            try {
                $pdo->beginTransaction();

                $numero_demande = 'ADM-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

                $stmt = $pdo->prepare("
                    INSERT INTO demandes_admission (
                        numero_demande, nom, prenoms, date_naissance, sexe, classe_demandee,
                        etablissement_precedent, nom_pere, profession_pere, nom_mere, profession_mere,
                        telephone, email, adresse, commentaires, statut, date_demande
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'en_attente', NOW())
                ");

                $stmt->execute([
                    $numero_demande,
                    $_POST['nom'] ?? '',
                    $_POST['prenoms'] ?? '',
                    $_POST['date_naissance'] ?? '',
                    $_POST['sexe'] ?? '',
                    $_POST['classe'] ?? '',
                    $_POST['etablissement_precedent'] ?? '',
                    $_POST['nom_pere'] ?? '',
                    $_POST['profession_pere'] ?? '',
                    $_POST['nom_mere'] ?? '',
                    $_POST['profession_mere'] ?? '',
                    $_POST['telephone'] ?? '',
                    $_POST['email'] ?? '',
                    $_POST['adresse'] ?? '',
                    $_POST['commentaires'] ?? ''
                ]);

                $pdo->commit();
                $form_success = true;

                if (function_exists('envoyerEmail') && !empty($_POST['email'])) {
                    $sujet = "Confirmation de demande d'admission - CSED";
                    $message = "
                        <h2>Demande d'admission reçue</h2>
                        <p>Bonjour,</p>
                        <p>Nous avons bien reçu votre demande d'admission pour <strong>{$_POST['prenoms']} {$_POST['nom']}</strong>.</p>
                        <p><strong>Numéro de demande :</strong> $numero_demande</p>
                        <p>Notre équipe vous contactera dans les plus brefs délais.</p>
                        <p>Cordialement,<br>L'équipe du CSED</p>
                    ";
                    envoyerEmail($_POST['email'], $sujet, $message);
                }

                $_SESSION['admission_success'] = $numero_demande;
                header('Location: admissions.php?success=1');
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                error_log("Erreur insertion admission : " . $e->getMessage());
                $form_errors[] = "Erreur lors de l'enregistrement. Veuillez réessayer.";
            }
        }
    }
}

$success_numero = null;
if (isset($_GET['success']) && isset($_SESSION['admission_success'])) {
    $success_numero = $_SESSION['admission_success'];
    unset($_SESSION['admission_success']);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admissions - Cours Secondaire Elites Divo</title>
    <meta name="description" content="Rejoignez le Cours Secondaire Elites Divo. Processus d'admission simple, frais transparents et accompagnement personnalisé.">
    <meta name="keywords" content="admission, inscription, CSED, Divo, collège, éducation, frais scolarité">
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
</head>
<body class="font-inter bg-gray-50">
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Page Header -->
    <section class="bg-gradient-to-br from-blue-900 via-blue-800 to-blue-700 text-white pt-20 pb-12 relative overflow-hidden">
        <!-- Background decorative elements -->
        <div class="absolute inset-0">
            <div class="absolute top-20 right-10 w-32 h-32 bg-yellow-400 rounded-full opacity-10 animate-pulse"></div>
            <div class="absolute bottom-10 left-20 w-24 h-24 bg-white rounded-full opacity-5 animate-bounce"></div>
        </div>
        
        <div class="max-w-7xl mx-auto px-4 text-center relative">
            <h1 class="text-4xl md:text-5xl font-bold mb-4">Admissions</h1>
            <p class="text-xl opacity-90 max-w-3xl mx-auto">Rejoignez notre communauté éducative d'excellence et donnez à votre enfant les clés de la réussite</p>
            
            <!-- Breadcrumb -->
            <nav class="mt-8">
                <ol class="flex justify-center space-x-2 text-sm opacity-80">
                    <li><a href="index.php" class="hover:text-yellow-300">Accueil</a></li>
                    <li><i class="fas fa-chevron-right mx-2"></i></li>
                    <li class="text-yellow-300">Admissions</li>
                </ol>
            </nav>
        </div>
    </section>

    <!-- Message de succès -->
    <?php if ($success_numero): ?>
    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mx-4 mt-4 rounded-r">
        <div class="flex items-center">
            <i class="fas fa-check-circle mr-3"></i>
            <div>
                <h4 class="font-bold">Demande d'admission envoyée avec succès !</h4>
                <p>Votre numéro de demande : <strong><?= htmlspecialchars($success_numero) ?></strong></p>
                <p class="text-sm">Nous vous contacterons dans les plus brefs délais.</p>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Messages d'erreur -->
    <?php if (!empty($form_errors)): ?>
    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mx-4 mt-4 rounded-r">
        <h4 class="font-bold mb-2">Erreurs détectées :</h4>
        <ul class="list-disc list-inside">
            <?php foreach ($form_errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <!-- Processus d'admission -->
    <section class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4">
            <div class="text-center mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Processus d'admission</h2>
                <p class="text-gray-600 text-lg max-w-3xl mx-auto">Suivez ces étapes simples pour inscrire votre enfant dans notre établissement</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <div class="text-center group">
                    <div class="bg-gradient-to-r from-blue-500 to-blue-600 text-white w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-6 text-2xl font-bold group-hover:scale-110 transition-transform duration-300 shadow-lg">1</div>
                    <h3 class="text-lg font-semibold mb-3">Pré-inscription</h3>
                    <p class="text-gray-600 leading-relaxed">Remplissez le formulaire en ligne ci-dessous ou venez directement au secrétariat</p>
                </div>
                
                <div class="text-center group">
                    <div class="bg-gradient-to-r from-green-500 to-green-600 text-white w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-6 text-2xl font-bold group-hover:scale-110 transition-transform duration-300 shadow-lg">2</div>
                    <h3 class="text-lg font-semibold mb-3">Constitution du dossier</h3>
                    <p class="text-gray-600 leading-relaxed">Préparez votre dossier avec toutes les pièces requises selon la liste fournie</p>
                </div>
                
                <div class="text-center group">
                    <div class="bg-gradient-to-r from-purple-500 to-purple-600 text-white w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-6 text-2xl font-bold group-hover:scale-110 transition-transform duration-300 shadow-lg">3</div>
                    <h3 class="text-lg font-semibold mb-3">Entretien pédagogique</h3>
                    <p class="text-gray-600 leading-relaxed">Rencontre avec notre équipe pédagogique pour évaluer le profil de l'élève</p>
                </div>
                
                <div class="text-center group">
                    <div class="bg-gradient-to-r from-yellow-500 to-orange-500 text-white w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-6 text-2xl font-bold group-hover:scale-110 transition-transform duration-300 shadow-lg">4</div>
                    <h3 class="text-lg font-semibold mb-3">Confirmation</h3>
                    <p class="text-gray-600 leading-relaxed">Confirmation de l'inscription et règlement des frais d'inscription</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Formulaire d'inscription -->
    <section class="py-16 bg-gray-50" id="formulaire-inscription">
        <div class="max-w-4xl mx-auto px-4">
            <div class="bg-white rounded-2xl shadow-xl p-8">
                <div class="text-center mb-8">
                    <h2 class="text-2xl md:text-3xl font-bold text-gray-900 mb-4">Formulaire de pré-inscription</h2>
                    <p class="text-gray-600">Remplissez ce formulaire pour débuter le processus d'admission</p>
                </div>
                
                <form id="admission-form" method="POST" action="admissions.php#formulaire-inscription" class="space-y-8">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                    <input type="hidden" name="admission_form" value="1">
                    
                    <!-- Informations de l'élève -->
                    <div class="bg-blue-50 p-6 rounded-xl border border-blue-200">
                        <h3 class="text-lg font-semibold mb-6 text-blue-800 flex items-center">
                            <i class="fas fa-user-graduate mr-2"></i>Informations de l'élève
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Nom de famille *</label>
                                <input type="text" name="nom" required 
                                       value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>"
                                       class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Prénoms *</label>
                                <input type="text" name="prenoms" required 
                                       value="<?= htmlspecialchars($_POST['prenoms'] ?? '') ?>"
                                       class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Date de naissance *</label>
                                <input type="date" name="date_naissance" required 
                                       value="<?= htmlspecialchars($_POST['date_naissance'] ?? '') ?>"
                                       class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Sexe *</label>
                                <select name="sexe" required class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                                    <option value="">Sélectionner</option>
                                    <option value="M" <?= (($_POST['sexe'] ?? '') === 'M') ? 'selected' : '' ?>>Masculin</option>
                                    <option value="F" <?= (($_POST['sexe'] ?? '') === 'F') ? 'selected' : '' ?>>Féminin</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Classe demandée *</label>
                                <select name="classe" required class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                                    <option value="">Sélectionner une classe</option>
                                    <?php foreach (array_keys($frais_scolarite) as $classe): ?>
                                        <option value="<?= htmlspecialchars($classe) ?>" 
                                                <?= (($_POST['classe'] ?? '') === $classe) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($classe) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Établissement précédent</label>
                                <input type="text" name="etablissement_precedent" 
                                       value="<?= htmlspecialchars($_POST['etablissement_precedent'] ?? '') ?>"
                                       placeholder="Nom de l'établissement précédent"
                                       class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                            </div>
                        </div>
                    </div>

                    <!-- Informations des parents -->
                    <div class="bg-green-50 p-6 rounded-xl border border-green-200">
                        <h3 class="text-lg font-semibold mb-6 text-green-800 flex items-center">
                            <i class="fas fa-users mr-2"></i>Informations des parents/tuteur
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Nom complet du père</label>
                                <input type="text" name="nom_pere" 
                                       value="<?= htmlspecialchars($_POST['nom_pere'] ?? '') ?>"
                                       class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Profession du père</label>
                                <input type="text" name="profession_pere" 
                                       value="<?= htmlspecialchars($_POST['profession_pere'] ?? '') ?>"
                                       class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Nom complet de la mère</label>
                                <input type="text" name="nom_mere" 
                                       value="<?= htmlspecialchars($_POST['nom_mere'] ?? '') ?>"
                                       class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Profession de la mère</label>
                                <input type="text" name="profession_mere" 
                                       value="<?= htmlspecialchars($_POST['profession_mere'] ?? '') ?>"
                                       class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Téléphone principal *</label>
                                <input type="tel" name="telephone" required 
                                       value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>"
                                       placeholder="+225 XX XX XX XX XX"
                                       class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                                <input type="email" name="email" 
                                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                       placeholder="exemple@email.com"
                                       class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                            </div>
                        </div>
                        <div class="mt-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Adresse complète *</label>
                            <textarea name="adresse" required rows="3" 
                                      placeholder="Adresse complète de résidence"
                                      class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all"><?= htmlspecialchars($_POST['adresse'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- Documents requis -->
                    <div class="bg-yellow-50 p-6 rounded-xl border border-yellow-200">
                        <h3 class="text-lg font-semibold mb-6 text-yellow-800 flex items-center">
                            <i class="fas fa-folder-open mr-2"></i>Documents à fournir lors du dépôt du dossier
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <label class="flex items-center p-3 bg-white rounded-lg border border-yellow-300 hover:bg-yellow-50 cursor-pointer transition-colors">
                                <input type="checkbox" name="documents[]" value="acte_naissance" class="mr-3 text-blue-600">
                                <span class="text-sm"><i class="fas fa-file-alt mr-2 text-yellow-600"></i>Extrait d'acte de naissance</span>
                            </label>
                            <label class="flex items-center p-3 bg-white rounded-lg border border-yellow-300 hover:bg-yellow-50 cursor-pointer transition-colors">
                                <input type="checkbox" name="documents[]" value="bulletin" class="mr-3 text-blue-600">
                                <span class="text-sm"><i class="fas fa-chart-bar mr-2 text-yellow-600"></i>Bulletins des 2 dernières années</span>
                            </label>
                            <label class="flex items-center p-3 bg-white rounded-lg border border-yellow-300 hover:bg-yellow-50 cursor-pointer transition-colors">
                                <input type="checkbox" name="documents[]" value="photos" class="mr-3 text-blue-600">
                                <span class="text-sm"><i class="fas fa-camera mr-2 text-yellow-600"></i>4 photos d'identité récentes</span>
                            </label>
                            <label class="flex items-center p-3 bg-white rounded-lg border border-yellow-300 hover:bg-yellow-50 cursor-pointer transition-colors">
                                <input type="checkbox" name="documents[]" value="certificat_medical" class="mr-3 text-blue-600">
                                <span class="text-sm"><i class="fas fa-heartbeat mr-2 text-yellow-600"></i>Certificat médical</span>
                            </label>
                            <label class="flex items-center p-3 bg-white rounded-lg border border-yellow-300 hover:bg-yellow-50 cursor-pointer transition-colors">
                                <input type="checkbox" name="documents[]" value="certificat_scolarite" class="mr-3 text-blue-600">
                                <span class="text-sm"><i class="fas fa-school mr-2 text-yellow-600"></i>Certificat de scolarité</span>
                            </label>
                            <label class="flex items-center p-3 bg-white rounded-lg border border-yellow-300 hover:bg-yellow-50 cursor-pointer transition-colors">
                                <input type="checkbox" name="documents[]" value="carte_identite" class="mr-3 text-blue-600">
                                <span class="text-sm"><i class="fas fa-id-card mr-2 text-yellow-600"></i>Copie CNI des parents</span>
                            </label>
                        </div>
                    </div>

                    <!-- Commentaires -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Commentaires ou demandes particulières</label>
                        <textarea name="commentaires" rows="4" 
                                  placeholder="Allergies, besoins spéciaux, demande de transport scolaire, questions particulières..."
                                  class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all"><?= htmlspecialchars($_POST['commentaires'] ?? '') ?></textarea>
                    </div>

                    <!-- Acceptation des conditions -->
                    <div class="bg-gray-50 p-6 rounded-xl border border-gray-200">
                        <label class="flex items-start cursor-pointer">
                            <input type="checkbox" name="conditions" required class="mr-3 mt-1 text-blue-600">
                            <span class="text-sm text-gray-700">
                                J'accepte les <a href="mentions-legales.php" target="_blank" class="text-blue-600 underline hover:text-blue-800">conditions générales</a> et le <a href="reglement-interieur.php" target="_blank" class="text-blue-600 underline hover:text-blue-800">règlement intérieur</a> de l'établissement. *
                            </span>
                        </label>
                        <p class="text-xs text-gray-500 mt-2">
                            En soumettant ce formulaire, vous autorisez l'établissement à traiter vos données personnelles dans le cadre du processus d'admission, conformément à notre politique de confidentialité.
                        </p>
                    </div>

                    <!-- Bouton de soumission -->
                    <div class="text-center pt-6">
                        <button type="submit" class="bg-gradient-to-r from-blue-600 to-blue-700 text-white px-8 py-4 rounded-xl font-semibold text-lg hover:from-blue-700 hover:to-blue-800 transition-all transform hover:scale-105 shadow-lg">
                            <i class="fas fa-paper-plane mr-2"></i>Soumettre la demande d'admission
                        </button>
                        <p class="text-sm text-gray-500 mt-3">
                            Après soumission, vous recevrez un email de confirmation avec votre numéro de demande.
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- Frais de scolarité -->
    <section class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4">
            <div class="text-center mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Frais de scolarité <?= $annees_disponibles[0] ?></h2>
                <p class="text-gray-600 text-lg max-w-3xl mx-auto">Tarifs transparents et modalités de paiement flexibles pour une éducation de qualité accessible</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
                <?php 
             $colors = [
                "6ème"     => ['from-blue-600', 'to-blue-700', 'text-blue-200'],
                "5ème"     => ['from-green-600', 'to-green-700', 'text-green-200'],
                "4ème"     => ['from-purple-600', 'to-purple-700', 'text-purple-200'],
                "3ème"     => ['from-red-600', 'to-red-700', 'text-red-200'],
                "2nde"     => ['from-yellow-600', 'to-yellow-700', 'text-yellow-200'],
                "1ère"     => ['from-indigo-600', 'to-indigo-700', 'text-indigo-200'],
                "Tle A & D"=> ['from-pink-600', 'to-pink-700', 'text-pink-200'],
            ];

                
                foreach ($frais_scolarite as $classe => $montant):
                    $color = $colors[$classe] ?? ['from-gray-600', 'to-gray-700', 'text-gray-200'];
                ?>
                <div class="bg-gradient-to-br <?= $color[0] ?> <?= $color[1] ?> text-white p-6 rounded-2xl text-center transform hover:scale-105 transition-all duration-300 shadow-xl">
                    <h3 class="text-2xl font-bold mb-3"><?= htmlspecialchars($classe) ?></h3>
                    <div class="text-3xl md:text-4xl font-bold mb-2"><?= number_format($montant, 0, ',', ' ') ?></div>
                    <p class="<?= $color[2] ?> text-sm">FCFA par an</p>
                    <div class="mt-4 pt-4 border-t border-white border-opacity-20">
                        <p class="text-sm opacity-90">Paiement en 3 tranches possible</p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Détails des frais -->
            <div class="bg-blue-50 p-8 rounded-2xl border border-blue-200">
                <h4 class="font-semibold text-lg mb-6 text-blue-800 flex items-center">
                    <i class="fas fa-check-circle mr-2"></i>Les frais de scolarité incluent :
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div class="flex items-center p-3 bg-white rounded-lg shadow-sm">
                        <i class="fas fa-graduation-cap text-blue-600 mr-3"></i>
                        <span class="text-sm">Frais d'inscription et de dossier</span>
                    </div>
                    <div class="flex items-center p-3 bg-white rounded-lg shadow-sm">
                        <i class="fas fa-book text-green-600 mr-3"></i>
                        <span class="text-sm">Manuels scolaires et supports</span>
                    </div>
                    <div class="flex items-center p-3 bg-white rounded-lg shadow-sm">
                        <i class="fas fa-flask text-purple-600 mr-3"></i>
                        <span class="text-sm">Activités pédagogiques et sorties</span>
                    </div>
                    <div class="flex items-center p-3 bg-white rounded-lg shadow-sm">
                        <i class="fas fa-shield-alt text-red-600 mr-3"></i>
                        <span class="text-sm">Assurance scolaire complète</span>
                    </div>
                    <div class="flex items-center p-3 bg-white rounded-lg shadow-sm">
                        <i class="fas fa-book-reader text-yellow-600 mr-3"></i>
                        <span class="text-sm">Accès bibliothèque et CDI</span>
                    </div>
                    <div class="flex items-center p-3 bg-white rounded-lg shadow-sm">
                        <i class="fas fa-laptop text-indigo-600 mr-3"></i>
                        <span class="text-sm">Plateforme numérique ENT</span>
                    </div>
                </div>
                
                <div class="mt-6 p-4 bg-yellow-100 rounded-lg border border-yellow-300">
                    <h5 class="font-semibold text-yellow-800 mb-2 flex items-center">
                        <i class="fas fa-info-circle mr-2"></i>Facilités de paiement disponibles
                    </h5>
                    <ul class="text-sm text-yellow-700 space-y-1">
                        <li>• Paiement en 3 tranches : 50% à l'inscription, 25% en janvier, 25% en avril</li>
                        <li>• Remise de 5% pour paiement intégral à l'inscription</li>
                        <li>• Possibilité d'échelonnement sur demande motivée</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Calendrier des admissions -->
    <section class="py-16 bg-gray-50">
        <div class="max-w-4xl mx-auto px-4">
            <div class="text-center mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Calendrier des admissions</h2>
                <p class="text-gray-600 text-lg">Dates importantes à retenir pour l'année scolaire <?= $annees_disponibles[0] ?></p>
            </div>
            
            <div class="space-y-6">
                <div class="flex items-center bg-white p-6 rounded-xl shadow-md hover:shadow-lg transition-shadow">
                    <div class="bg-gradient-to-r from-blue-500 to-blue-600 text-white w-20 h-20 rounded-xl flex flex-col items-center justify-center mr-6 shadow-lg">
                        <div class="text-lg font-bold">15</div>
                        <div class="text-xs">DÉC</div>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold mb-1">Ouverture des inscriptions</h3>
                        <p class="text-gray-600">Début de la campagne d'inscription pour <?= $annees_disponibles[0] ?></p>
                        <span class="inline-block mt-2 px-3 py-1 bg-green-100 text-green-700 text-xs rounded-full">
                            <i class="fas fa-clock mr-1"></i>En cours
                        </span>
                    </div>
                </div>
                
                <div class="flex items-center bg-white p-6 rounded-xl shadow-md hover:shadow-lg transition-shadow">
                    <div class="bg-gradient-to-r from-green-500 to-green-600 text-white w-20 h-20 rounded-xl flex flex-col items-center justify-center mr-6 shadow-lg">
                        <div class="text-lg font-bold">28</div>
                        <div class="text-xs">FÉV</div>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold mb-1">Date limite première session</h3>
                        <p class="text-gray-600">Fin de la première phase d'inscription (places garanties)</p>
                        <span class="inline-block mt-2 px-3 py-1 bg-yellow-100 text-yellow-700 text-xs rounded-full">
                            <i class="fas fa-star mr-1"></i>Recommandé
                        </span>
                    </div>
                </div>
                
                <div class="flex items-center bg-white p-6 rounded-xl shadow-md hover:shadow-lg transition-shadow">
                    <div class="bg-gradient-to-r from-purple-500 to-purple-600 text-white w-20 h-20 rounded-xl flex flex-col items-center justify-center mr-6 shadow-lg">
                        <div class="text-lg font-bold">30</div>
                        <div class="text-xs">JUIN</div>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold mb-1">Clôture définitive</h3>
                        <p class="text-gray-600">Fin de la campagne d'inscription (sous réserve de places disponibles)</p>
                        <span class="inline-block mt-2 px-3 py-1 bg-red-100 text-red-700 text-xs rounded-full">
                            <i class="fas fa-exclamation-triangle mr-1"></i>Date limite
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section class="py-16 bg-white">
        <div class="max-w-4xl mx-auto px-4">
            <div class="text-center mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Questions fréquentes</h2>
                <p class="text-gray-600 text-lg">Trouvez les réponses aux questions les plus posées sur nos admissions</p>
            </div>
            
            <div class="space-y-4">
                <div class="bg-gray-50 rounded-xl border border-gray-200 overflow-hidden">
                    <button class="faq-question w-full text-left p-6 focus:outline-none hover:bg-gray-100 transition-colors" data-target="faq1">
                        <div class="flex justify-between items-center">
                            <h3 class="font-semibold text-lg">Quelles sont les conditions d'admission ?</h3>
                            <i class="fas fa-chevron-down transition-transform duration-300"></i>
                        </div>
                    </button>
                    <div id="faq1" class="faq-answer hidden px-6 pb-6">
                        <div class="bg-white p-4 rounded-lg">
                            <p class="text-gray-600 leading-relaxed">
                                Les conditions d'admission incluent un dossier complet, un entretien avec l'équipe pédagogique, et selon le niveau, des tests d'évaluation. L'âge légal pour chaque classe doit être respecté : 11-12 ans pour la 6ème, 12-13 ans pour la 5ème, 13-14 ans pour la 4ème, et 14-15 ans pour la 3ème.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-gray-50 rounded-xl border border-gray-200 overflow-hidden">
                    <button class="faq-question w-full text-left p-6 focus:outline-none hover:bg-gray-100 transition-colors" data-target="faq2">
                        <div class="flex justify-between items-center">
                            <h3 class="font-semibold text-lg">Peut-on payer les frais en plusieurs fois ?</h3>
                            <i class="fas fa-chevron-down transition-transform duration-300"></i>
                        </div>
                    </button>
                    <div id="faq2" class="faq-answer hidden px-6 pb-6">
                        <div class="bg-white p-4 rounded-lg">
                            <p class="text-gray-600 leading-relaxed">
                                Oui, nous proposons un paiement en 3 tranches : 50% à l'inscription, 25% en janvier et 25% en avril. Une remise de 5% est accordée pour tout paiement intégral à l'inscription. Des facilités supplémentaires peuvent être accordées sur demande motivée auprès de l'administration.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-gray-50 rounded-xl border border-gray-200 overflow-hidden">
                    <button class="faq-question w-full text-left p-6 focus:outline-none hover:bg-gray-100 transition-colors" data-target="faq3">
                        <div class="flex justify-between items-center">
                            <h3 class="font-semibold text-lg">Y a-t-il un transport scolaire ?</h3>
                            <i class="fas fa-chevron-down transition-transform duration-300"></i>
                        </div>
                    </button>
                    <div id="faq3" class="faq-answer hidden px-6 pb-6">
                        <div class="bg-white p-4 rounded-lg">
                            <p class="text-gray-600 leading-relaxed">
                                Oui, nous proposons un service de transport scolaire avec plusieurs circuits couvrant Divo et les environs. Le tarif est de 150,000 FCFA par an. Les véhicules sont modernes, sécurisés et conduits par des chauffeurs expérimentés. Nous desservons notamment Hiré, Lakota, Guitry et les quartiers de Divo.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-gray-50 rounded-xl border border-gray-200 overflow-hidden">
                    <button class="faq-question w-full text-left p-6 focus:outline-none hover:bg-gray-100 transition-colors" data-target="faq4">
                        <div class="flex justify-between items-center">
                            <h3 class="font-semibold text-lg">Le collège propose-t-il un service de restauration ?</h3>
                            <i class="fas fa-chevron-down transition-transform duration-300"></i>
                        </div>
                    </button>
                    <div id="faq4" class="faq-answer hidden px-6 pb-6">
                        <div class="bg-white p-4 rounded-lg">
                            <p class="text-gray-600 leading-relaxed">
                                Oui, notre cantine propose des repas équilibrés et variés pour 120,000 FCFA par an. Les menus sont élaborés par une nutritionniste et privilégient les produits locaux frais. Nous prenons en compte les allergies alimentaires et proposons des alternatives pour les régimes particuliers.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-gray-50 rounded-xl border border-gray-200 overflow-hidden">
                    <button class="faq-question w-full text-left p-6 focus:outline-none hover:bg-gray-100 transition-colors" data-target="faq5">
                        <div class="flex justify-between items-center">
                            <h3 class="font-semibold text-lg">Quand aura lieu la rentrée scolaire ?</h3>
                            <i class="fas fa-chevron-down transition-transform duration-300"></i>
                        </div>
                    </button>
                    <div id="faq5" class="faq-answer hidden px-6 pb-6">
                        <div class="bg-white p-4 rounded-lg">
                            <p class="text-gray-600 leading-relaxed">
                                La rentrée scolaire <?= $annees_disponibles[0] ?> est prévue le lundi 1er septembre 2025. Une journée d'accueil et d'orientation est organisée pour les nouveaux élèves la semaine précédente. Le calendrier détaillé sera communiqué aux familles inscrites dès le mois de juillet.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Call to Action -->
    <section class="py-16 bg-gradient-to-r from-blue-900 to-blue-700 text-white">
        <div class="max-w-4xl mx-auto px-4 text-center">
            <h2 class="text-3xl md:text-4xl font-bold mb-4">Prêt à rejoindre notre famille ?</h2>
            <p class="text-xl opacity-90 mb-8 max-w-2xl mx-auto">
                N'attendez plus pour offrir à votre enfant une éducation d'excellence dans un environnement bienveillant
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <button onclick="document.getElementById('formulaire-inscription').scrollIntoView({behavior: 'smooth'})" class="bg-yellow-500 text-black px-8 py-4 rounded-xl font-semibold text-lg hover:bg-yellow-400 transition-all transform hover:scale-105">
                    <i class="fas fa-edit mr-2"></i>Remplir le formulaire
                </button>
                <button onclick="window.location.href='contact.php'" class="border-2 border-white text-white px-8 py-4 rounded-xl font-semibold text-lg hover:bg-white hover:text-blue-900 transition-all">
                    <i class="fas fa-phone mr-2"></i>Nous appeler
                </button>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="assets/js/main.js"></script>
    <script>
        // Scripts spécifiques à la page d'admissions
        document.addEventListener('DOMContentLoaded', function() {
            // FAQ Toggle
            document.querySelectorAll('.faq-question').forEach(button => {
                button.addEventListener('click', function() {
                    const targetId = this.getAttribute('data-target');
                    const target = document.getElementById(targetId);
                    const icon = this.querySelector('i');
                    
                    // Fermer toutes les autres FAQ
                    document.querySelectorAll('.faq-answer').forEach(answer => {
                        if (answer.id !== targetId) {
                            answer.classList.add('hidden');
                            const otherIcon = answer.previousElementSibling.querySelector('i');
                            otherIcon.style.transform = 'rotate(0deg)';
                        }
                    });
                    
                    // Toggle la FAQ actuelle
                    target.classList.toggle('hidden');
                    if (target.classList.contains('hidden')) {
                        icon.style.transform = 'rotate(0deg)';
                    } else {
                        icon.style.transform = 'rotate(180deg)';
                    }
                });
            });
            
            // Validation du formulaire en temps réel
            const form = document.getElementById('admission-form');
            const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
            
            inputs.forEach(input => {
                input.addEventListener('blur', function() {
                    validateField(this);
                });
                
                input.addEventListener('input', function() {
                    if (this.classList.contains('border-red-500')) {
                        validateField(this);
                    }
                });
            });
            
            function validateField(field) {
                const value = field.value.trim();
                let isValid = true;
                let message = '';
                
                // Validation des champs requis
                if (field.hasAttribute('required') && !value) {
                    isValid = false;
                    message = 'Ce champ est requis';
                }
                
                // Validation email
                if (field.type === 'email' && value && !validateEmail(value)) {
                    isValid = false;
                    message = 'Email invalide';
                }
                
                // Validation téléphone
                if (field.type === 'tel' && value && !validatePhone(value)) {
                    isValid = false;
                    message = 'Numéro de téléphone invalide';
                }
                
                // Validation date de naissance
                if (field.name === 'date_naissance' && value) {
                    const birthDate = new Date(value);
                    const today = new Date();
                    const age = today.getFullYear() - birthDate.getFullYear();
                    
                    if (age < 10 || age > 18) {
                        isValid = false;
                        message = 'L\'âge doit être entre 10 et 18 ans';
                    }
                }
                
                showFieldValidation(field, isValid, message);
            }
            
            function showFieldValidation(field, isValid, message) {
                const existingError = field.parentNode.querySelector('.field-error');
                if (existingError) {
                    existingError.remove();
                }
                
                if (isValid) {
                    field.classList.remove('border-red-500');
                    field.classList.add('border-green-500');
                } else {
                    field.classList.remove('border-green-500');
                    field.classList.add('border-red-500');
                    
                    if (message) {
                        const errorDiv = document.createElement('div');
                        errorDiv.className = 'field-error text-red-500 text-sm mt-1';
                        errorDiv.textContent = message;
                        field.parentNode.appendChild(errorDiv);
                    }
                }
            }
            
            function validateEmail(email) {
                const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return re.test(email);
            }
            
            function validatePhone(phone) {
                const re = /^(\+225\s?)?[0-9]{2}\s?[0-9]{2}\s?[0-9]{2}\s?[0-9]{2}\s?[0-9]{2}$/;
                return re.test(phone);
            }
            
            // Animation smooth scroll
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });
            
            // Animation des cartes au scroll
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };
            
            const cardObserver = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, observerOptions);
            
            document.querySelectorAll('.group, .bg-gradient-to-br').forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
                el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                cardObserver.observe(el);
            });
        });
    </script>
</body>
</html>