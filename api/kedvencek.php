<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

function fav_json(int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    fav_json(401, ['error' => 'Bejelentkezés szükséges.']);
}
$userId = (int)$_SESSION['user_id'];

switch ($method) {
    case 'GET':
        $stmt = $conn->prepare("SELECT `recept_id` FROM `kedvencek` WHERE `felhasznalo_id` = ? ORDER BY `recept_id` ASC");
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        $ids = [];
        while ($row = $res->fetch_assoc()) {
            $ids[] = (int)$row['recept_id'];
        }
        $stmt->close();
        fav_json(200, ['data' => $ids]);

    case 'POST':
        $raw = file_get_contents('php://input');
        $body = ($raw !== false && trim($raw) !== '') ? json_decode($raw, true) : $_POST;
        $receptId = filter_var($body['recept_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($receptId === false || $receptId === null) {
            fav_json(400, ['error' => 'Érvénytelen recept azonosító.']);
        }

        // Ellenőrizzük, hogy létezik-e a recept
        $check = $conn->prepare("SELECT `id` FROM `receptek` WHERE `id` = ?");
        $check->bind_param('i', $receptId);
        $check->execute();
        if (!$check->get_result()->fetch_assoc()) {
            $check->close();
            fav_json(404, ['error' => 'A recept nem található.']);
        }
        $check->close();

        // Toggle: ha már kedvenc, töröljük; különben beszúrjuk
        $exists = $conn->prepare("SELECT 1 FROM `kedvencek` WHERE `felhasznalo_id` = ? AND `recept_id` = ?");
        $exists->bind_param('ii', $userId, $receptId);
        $exists->execute();
        $isFav = (bool)$exists->get_result()->fetch_row();
        $exists->close();

        if ($isFav) {
            $del = $conn->prepare("DELETE FROM `kedvencek` WHERE `felhasznalo_id` = ? AND `recept_id` = ?");
            $del->bind_param('ii', $userId, $receptId);
            $del->execute();
            $del->close();
            fav_json(200, ['recept_id' => $receptId, 'kedvenc' => false]);
        }

        $ins = $conn->prepare("INSERT INTO `kedvencek` (`felhasznalo_id`, `recept_id`) VALUES (?, ?)");
        $ins->bind_param('ii', $userId, $receptId);
        if (!$ins->execute()) {
            $ins->close();
            fav_json(500, ['error' => 'Mentési hiba.']);
        }
        $ins->close();
        fav_json(201, ['recept_id' => $receptId, 'kedvenc' => true]);

    case 'DELETE':
        $receptId = filter_input(INPUT_GET, 'recept_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($receptId === false || $receptId === null) {
            fav_json(400, ['error' => 'Érvénytelen recept azonosító.']);
        }
        $del = $conn->prepare("DELETE FROM `kedvencek` WHERE `felhasznalo_id` = ? AND `recept_id` = ?");
        $del->bind_param('ii', $userId, $receptId);
        $del->execute();
        $del->close();
        fav_json(200, ['recept_id' => $receptId, 'kedvenc' => false]);

    default:
        fav_json(405, ['error' => 'Nem támogatott HTTP metódus.']);
}