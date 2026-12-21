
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

try {
require_once dirname(__DIR__, 3) . '/private/config.php';
    // Récupération des cinq champs du formulaire
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $destination = trim($_POST['destination'] ?? '');
    $travelReason = trim($_POST['travel_reason'] ?? '');
    $message = trim($_POST['message'] ?? '');

    // Vérification des champs obligatoires
    if (
        $fullName === '' ||
        $phone === '' ||
        $destination === '' ||
        $travelReason === ''
    ) {
        throw new Exception('Veuillez remplir tous les champs obligatoires.');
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

    // Enregistrement de la demande
    // Les anciennes colonnes restent intactes et reçoivent NULL
    // lorsqu'elles ne sont pas renseignées.
    $sql = "INSERT INTO consultation_requests (
        full_name,
        phone,
        destination,
        travel_reason,
        message
    ) VALUES (
        :full_name,
        :phone,
        :destination,
        :travel_reason,
        :message
    )";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':full_name' => $fullName,
        ':phone' => $phone,
        ':destination' => $destination,
        ':travel_reason' => $travelReason,
        ':message' => $message !== '' ? $message : null
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Votre demande a été enregistrée avec succès.'
    ]);

} catch (Throwable $e) {

    error_log('VISA CONNECT : ' . $e->getMessage());

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
