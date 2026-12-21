
<?php

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée.'
    ]);
    exit;
}

// Connexion à la base de données privée
require_once dirname(__DIR__, 3) . '/private/config.php';

try {

    // Récupération des cinq champs du formulaire
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $destination = trim($_POST['destination'] ?? '');
    $travelReason = trim($_POST['travel_reason'] ?? '');
    $message = trim($_POST['message'] ?? '');

    // Vérification des champs obligatoires
    if ($fullName === '' || $phone === '' ||
        $destination === '' || $travelReason === '') {
        throw new Exception('Veuillez remplir tous les champs obligatoires.');
    }
    // Vérification des motifs de voyage autorisés
    $allowedReasons = [
        'Tourisme',
        'Visite familiale',
        'Affaires',
        'Études',
        'Travail',
        'Transit',
        'Autre'
    ];

    if (!in_array($travelReason, $allowedReasons, true)) {
        throw new Exception('Motif du voyage invalide.');
    }
    // Vérification des longueurs
    if (mb_strlen($fullName) > 150) {
        throw new Exception('Le nom et prénom sont trop longs.');
    }

    if (mb_strlen($phone) > 30) {
        throw new Exception('Le numéro de téléphone est trop long.');
    }

    if (mb_strlen($destination) > 100) {
        throw new Exception('La destination est trop longue.');
    }

    if (mb_strlen($travelReason) > 100) {
        throw new Exception('Le motif du voyage est invalide.');
    }

    if (mb_strlen($message) > 5000) {
        throw new Exception('Le message ne doit pas dépasser 5000 caractères.');
    }

    // Insertion de la nouvelle demande
    // Les anciennes données administratives restent NULL.
    $sql = "INSERT INTO consultation_requests (
        full_name,
        nationality,
        birth_date,
        destination,
        travel_reason,
        message,
        travel_start_date,
        travel_end_date,
        passport_number,
        passport_file_path,
        passport_expiry_date,
        phone,
        email
    ) VALUES (
        :full_name,
        NULL,
        NULL,
        :destination,
        :travel_reason,
        :message,
        NULL,
        NULL,
        NULL,
        NULL,
        NULL,
        :phone,
        NULL
    )";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':full_name' => $fullName,
        ':destination' => $destination,
        ':travel_reason' => $travelReason,
        ':message' => $message !== '' ? $message : null,
        ':phone' => $phone
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Votre demande a été enregistrée avec succès.'
    ]);

} catch (Exception $e) {

    error_log('VISA CONNECT : ' . $e->getMessage());

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
