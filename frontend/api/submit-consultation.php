
<?php

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

// Connexion à la base de données privée
require_once dirname(__DIR__, 2) . '/private/config.php';

// Dossier privé de stockage des passeports
$uploadDir = dirname(__DIR__, 2) . '/private/passeports/';

$allowedTypes = [
    'application/pdf' => 'pdf',
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp'
];

try {
    $fullName = trim($_POST['full_name'] ?? '');
    $nationality = trim($_POST['nationality'] ?? '');
    $birthDate = $_POST['birth_date'] ?? null;
    $destination = trim($_POST['destination'] ?? '');
    $startDate = $_POST['travel_start_date'] ?? null;
    $endDate = $_POST['travel_end_date'] ?? null;
    $passportNumber = trim($_POST['passport_number'] ?? '');
    $passportExpiry = $_POST['passport_expiry_date'] ?? null;
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    $dateFields = [
        'Date de naissance' => $birthDate,
        'Date de début du voyage' => $startDate,
        'Date de fin du voyage' => $endDate,
        'Date d'expiration du passeport' => $passportExpiry
    ];

    foreach ($dateFields as $label => $date) {
        if ($date !== null && $date !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $date);
            if (!$d || $d->format('Y-m-d') !== $date) {
                throw new Exception($label . ' invalide.');
            }
        }
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Adresse e-mail invalide.');
    }

    $passportPath = null;

    if (isset($_FILES['passport_file']) &&
        $_FILES['passport_file']['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES['passport_file']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Erreur lors du téléchargement du passeport.');
        }

        if ($_FILES['passport_file']['size'] > 5 * 1024 * 1024) {
            throw new Exception('Le fichier ne doit pas dépasser 5 Mo.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($_FILES['passport_file']['tmp_name']);

        if (!isset($allowedTypes[$mime])) {
            throw new Exception('Format accepté : PDF, JPG, PNG ou WEBP.');
        }

        if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
            throw new Exception('Le stockage des documents est indisponible.');
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
        $target = $uploadDir . $fileName;

        if (!move_uploaded_file($_FILES['passport_file']['tmp_name'], $target)) {
            throw new Exception('Impossible de sauvegarder le passeport.');
        }

        $passportPath = 'passeports/' . $fileName;
    }

    $sql = "INSERT INTO consultation_requests (
        full_name, nationality, birth_date, destination,
        travel_start_date, travel_end_date, passport_number,
        passport_file_path, passport_expiry_date, phone, email
    ) VALUES (
        :full_name, :nationality, :birth_date, :destination,
        :travel_start_date, :travel_end_date, :passport_number,
        :passport_file_path, :passport_expiry_date, :phone, :email
    )";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':full_name' => $fullName ?: null,
        ':nationality' => $nationality ?: null,
        ':birth_date' => $birthDate ?: null,
        ':destination' => $destination ?: null,
        ':travel_start_date' => $startDate ?: null,
        ':travel_end_date' => $endDate ?: null,
        ':passport_number' => $passportNumber ?: null,
        ':passport_file_path' => $passportPath,
        ':passport_expiry_date' => $passportExpiry ?: null,
        ':phone' => $phone ?: null,
        ':email' => $email ?: null
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Votre demande a été enregistrée avec succès.'
    ]);

} catch (Exception $e) {
    if (isset($target) && is_file($target)) {
        unlink($target);
    }

    error_log('VISA CONNECT : ' . $e->getMessage());

    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

