-- Création de la base de données
CREATE DATABASE IF NOT EXISTS db_webelites CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE db_webelites;

CREATE TABLE `absences` (
  `id` int(11) NOT NULL,
  `eleve_id` int(11) NOT NULL,
  `cours_id` int(11) DEFAULT NULL,
  `date_absence` date NOT NULL,
  `heure_debut` time DEFAULT NULL,
  `heure_fin` time DEFAULT NULL,
  `type` enum('cours','journee','demi_journee') DEFAULT 'cours',
  `motif` text DEFAULT NULL,
  `justifiee` tinyint(1) DEFAULT 0,
  `justificatif` varchar(255) DEFAULT NULL,
  `date_justification` date DEFAULT NULL,
  `justifiee_par` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `albums_photos` (
  `id` int(11) NOT NULL,
  `titre` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `categorie` enum('evenements','ceremonies','sorties','sport','culture','autres') DEFAULT 'evenements',
  `image_couverture` varchar(255) DEFAULT NULL,
  `public` tinyint(1) DEFAULT 1,
  `auteur_id` int(11) NOT NULL,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `annees_scolaires` (
  `id` int(11) NOT NULL,
  `annee` varchar(20) NOT NULL,
  `date_debut` date NOT NULL,
  `date_fin` date NOT NULL,
  `active` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


INSERT INTO `annees_scolaires` (`id`, `annee`, `date_debut`, `date_fin`, `active`, `created_at`) VALUES
(1, '2024-2025', '2024-09-01', '2025-07-31', 1, '2025-09-14 20:08:19'),
(2, '2025-2026', '2025-09-01', '2026-07-31', 0, '2025-09-14 20:08:19');


CREATE TABLE `annonces` (
  `id` int(11) NOT NULL,
  `titre` varchar(200) NOT NULL,
  `contenu` text NOT NULL,
  `auteur_id` int(11) NOT NULL,
  `destinataires` enum('tous','eleves','parents','enseignants','classe_specifique') DEFAULT 'tous',
  `classe_cible_id` int(11) DEFAULT NULL,
  `priorite` enum('normale','importante','urgente') DEFAULT 'normale',
  `date_publication` timestamp NOT NULL DEFAULT current_timestamp(),
  `date_expiration` date DEFAULT NULL,
  `statut` enum('brouillon','publiee','archivee') DEFAULT 'brouillon',
  `vues` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `articles` (
  `id` int(11) NOT NULL,
  `titre` varchar(200) NOT NULL,
  `resume` text DEFAULT NULL,
  `contenu` text NOT NULL,
  `auteur_id` int(11) NOT NULL,
  `categorie` enum('actualites','evenements','reussites','pedagogie','vie-scolaire','parents') DEFAULT 'actualites',
  `image_couverture` varchar(255) DEFAULT NULL,
  `tags` varchar(500) DEFAULT NULL,
  `statut` enum('brouillon','publie','archive') DEFAULT 'brouillon',
  `featured` tinyint(1) DEFAULT 0,
  `vues` int(11) DEFAULT 0,
  `date_publication` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `classes` (
  `id` int(11) NOT NULL,
  `nom` varchar(10) NOT NULL,
  `niveau` int(11) NOT NULL,
  `section` varchar(5) DEFAULT 'A',
  `effectif_max` int(11) DEFAULT 35,
  `frais_scolarite` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `classes` (`id`, `nom`, `niveau`, `section`, `effectif_max`, `frais_scolarite`, `created_at`) VALUES
(1, '6ème', 1, 'A', 35, 65000.00, '2025-09-14 20:08:19'),
(2, '5ème', 2, 'A', 35, 65000.00, '2025-09-14 20:08:19'),
(3, '4ème', 3, 'A', 35, 65000.00, '2025-09-14 20:08:19'),
(4, '3ème', 4, 'A', 35, 85000.00, '2025-09-14 20:08:19');
(5, '2nde', 5, 'A', 35, 85000.00, '2025-09-14 20:08:19');
(6, '1ère', 6, 'A', 35, 105000.00, '2025-09-14 20:08:19');
(7, 'Tle A & D', 7, 'A', 35, 105000.00, '2025-09-14 20:08:19');

CREATE TABLE `cours` (
  `id` int(11) NOT NULL,
  `matiere_id` int(11) NOT NULL,
  `classe_id` int(11) NOT NULL,
  `enseignant_id` int(11) NOT NULL,
  `jour_semaine` enum('lundi','mardi','mercredi','jeudi','vendredi','samedi') NOT NULL,
  `heure_debut` time NOT NULL,
  `heure_fin` time NOT NULL,
  `salle` varchar(50) DEFAULT NULL,
  `annee_scolaire_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `devoirs` (
  `id` int(11) NOT NULL,
  `titre` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `matiere_id` int(11) NOT NULL,
  `classe_id` int(11) NOT NULL,
  `enseignant_id` int(11) NOT NULL,
  `date_donnee` date DEFAULT curdate(),
  `date_limite` date NOT NULL,
  `fichier_joint` varchar(255) DEFAULT NULL,
  `statut` enum('actif','expire','annule') DEFAULT 'actif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `devoirs_rendus` (
  `id` int(11) NOT NULL,
  `devoir_id` int(11) NOT NULL,
  `eleve_id` int(11) NOT NULL,
  `date_rendu` timestamp NOT NULL DEFAULT current_timestamp(),
  `fichier_rendu` varchar(255) DEFAULT NULL,
  `commentaire_eleve` text DEFAULT NULL,
  `note` decimal(4,2) DEFAULT NULL,
  `commentaire_prof` text DEFAULT NULL,
  `statut` enum('rendu','en_retard','non_rendu','note') DEFAULT 'rendu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `documents` (
  `id` int(11) NOT NULL,
  `eleve_id` int(11) NOT NULL,
  `type_document_id` int(11) NOT NULL,
  `titre` varchar(200) NOT NULL,
  `nom_fichier` varchar(255) NOT NULL,
  `chemin_fichier` varchar(500) NOT NULL,
  `date_generation` timestamp NOT NULL DEFAULT current_timestamp(),
  `genere_par` int(11) NOT NULL,
  `statut` enum('genere','telecharge','imprime') DEFAULT 'genere'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `eleves` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `numero_etudiant` varchar(20) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenoms` varchar(150) NOT NULL,
  `date_naissance` date NOT NULL,
  `lieu_naissance` varchar(100) DEFAULT NULL,
  `sexe` enum('M','F') NOT NULL,
  `nationalite` varchar(50) DEFAULT 'Ivoirienne',
  `adresse` text DEFAULT NULL,
  `classe_id` int(11) DEFAULT NULL,
  `annee_scolaire_id` int(11) DEFAULT NULL,
  `date_inscription` date DEFAULT curdate(),
  `statut` enum('inscrit','admis','exclu','transfere','diplome') DEFAULT 'inscrit',
  `groupe_sanguin` varchar(5) DEFAULT NULL,
  `allergies` text DEFAULT NULL,
  `problemes_sante` text DEFAULT NULL,
  `etablissement_precedent` varchar(200) DEFAULT NULL,
  `classe_precedente` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `eleves_parents` (
  `id` int(11) NOT NULL,
  `eleve_id` int(11) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `relation` enum('pere','mere','tuteur','autre') NOT NULL,
  `priorite` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `enseignants` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `numero_enseignant` varchar(20) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenoms` varchar(150) NOT NULL,
  `specialite` varchar(100) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `date_embauche` date DEFAULT NULL,
  `statut` enum('actif','conge','suspendu','demissionnaire') DEFAULT 'actif',
  `is_professeur_principal` tinyint(1) DEFAULT 0,
  `classe_principale_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `enseignants_classes` (
  `id` int(11) NOT NULL,
  `enseignant_id` int(11) NOT NULL,
  `classe_id` int(11) NOT NULL,
  `matiere_id` int(11) NOT NULL,
  `annee_scolaire_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `enseignants_matieres` (
  `id` int(11) NOT NULL,
  `enseignant_id` int(11) NOT NULL,
  `matiere_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `evaluations` (
  `id` int(11) NOT NULL,
  `titre` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `matiere_id` int(11) NOT NULL,
  `classe_id` int(11) NOT NULL,
  `enseignant_id` int(11) NOT NULL,
  `type_evaluation_id` int(11) NOT NULL,
  `periode_id` int(11) NOT NULL,
  `date_evaluation` date NOT NULL,
  `note_sur` decimal(4,2) DEFAULT 20.00,
  `duree_minutes` int(11) DEFAULT NULL,
  `bareme` text DEFAULT NULL,
  `statut` enum('programmee','en_cours','terminee','corrigee') DEFAULT 'programmee',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `evenements` (
  `id` int(11) NOT NULL,
  `titre` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `date_debut` datetime NOT NULL,
  `date_fin` datetime DEFAULT NULL,
  `lieu` varchar(200) DEFAULT NULL,
  `type` enum('cours','examen','reunion','sortie','ceremonie','autre') DEFAULT 'autre',
  `classes_concernees` text DEFAULT NULL,
  `organisateur_id` int(11) NOT NULL,
  `statut` enum('planifie','en_cours','termine','annule') DEFAULT 'planifie',
  `public` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `type_id` int(11) DEFAULT NULL,
  `heure_debut` time DEFAULT NULL,
  `heure_fin` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `factures` (
  `id` int(11) NOT NULL,
  `numero_facture` varchar(50) NOT NULL,
  `eleve_id` int(11) NOT NULL,
  `montant_total` decimal(10,2) NOT NULL,
  `date_facture` date DEFAULT curdate(),
  `date_echeance` date NOT NULL,
  `statut` enum('impayee','partielle','payee','annulee') DEFAULT 'impayee',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `factures_details` (
  `id` int(11) NOT NULL,
  `facture_id` int(11) NOT NULL,
  `type_frais_id` int(11) NOT NULL,
  `quantite` int(11) DEFAULT 1,
  `prix_unitaire` decimal(10,2) NOT NULL,
  `montant_ligne` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `jours_feries` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `date_jour` date NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `logs_activite` (
  `id` int(11) NOT NULL,
  `utilisateur_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `table_concernee` varchar(50) DEFAULT NULL,
  `id_enregistrement` int(11) DEFAULT NULL,
  `anciennes_valeurs` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`anciennes_valeurs`)),
  `nouvelles_valeurs` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`nouvelles_valeurs`)),
  `adresse_ip` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `date_action` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `matieres` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `code` varchar(10) NOT NULL,
  `coefficient` int(11) DEFAULT 1,
  `type` enum('fondamentale','complementaire','optionnelle') DEFAULT 'fondamentale',
  `couleur` varchar(7) DEFAULT '#3B82F6',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `matieres` (`id`, `nom`, `code`, `coefficient`, `type`, `couleur`, `created_at`) VALUES
(1, 'Mathématiques', 'MATH', 4, 'fondamentale', '#3B82F6', '2025-09-14 20:08:19'),
(2, 'Français', 'FR', 4, 'fondamentale', '#3B82F6', '2025-09-14 20:08:19'),
(3, 'Anglais', 'ANG', 3, 'fondamentale', '#3B82F6', '2025-09-14 20:08:19'),
(4, 'Sciences Physiques', 'SP', 3, 'fondamentale', '#3B82F6', '2025-09-14 20:08:19'),
(5, 'Sciences de la Vie et de la Terre', 'SVT', 3, 'fondamentale', '#3B82F6', '2025-09-14 20:08:19'),
(6, 'Histoire-Géographie', 'HG', 3, 'fondamentale', '#3B82F6', '2025-09-14 20:08:19'),
(7, 'Éducation Civique', 'EC', 2, 'fondamentale', '#3B82F6', '2025-09-14 20:08:19'),
(8, 'Arts Plastiques', 'AP', 2, 'complementaire', '#3B82F6', '2025-09-14 20:08:19'),
(9, 'Musique', 'MUS', 2, 'complementaire', '#3B82F6', '2025-09-14 20:08:19'),
(10, 'Éducation Physique et Sportive', 'EPS', 2, 'fondamentale', '#3B82F6', '2025-09-14 20:08:19'),
(11, 'Informatique', 'INFO', 2, 'complementaire', '#3B82F6', '2025-09-14 20:08:19'),
(12, 'Allemand', 'ALL', 2, 'optionnelle', '#3B82F6', '2025-09-14 20:08:19'),
(13, 'Espagnol', 'ESP', 2, 'optionnelle', '#3B82F6', '2025-09-14 20:08:19');

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `expediteur_id` int(11) NOT NULL,
  `destinataire_id` int(11) NOT NULL,
  `sujet` varchar(200) NOT NULL,
  `contenu` text NOT NULL,
  `date_envoi` timestamp NOT NULL DEFAULT current_timestamp(),
  `lu` tinyint(1) DEFAULT 0,
  `date_lecture` timestamp NULL DEFAULT NULL,
  `archive_expediteur` tinyint(1) DEFAULT 0,
  `archive_destinataire` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `notes` (
  `id` int(11) NOT NULL,
  `eleve_id` int(11) NOT NULL,
  `evaluation_id` int(11) NOT NULL,
  `note` decimal(4,2) DEFAULT NULL,
  `appreciation` text DEFAULT NULL,
  `absent` tinyint(1) DEFAULT 0,
  `date_saisie` timestamp NOT NULL DEFAULT current_timestamp(),
  `saisi_par` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `paiements` (
  `id` int(11) NOT NULL,
  `numero_transaction` varchar(100) NOT NULL,
  `facture_id` int(11) NOT NULL,
  `montant` decimal(10,2) NOT NULL,
  `mode_paiement` enum('especes','cheque','virement','mobile_money','carte') NOT NULL,
  `date_paiement` date DEFAULT curdate(),
  `reference_paiement` varchar(100) DEFAULT NULL,
  `recu_par` int(11) DEFAULT NULL,
  `statut` enum('en_attente','valide','refuse','rembourse') DEFAULT 'valide',
  `commentaire` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `parents` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `nom_complet` varchar(200) NOT NULL,
  `relation` enum('pere','mere','tuteur','autre') NOT NULL,
  `profession` varchar(100) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `adresse_professionnelle` text DEFAULT NULL,
  `contact_principal` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `periodes` (
  `id` int(11) NOT NULL,
  `nom` varchar(50) NOT NULL,
  `numero` int(11) NOT NULL,
  `date_debut` date NOT NULL,
  `date_fin` date NOT NULL,
  `annee_scolaire_id` int(11) NOT NULL,
  `active` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `periodes` (`id`, `nom`, `numero`, `date_debut`, `date_fin`, `annee_scolaire_id`, `active`, `created_at`) VALUES
(1, '1er Trimestre', 1, '2024-09-01', '2024-12-15', 1, 1, '2025-09-14 20:08:19'),
(2, '2ème Trimestre', 2, '2025-01-01', '2025-03-31', 1, 0, '2025-09-14 20:08:19'),
(3, '3ème Trimestre', 3, '2025-04-01', '2025-07-31', 1, 0, '2025-09-14 20:08:19');

CREATE TABLE `periodes_vacances` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `date_debut` date NOT NULL,
  `date_fin` date NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `photos` (
  `id` int(11) NOT NULL,
  `album_id` int(11) NOT NULL,
  `titre` varchar(200) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `nom_fichier` varchar(255) NOT NULL,
  `chemin_fichier` varchar(500) NOT NULL,
  `taille_fichier` int(11) DEFAULT NULL,
  `largeur` int(11) DEFAULT NULL,
  `hauteur` int(11) DEFAULT NULL,
  `ordre_affichage` int(11) DEFAULT 0,
  `date_upload` timestamp NOT NULL DEFAULT current_timestamp(),
  `uploade_par` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `retards` (
  `id` int(11) NOT NULL,
  `eleve_id` int(11) NOT NULL,
  `cours_id` int(11) DEFAULT NULL,
  `date_retard` date NOT NULL,
  `heure_arrivee` time NOT NULL,
  `duree_minutes` int(11) NOT NULL,
  `motif` text DEFAULT NULL,
  `justifie` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `sessions_utilisateurs` (
  `id` varchar(128) NOT NULL,
  `utilisateur_id` int(11) NOT NULL,
  `adresse_ip` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `donnees_session` text DEFAULT NULL,
  `derniere_activite` timestamp NOT NULL DEFAULT current_timestamp(),
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `types_documents` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `template_path` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `types_documents` (`id`, `nom`, `template_path`, `description`, `created_at`) VALUES
(1, 'Bulletin scolaire', NULL, 'Bulletin de notes trimestriel', '2025-09-14 20:08:20'),
(2, 'Certificat de scolarité', NULL, 'Attestation de scolarisation', '2025-09-14 20:08:20'),
(3, 'Relevé de notes', NULL, 'Relevé détaillé des notes', '2025-09-14 20:08:20'),
(4, 'Attestation de réussite', NULL, 'Attestation de passage en classe supérieure', '2025-09-14 20:08:20'),
(5, 'Certificat de bonne conduite', NULL, 'Attestation de bonne conduite', '2025-09-14 20:08:20'),
(6, 'Attestation de mérite', NULL, 'Récompense pour excellence académique', '2025-09-14 20:08:20');

CREATE TABLE `types_evaluations` (
  `id` int(11) NOT NULL,
  `nom` varchar(50) NOT NULL,
  `coefficient` decimal(3,2) DEFAULT 1.00,
  `couleur` varchar(7) DEFAULT '#3B82F6',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `types_evaluations` (`id`, `nom`, `coefficient`, `couleur`, `created_at`) VALUES
(1, 'Devoir 1', 1.00, '#3B82F6', '2025-09-14 20:08:20'),
(2, 'Devoir 2', 1.00, '#3B82F6', '2025-09-14 20:08:20'),
(3, 'Composition', 2.00, '#3B82F6', '2025-09-14 20:08:20'),
(4, 'Interrogation', 0.50, '#3B82F6', '2025-09-14 20:08:20');

CREATE TABLE `types_evenements` (
  `id` int(11) NOT NULL,
  `nom_type` varchar(100) NOT NULL,
  `couleur` varchar(7) DEFAULT '#3B82F6'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `types_frais` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `montant_base` decimal(10,2) NOT NULL,
  `obligatoire` tinyint(1) DEFAULT 1,
  `recurrent` tinyint(1) DEFAULT 0,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `types_frais` (`id`, `nom`, `montant_base`, `obligatoire`, `recurrent`, `description`, `created_at`) VALUES
(1, 'Scolarité 6ème', 850000.00, 1, 0, 'Frais de scolarité pour la classe de 6ème', '2025-09-14 20:08:20'),
(2, 'Scolarité 5ème', 900000.00, 1, 0, 'Frais de scolarité pour la classe de 5ème', '2025-09-14 20:08:20'),
(3, 'Scolarité 4ème', 950000.00, 1, 0, 'Frais de scolarité pour la classe de 4ème', '2025-09-14 20:08:20'),
(4, 'Scolarité 3ème', 1000000.00, 1, 0, 'Frais de scolarité pour la classe de 3ème', '2025-09-14 20:08:20'),
(5, 'Transport scolaire', 150000.00, 0, 0, 'Service de transport scolaire annuel', '2025-09-14 20:08:20'),
(6, 'Cantine', 120000.00, 0, 0, 'Service de restauration annuel', '2025-09-14 20:08:20'),
(7, 'Fournitures scolaires', 50000.00, 0, 0, 'Kit de fournitures scolaires', '2025-09-14 20:08:20'),
(8, 'Activités extra-scolaires', 25000.00, 0, 0, 'Participation aux activités périscolaires', '2025-09-14 20:08:20');

CREATE TABLE `utilisateurs` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `type_utilisateur` enum('eleve','parent','enseignant','admin','personnel') NOT NULL,
  `statut` enum('actif','inactif','suspendu') DEFAULT 'actif',
  `derniere_connexion` timestamp NULL DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `vue_dashboard_enseignants` (
`enseignant_id` int(11)
,`nom` varchar(100)
,`prenoms` varchar(150)
,`nb_classes` bigint(21)
,`nb_eleves` bigint(21)
,`devoirs_actifs` decimal(22,0)
,`evaluations_a_corriger` decimal(22,0)
);

CREATE TABLE `vue_moyennes_eleves` (
`eleve_id` int(11)
,`nom` varchar(100)
,`prenoms` varchar(150)
,`classe` varchar(10)
,`matiere` varchar(100)
,`periode` varchar(50)
,`moyenne` decimal(21,12)
);

DROP TABLE IF EXISTS `vue_dashboard_enseignants`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_dashboard_enseignants`  AS SELECT `ens`.`id` AS `enseignant_id`, `ens`.`nom` AS `nom`, `ens`.`prenoms` AS `prenoms`, count(distinct `ec`.`classe_id`) AS `nb_classes`, count(distinct `ee`.`id`) AS `nb_eleves`, sum(case when `d`.`statut` = 'actif' then 1 else 0 end) AS `devoirs_actifs`, sum(case when `ev`.`statut` = 'terminee' then 1 else 0 end) AS `evaluations_a_corriger` FROM ((((`enseignants` `ens` left join `enseignants_classes` `ec` on(`ens`.`id` = `ec`.`enseignant_id`)) left join `eleves` `ee` on(`ec`.`classe_id` = `ee`.`classe_id`)) left join `devoirs` `d` on(`ens`.`id` = `d`.`enseignant_id`)) left join `evaluations` `ev` on(`ens`.`id` = `ev`.`enseignant_id`)) GROUP BY `ens`.`id`, `ens`.`nom`, `ens`.`prenoms` ;

DROP TABLE IF EXISTS `vue_moyennes_eleves`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_moyennes_eleves`  AS SELECT `e`.`id` AS `eleve_id`, `e`.`nom` AS `nom`, `e`.`prenoms` AS `prenoms`, `c`.`nom` AS `classe`, `m`.`nom` AS `matiere`, `p`.`nom` AS `periode`, avg(`n`.`note` * `te`.`coefficient`) / avg(`te`.`coefficient`) AS `moyenne` FROM ((((((`eleves` `e` join `notes` `n` on(`e`.`id` = `n`.`eleve_id`)) join `evaluations` `ev` on(`n`.`evaluation_id` = `ev`.`id`)) join `matieres` `m` on(`ev`.`matiere_id` = `m`.`id`)) join `types_evaluations` `te` on(`ev`.`type_evaluation_id` = `te`.`id`)) join `periodes` `p` on(`ev`.`periode_id` = `p`.`id`)) join `classes` `c` on(`e`.`classe_id` = `c`.`id`)) WHERE `n`.`absent` = 0 GROUP BY `e`.`id`, `m`.`id`, `p`.`id` ;

ALTER TABLE `absences`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cours_id` (`cours_id`),
  ADD KEY `justifiee_par` (`justifiee_par`),
  ADD KEY `idx_absences_eleve` (`eleve_id`),
  ADD KEY `idx_absences_date` (`date_absence`);


ALTER TABLE `albums_photos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `auteur_id` (`auteur_id`);

--
-- Index pour la table `annees_scolaires`
--
ALTER TABLE `annees_scolaires`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `annee` (`annee`);

--
-- Index pour la table `annonces`
--
ALTER TABLE `annonces`
  ADD PRIMARY KEY (`id`),
  ADD KEY `auteur_id` (`auteur_id`),
  ADD KEY `classe_cible_id` (`classe_cible_id`);

--
-- Index pour la table `articles`
--
ALTER TABLE `articles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `auteur_id` (`auteur_id`),
  ADD KEY `idx_articles_statut` (`statut`),
  ADD KEY `idx_articles_categorie` (`categorie`);

--
-- Index pour la table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `cours`
--
ALTER TABLE `cours`
  ADD PRIMARY KEY (`id`),
  ADD KEY `matiere_id` (`matiere_id`),
  ADD KEY `classe_id` (`classe_id`),
  ADD KEY `enseignant_id` (`enseignant_id`),
  ADD KEY `annee_scolaire_id` (`annee_scolaire_id`);

--
-- Index pour la table `devoirs`
--
ALTER TABLE `devoirs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `matiere_id` (`matiere_id`),
  ADD KEY `classe_id` (`classe_id`),
  ADD KEY `enseignant_id` (`enseignant_id`);

--
-- Index pour la table `devoirs_rendus`
--
ALTER TABLE `devoirs_rendus`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_devoir_eleve` (`devoir_id`,`eleve_id`),
  ADD KEY `eleve_id` (`eleve_id`);

--
-- Index pour la table `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `eleve_id` (`eleve_id`),
  ADD KEY `type_document_id` (`type_document_id`),
  ADD KEY `genere_par` (`genere_par`);

--
-- Index pour la table `eleves`
--
ALTER TABLE `eleves`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_etudiant` (`numero_etudiant`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `annee_scolaire_id` (`annee_scolaire_id`),
  ADD KEY `idx_eleves_classe` (`classe_id`),
  ADD KEY `idx_eleves_numero` (`numero_etudiant`);

--
-- Index pour la table `eleves_parents`
--
ALTER TABLE `eleves_parents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_eleve_parent` (`eleve_id`,`parent_id`),
  ADD KEY `parent_id` (`parent_id`);

--
-- Index pour la table `enseignants`
--
ALTER TABLE `enseignants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_enseignant` (`numero_enseignant`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `classe_principale_id` (`classe_principale_id`);

--
-- Index pour la table `enseignants_classes`
--
ALTER TABLE `enseignants_classes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `enseignant_id` (`enseignant_id`),
  ADD KEY `classe_id` (`classe_id`),
  ADD KEY `matiere_id` (`matiere_id`),
  ADD KEY `annee_scolaire_id` (`annee_scolaire_id`);

--
-- Index pour la table `enseignants_matieres`
--
ALTER TABLE `enseignants_matieres`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_enseignant_matiere` (`enseignant_id`,`matiere_id`),
  ADD KEY `matiere_id` (`matiere_id`);

--
-- Index pour la table `evaluations`
--
ALTER TABLE `evaluations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `matiere_id` (`matiere_id`),
  ADD KEY `classe_id` (`classe_id`),
  ADD KEY `enseignant_id` (`enseignant_id`),
  ADD KEY `type_evaluation_id` (`type_evaluation_id`),
  ADD KEY `periode_id` (`periode_id`);

--
-- Index pour la table `evenements`
--
ALTER TABLE `evenements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `organisateur_id` (`organisateur_id`),
  ADD KEY `fk_type_evenement` (`type_id`);

--
-- Index pour la table `factures`
--
ALTER TABLE `factures`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_facture` (`numero_facture`),
  ADD KEY `idx_factures_eleve` (`eleve_id`);

--
-- Index pour la table `factures_details`
--
ALTER TABLE `factures_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `facture_id` (`facture_id`),
  ADD KEY `type_frais_id` (`type_frais_id`);

--
-- Index pour la table `jours_feries`
--
ALTER TABLE `jours_feries`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `logs_activite`
--
ALTER TABLE `logs_activite`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_logs_utilisateur` (`utilisateur_id`),
  ADD KEY `idx_logs_date` (`date_action`);

--
-- Index pour la table `matieres`
--
ALTER TABLE `matieres`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Index pour la table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_messages_destinataire` (`destinataire_id`),
  ADD KEY `idx_messages_expediteur` (`expediteur_id`);

--
-- Index pour la table `notes`
--
ALTER TABLE `notes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_eleve_evaluation` (`eleve_id`,`evaluation_id`),
  ADD KEY `saisi_par` (`saisi_par`),
  ADD KEY `idx_notes_eleve` (`eleve_id`),
  ADD KEY `idx_notes_evaluation` (`evaluation_id`);

--
-- Index pour la table `paiements`
--
ALTER TABLE `paiements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_transaction` (`numero_transaction`),
  ADD KEY `recu_par` (`recu_par`),
  ADD KEY `idx_paiements_facture` (`facture_id`);

--
-- Index pour la table `parents`
--
ALTER TABLE `parents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Index pour la table `periodes`
--
ALTER TABLE `periodes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `annee_scolaire_id` (`annee_scolaire_id`);

--
-- Index pour la table `periodes_vacances`
--
ALTER TABLE `periodes_vacances`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `photos`
--
ALTER TABLE `photos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `album_id` (`album_id`),
  ADD KEY `uploade_par` (`uploade_par`);

--
-- Index pour la table `retards`
--
ALTER TABLE `retards`
  ADD PRIMARY KEY (`id`),
  ADD KEY `eleve_id` (`eleve_id`),
  ADD KEY `cours_id` (`cours_id`);

--
-- Index pour la table `sessions_utilisateurs`
--
ALTER TABLE `sessions_utilisateurs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `utilisateur_id` (`utilisateur_id`);

--
-- Index pour la table `types_documents`
--
ALTER TABLE `types_documents`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `types_evaluations`
--
ALTER TABLE `types_evaluations`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `types_evenements`
--
ALTER TABLE `types_evenements`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `types_frais`
--
ALTER TABLE `types_frais`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `absences`
--
ALTER TABLE `absences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `albums_photos`
--
ALTER TABLE `albums_photos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `annees_scolaires`
--
ALTER TABLE `annees_scolaires`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `annonces`
--
ALTER TABLE `annonces`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `articles`
--
ALTER TABLE `articles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `classes`
--
ALTER TABLE `classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `cours`
--
ALTER TABLE `cours`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `devoirs`
--
ALTER TABLE `devoirs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `devoirs_rendus`
--
ALTER TABLE `devoirs_rendus`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `documents`
--
ALTER TABLE `documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `eleves`
--
ALTER TABLE `eleves`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `eleves_parents`
--
ALTER TABLE `eleves_parents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `enseignants`
--
ALTER TABLE `enseignants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `enseignants_classes`
--
ALTER TABLE `enseignants_classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `enseignants_matieres`
--
ALTER TABLE `enseignants_matieres`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `evaluations`
--
ALTER TABLE `evaluations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `evenements`
--
ALTER TABLE `evenements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `factures`
--
ALTER TABLE `factures`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `factures_details`
--
ALTER TABLE `factures_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `jours_feries`
--
ALTER TABLE `jours_feries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `logs_activite`
--
ALTER TABLE `logs_activite`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `matieres`
--
ALTER TABLE `matieres`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT pour la table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `notes`
--
ALTER TABLE `notes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `paiements`
--
ALTER TABLE `paiements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `parents`
--
ALTER TABLE `parents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `periodes`
--
ALTER TABLE `periodes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `periodes_vacances`
--
ALTER TABLE `periodes_vacances`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `photos`
--
ALTER TABLE `photos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `retards`
--
ALTER TABLE `retards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `types_documents`
--
ALTER TABLE `types_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `types_evaluations`
--
ALTER TABLE `types_evaluations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `types_evenements`
--
ALTER TABLE `types_evenements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `types_frais`
--
ALTER TABLE `types_frais`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

ALTER TABLE `utilisateurs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `absences`
  ADD CONSTRAINT `absences_ibfk_1` FOREIGN KEY (`eleve_id`) REFERENCES `eleves` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `absences_ibfk_2` FOREIGN KEY (`cours_id`) REFERENCES `cours` (`id`),
  ADD CONSTRAINT `absences_ibfk_3` FOREIGN KEY (`justifiee_par`) REFERENCES `utilisateurs` (`id`);

ALTER TABLE `albums_photos`
  ADD CONSTRAINT `albums_photos_ibfk_1` FOREIGN KEY (`auteur_id`) REFERENCES `utilisateurs` (`id`);

ALTER TABLE `annonces`
  ADD CONSTRAINT `annonces_ibfk_1` FOREIGN KEY (`auteur_id`) REFERENCES `utilisateurs` (`id`),
  ADD CONSTRAINT `annonces_ibfk_2` FOREIGN KEY (`classe_cible_id`) REFERENCES `classes` (`id`);

ALTER TABLE `articles`
  ADD CONSTRAINT `articles_ibfk_1` FOREIGN KEY (`auteur_id`) REFERENCES `utilisateurs` (`id`);

ALTER TABLE `cours`
  ADD CONSTRAINT `cours_ibfk_1` FOREIGN KEY (`matiere_id`) REFERENCES `matieres` (`id`),
  ADD CONSTRAINT `cours_ibfk_2` FOREIGN KEY (`classe_id`) REFERENCES `classes` (`id`),
  ADD CONSTRAINT `cours_ibfk_3` FOREIGN KEY (`enseignant_id`) REFERENCES `enseignants` (`id`),
  ADD CONSTRAINT `cours_ibfk_4` FOREIGN KEY (`annee_scolaire_id`) REFERENCES `annees_scolaires` (`id`);

ALTER TABLE `devoirs`
  ADD CONSTRAINT `devoirs_ibfk_1` FOREIGN KEY (`matiere_id`) REFERENCES `matieres` (`id`),
  ADD CONSTRAINT `devoirs_ibfk_2` FOREIGN KEY (`classe_id`) REFERENCES `classes` (`id`),
  ADD CONSTRAINT `devoirs_ibfk_3` FOREIGN KEY (`enseignant_id`) REFERENCES `enseignants` (`id`);

ALTER TABLE `devoirs_rendus`
  ADD CONSTRAINT `devoirs_rendus_ibfk_1` FOREIGN KEY (`devoir_id`) REFERENCES `devoirs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `devoirs_rendus_ibfk_2` FOREIGN KEY (`eleve_id`) REFERENCES `eleves` (`id`) ON DELETE CASCADE;

ALTER TABLE `documents`
  ADD CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`eleve_id`) REFERENCES `eleves` (`id`),
  ADD CONSTRAINT `documents_ibfk_2` FOREIGN KEY (`type_document_id`) REFERENCES `types_documents` (`id`),
  ADD CONSTRAINT `documents_ibfk_3` FOREIGN KEY (`genere_par`) REFERENCES `utilisateurs` (`id`);

ALTER TABLE `eleves`
  ADD CONSTRAINT `eleves_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `eleves_ibfk_2` FOREIGN KEY (`classe_id`) REFERENCES `classes` (`id`),
  ADD CONSTRAINT `eleves_ibfk_3` FOREIGN KEY (`annee_scolaire_id`) REFERENCES `annees_scolaires` (`id`);

ALTER TABLE `eleves_parents`
  ADD CONSTRAINT `eleves_parents_ibfk_1` FOREIGN KEY (`eleve_id`) REFERENCES `eleves` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `eleves_parents_ibfk_2` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`id`) ON DELETE CASCADE;

ALTER TABLE `enseignants`
  ADD CONSTRAINT `enseignants_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `enseignants_ibfk_2` FOREIGN KEY (`classe_principale_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL;

ALTER TABLE `enseignants_classes`
  ADD CONSTRAINT `enseignants_classes_ibfk_1` FOREIGN KEY (`enseignant_id`) REFERENCES `enseignants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `enseignants_classes_ibfk_2` FOREIGN KEY (`classe_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `enseignants_classes_ibfk_3` FOREIGN KEY (`matiere_id`) REFERENCES `matieres` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `enseignants_classes_ibfk_4` FOREIGN KEY (`annee_scolaire_id`) REFERENCES `annees_scolaires` (`id`) ON DELETE CASCADE;

ALTER TABLE `enseignants_matieres`
  ADD CONSTRAINT `enseignants_matieres_ibfk_1` FOREIGN KEY (`enseignant_id`) REFERENCES `enseignants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `enseignants_matieres_ibfk_2` FOREIGN KEY (`matiere_id`) REFERENCES `matieres` (`id`) ON DELETE CASCADE;

ALTER TABLE `evaluations`
  ADD CONSTRAINT `evaluations_ibfk_1` FOREIGN KEY (`matiere_id`) REFERENCES `matieres` (`id`),
  ADD CONSTRAINT `evaluations_ibfk_2` FOREIGN KEY (`classe_id`) REFERENCES `classes` (`id`),
  ADD CONSTRAINT `evaluations_ibfk_3` FOREIGN KEY (`enseignant_id`) REFERENCES `enseignants` (`id`),
  ADD CONSTRAINT `evaluations_ibfk_4` FOREIGN KEY (`type_evaluation_id`) REFERENCES `types_evaluations` (`id`),
  ADD CONSTRAINT `evaluations_ibfk_5` FOREIGN KEY (`periode_id`) REFERENCES `periodes` (`id`);

ALTER TABLE `evenements`
  ADD CONSTRAINT `evenements_ibfk_1` FOREIGN KEY (`organisateur_id`) REFERENCES `utilisateurs` (`id`),
  ADD CONSTRAINT `fk_type_evenement` FOREIGN KEY (`type_id`) REFERENCES `types_evenements` (`id`) ON DELETE SET NULL;
  
ALTER TABLE `factures`
  ADD CONSTRAINT `factures_ibfk_1` FOREIGN KEY (`eleve_id`) REFERENCES `eleves` (`id`);

ALTER TABLE `factures_details`
  ADD CONSTRAINT `factures_details_ibfk_1` FOREIGN KEY (`facture_id`) REFERENCES `factures` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `factures_details_ibfk_2` FOREIGN KEY (`type_frais_id`) REFERENCES `types_frais` (`id`);

ALTER TABLE `logs_activite`
  ADD CONSTRAINT `logs_activite_ibfk_1` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`);

ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`expediteur_id`) REFERENCES `utilisateurs` (`id`),
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`destinataire_id`) REFERENCES `utilisateurs` (`id`);

ALTER TABLE `notes`
  ADD CONSTRAINT `notes_ibfk_1` FOREIGN KEY (`eleve_id`) REFERENCES `eleves` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notes_ibfk_2` FOREIGN KEY (`evaluation_id`) REFERENCES `evaluations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notes_ibfk_3` FOREIGN KEY (`saisi_par`) REFERENCES `enseignants` (`id`);

ALTER TABLE `paiements`
  ADD CONSTRAINT `paiements_ibfk_1` FOREIGN KEY (`facture_id`) REFERENCES `factures` (`id`),
  ADD CONSTRAINT `paiements_ibfk_2` FOREIGN KEY (`recu_par`) REFERENCES `utilisateurs` (`id`);

ALTER TABLE `parents`
  ADD CONSTRAINT `parents_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL;

ALTER TABLE `periodes`
  ADD CONSTRAINT `periodes_ibfk_1` FOREIGN KEY (`annee_scolaire_id`) REFERENCES `annees_scolaires` (`id`);

ALTER TABLE `photos`
  ADD CONSTRAINT `photos_ibfk_1` FOREIGN KEY (`album_id`) REFERENCES `albums_photos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `photos_ibfk_2` FOREIGN KEY (`uploade_par`) REFERENCES `utilisateurs` (`id`);

ALTER TABLE `retards`
  ADD CONSTRAINT `retards_ibfk_1` FOREIGN KEY (`eleve_id`) REFERENCES `eleves` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `retards_ibfk_2` FOREIGN KEY (`cours_id`) REFERENCES `cours` (`id`);

ALTER TABLE `sessions_utilisateurs`
  ADD CONSTRAINT `sessions_utilisateurs_ibfk_1` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE;
COMMIT;
