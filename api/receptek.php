<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

function json_response(int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function current_user_id(): ?int {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

function current_user_role(): string {
    $role = $_SESSION['user_role'] ?? ($_SESSION['szerep'] ?? 'user');
    return is_string($role) && $role !== '' ? $role : 'user';
}

function read_json_body(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        json_response(400, ['error' => 'Érvénytelen JSON formátum.']);
    }
    return $data;
}

function normalize_recipe_row(array $row): array {
    $row['id'] = (int)$row['id'];
    $row['felhasznalo_id'] = isset($row['felhasznalo_id']) && $row['felhasznalo_id'] !== null
        ? (int)$row['felhasznalo_id']
        : null;
    $row['husmentes'] = (int)$row['husmentes'];
    return $row;
}

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            $id = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) {
                json_response(400, ['error' => 'Érvénytelen recept azonosító.']);
            }
            $stmt = $conn->prepare("SELECT * FROM `receptek` WHERE `id` = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res->fetch_assoc();
            $stmt->close();

            if (!$row) {
                json_response(404, ['error' => 'A recept nem található.']);
            }
            json_response(200, ['data' => normalize_recipe_row($row)]);
        }

        $sql = "SELECT * FROM `receptek` WHERE 1=1";
        $types = '';
        $params = [];

        if (!empty($_GET['evszak']) && in_array($_GET['evszak'], ['tavasz', 'nyar', 'osz', 'tel'], true)) {
            $sql .= " AND `evszak` = ?";
            $types .= 's';
            $params[] = $_GET['evszak'];
        }
        if (isset($_GET['husmentes']) && ($_GET['husmentes'] === '0' || $_GET['husmentes'] === '1')) {
            $sql .= " AND `husmentes` = ?";
            $types .= 'i';
            $params[] = (int)$_GET['husmentes'];
        }
        if (!empty($_GET['q'])) {
            $sql .= " AND (`cim` LIKE ? OR `hozzavalok` LIKE ?)";
            $like = '%' . trim($_GET['q']) . '%';
            $types .= 'ss';
            $params[] = $like;
            $params[] = $like;
        }
        $sql .= " ORDER BY `id` DESC";

        $stmt = $conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = normalize_recipe_row($row);
        }
        $stmt->close();

        json_response(200, ['data' => $rows]);

    case 'POST':
        $userId = current_user_id();
        if ($userId === null) {
            json_response(401, ['error' => 'Bejelentkezés szükséges.']);
        }

        $data = read_json_body();
        if (!array_key_exists('cim', $data) || !is_string($data['cim'])) {
            json_response(400, ['error' => 'A cím mezőnek szövegnek kell lennie.']);
        }

        $cim = trim($data['cim']);
        $szerzo = trim((string)($data['szerzo'] ?? ''));
        $evszak = (string)($data['evszak'] ?? '');
        $husmentes = isset($data['husmentes']) ? (int)(bool)$data['husmentes'] : 0;
        $leiras = trim((string)($data['leiras'] ?? ''));
        $hozzavalok = trim((string)($data['hozzavalok'] ?? ''));
        $elkeszites = trim((string)($data['elkeszites'] ?? ''));

        if ($cim === '' || $szerzo === '' || !in_array($evszak, ['tavasz', 'nyar', 'osz', 'tel'], true) || $hozzavalok === '' || $elkeszites === '') {
            json_response(400, ['error' => 'Hiányzó vagy érvénytelen kötelező mezők.']);
        }

        $stmt = $conn->prepare(
            "INSERT INTO `receptek` (`felhasznalo_id`, `cim`, `szerzo`, `evszak`, `husmentes`, `leiras`, `hozzavalok`, `elkeszites`)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('isssisss', $userId, $cim, $szerzo, $evszak, $husmentes, $leiras, $hozzavalok, $elkeszites);
        if (!$stmt->execute()) {
            $stmt->close();
            json_response(500, ['error' => 'Mentési hiba.']);
        }
        $newId = (int)$conn->insert_id;
        $stmt->close();

        json_response(201, ['id' => $newId, 'message' => 'Recept létrehozva.']);

    case 'PUT':
        $userId = current_user_id();
        if ($userId === null) {
            json_response(401, ['error' => 'Bejelentkezés szükséges.']);
        }

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $data = read_json_body();
        if ($id === false || $id === null) {
            $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        }
        if ($id === false || $id === null) {
            json_response(400, ['error' => 'Érvénytelen recept azonosító.']);
        }

        $stmt = $conn->prepare("SELECT `felhasznalo_id` FROM `receptek` WHERE `id` = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$existing) {
            json_response(404, ['error' => 'A recept nem található.']);
        }

        $ownerId = $existing['felhasznalo_id'] !== null ? (int)$existing['felhasznalo_id'] : null;
        if (current_user_role() !== 'admin' && ($ownerId === null || $ownerId !== $userId)) {
            json_response(403, ['error' => 'Nincs jogosultság a módosításhoz.']);
        }

        if (!array_key_exists('cim', $data) || !is_string($data['cim'])) {
            json_response(400, ['error' => 'A cím mezőnek szövegnek kell lennie.']);
        }

        $cim = trim($data['cim']);
        $szerzo = trim((string)($data['szerzo'] ?? ''));
        $evszak = (string)($data['evszak'] ?? '');
        $husmentes = isset($data['husmentes']) ? (int)(bool)$data['husmentes'] : 0;
        $leiras = trim((string)($data['leiras'] ?? ''));
        $hozzavalok = trim((string)($data['hozzavalok'] ?? ''));
        $elkeszites = trim((string)($data['elkeszites'] ?? ''));

        if ($cim === '' || $szerzo === '' || !in_array($evszak, ['tavasz', 'nyar', 'osz', 'tel'], true) || $hozzavalok === '' || $elkeszites === '') {
            json_response(400, ['error' => 'Hiányzó vagy érvénytelen kötelező mezők.']);
        }

        $stmt = $conn->prepare(
            "UPDATE `receptek`
             SET `cim` = ?, `szerzo` = ?, `evszak` = ?, `husmentes` = ?, `leiras` = ?, `hozzavalok` = ?, `elkeszites` = ?
             WHERE `id` = ?"
        );
        $stmt->bind_param('sssisssi', $cim, $szerzo, $evszak, $husmentes, $leiras, $hozzavalok, $elkeszites, $id);
        if (!$stmt->execute()) {
            $stmt->close();
            json_response(500, ['error' => 'Frissítési hiba.']);
        }
        $stmt->close();

        json_response(200, ['message' => 'Recept frissítve.']);

    case 'DELETE':
        $userId = current_user_id();
        if ($userId === null) {
            json_response(401, ['error' => 'Bejelentkezés szükséges.']);
        }

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || $id === null) {
            json_response(400, ['error' => 'Érvénytelen recept azonosító.']);
        }

        $stmt = $conn->prepare("SELECT `felhasznalo_id` FROM `receptek` WHERE `id` = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$existing) {
            json_response(404, ['error' => 'A recept nem található.']);
        }

        $ownerId = $existing['felhasznalo_id'] !== null ? (int)$existing['felhasznalo_id'] : null;
        if (current_user_role() !== 'admin' && ($ownerId === null || $ownerId !== $userId)) {
            json_response(403, ['error' => 'Nincs jogosultság a törléshez.']);
        }

        $stmt = $conn->prepare("DELETE FROM `receptek` WHERE `id` = ?");
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) {
            $stmt->close();
            json_response(500, ['error' => 'Törlési hiba.']);
        }
        $stmt->close();

        json_response(200, ['message' => 'Recept törölve.']);

    default:
        json_response(405, ['error' => 'Nem támogatott HTTP metódus.']);
}