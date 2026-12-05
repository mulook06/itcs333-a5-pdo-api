<?php
declare(strict_types=1);

header('Content-Type: application/json');

require __DIR__ . '/../../src/db.php';

function respond(int $code, $data): void
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

/**
 * Get the PDO connection from the provided src/db.php.
 * CHECK src/db.php and keep only the line that matches it.
 */
function connect(): PDO
{
    foreach (['db', 'get_pdo', 'getPDO', 'get_db', 'getDb', 'pdo', 'connect_db', 'db_connect'] as $fn) {
        if (function_exists($fn)) {
            return $fn();
        }
    }
    if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
        return $GLOBALS['pdo'];
    }
    respond(500, ['error' => 'database connection unavailable']);
}

function normalize(array $row): array
{
    return [
        'id'    => (int) $row['id'],
        'name'  => $row['name'],
        'price' => (float) $row['price'],
        'stock' => (int) $row['stock'],
    ];
}

function findProduct(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? normalize($row) : null;
}

/** Returns [cleanData, errors]. */
function validate($body): array
{
    $errors = [];
    $clean = [];

    if (!is_array($body)) {
        return [[], ['body' => 'invalid JSON']];
    }

    // name: required, 1-100 chars
    if (!isset($body['name']) || !is_string($body['name'])) {
        $errors['name'] = 'required, 1-100 characters';
    } else {
        $name = trim($body['name']);
        $len = mb_strlen($name);
        if ($len < 1 || $len > 100) {
            $errors['name'] = 'must be 1-100 characters';
        } else {
            $clean['name'] = $name;
        }
    }

    // price: required, number >= 0
    if (!array_key_exists('price', $body) || is_bool($body['price']) || !is_numeric($body['price'])) {
        $errors['price'] = 'required, must be a number >= 0';
    } elseif ((float) $body['price'] < 0) {
        $errors['price'] = 'must be >= 0';
    } else {
        $clean['price'] = (float) $body['price'];
    }

    // stock: optional integer >= 0, default 0
    if (!array_key_exists('stock', $body) || $body['stock'] === null) {
        $clean['stock'] = 0;
    } else {
        $stock = is_bool($body['stock']) ? false : filter_var($body['stock'], FILTER_VALIDATE_INT);
        if ($stock === false || $stock < 0) {
            $errors['stock'] = 'must be an integer >= 0';
        } else {
            $clean['stock'] = $stock;
        }
    }

    return [$clean, $errors];
}

function readJsonBody()
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return null;
    }
    return json_decode($raw, true);
}

function requestedId(): ?int
{
    if (!isset($_GET['id'])) {
        return null;
    }
    $id = $_GET['id'];
    if (!is_string($id) || !ctype_digit($id)) {
        respond(404, ['error' => 'not found']);
    }
    return (int) $id;
}

try {
    $pdo = connect();
    $method = $_SERVER['REQUEST_METHOD'];

    switch ($method) {
        case 'GET':
            $id = requestedId();
            if ($id === null) {
                $rows = $pdo->query('SELECT id, name, price, stock FROM products ORDER BY id')
                            ->fetchAll(PDO::FETCH_ASSOC);
                respond(200, array_map('normalize', $rows));
            }
            $product = findProduct($pdo, $id);
            if (!$product) {
                respond(404, ['error' => 'not found']);
            }
            respond(200, $product);
            break;

        case 'POST':
            [$data, $errors] = validate(readJsonBody());
            if ($errors) {
                respond(422, ['error' => 'validation', 'fields' => $errors]);
            }
            $stmt = $pdo->prepare('INSERT INTO products (name, price, stock) VALUES (:name, :price, :stock)');
            $stmt->execute([
                ':name'  => $data['name'],
                ':price' => $data['price'],
                ':stock' => $data['stock'],
            ]);
            $newId = (int) $pdo->lastInsertId();
            respond(201, findProduct($pdo, $newId) ?? ['id' => $newId] + $data);
            break;

        case 'PUT':
            $id = requestedId();
            if ($id === null || !findProduct($pdo, $id)) {
                respond(404, ['error' => 'not found']);
            }
            [$data, $errors] = validate(readJsonBody());
            if ($errors) {
                respond(422, ['error' => 'validation', 'fields' => $errors]);
            }
            $stmt = $pdo->prepare('UPDATE products SET name = :name, price = :price, stock = :stock WHERE id = :id');
            $stmt->execute([
                ':name'  => $data['name'],
                ':price' => $data['price'],
                ':stock' => $data['stock'],
                ':id'    => $id,
            ]);
            respond(200, findProduct($pdo, $id));
            break;

        case 'DELETE':
            $id = requestedId();
            if ($id === null) {
                respond(404, ['error' => 'not found']);
            }
            $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
            $stmt->execute([':id' => $id]);
            if ($stmt->rowCount() === 0) {
                respond(404, ['error' => 'not found']);
            }
            respond(200, ['deleted' => true]);
            break;

        default:
            header('Allow: GET, POST, PUT, DELETE');
            respond(405, ['error' => 'method not allowed']);
    }
} catch (PDOException $e) {
    respond(500, ['error' => 'server error']);
}

/**
 * ITCS333 A5 starter — implement the products CRUD API per README contract.
 * Use db() from src/db.php and PREPARED STATEMENTS for all queries.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

// TODO: implement GET (list + ?id=), POST, PUT ?id=, DELETE ?id=
// Return the correct HTTP status codes and JSON per the contract.

http_response_code(501);
echo json_encode(['error' => 'not implemented']);
