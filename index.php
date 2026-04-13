<?php

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/src/db.php';
require __DIR__ . '/src/mailer.php';

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

session_start();

$app = AppFactory::create();
$app->addBodyParsingMiddleware();

$app->setBasePath("/SlimDictionaryAPI_Backend");

$app->addRoutingMiddleware();
$app->addErrorMiddleware(true, true, true);

function jsonResponse(Response $response, $data) {
    $response->getBody()->write(json_encode($data));
    return $response->withHeader('Content-Type', 'application/json');
}

$app->post('/api/register', function (Request $request, Response $response) use ($pdo) {
    $data = $request->getParsedBody();

    $username = $data['username'] ?? '';
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';

    if (!$username || !$email || !$password) {
        return jsonResponse($response, ["message" => "All fields are required"]);
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $token = bin2hex(random_bytes(16));

    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, verification_token, is_verified) VALUES (?, ?, ?, ?, 0)");
    $stmt->execute([$username, $email, $hashedPassword, $token]);

    return jsonResponse($response, ["message" => "Registered successfully"]);
});

$app->post('/api/login', function (Request $request, Response $response) use ($pdo) {
    $data = $request->getParsedBody();

    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password'])) {
        return jsonResponse($response, ["message" => "Invalid email or password"]);
    }

    if ((int)$user['is_verified'] !== 1) {
        return jsonResponse($response, ["message" => "Account not verified"]);
    }

    $_SESSION['user_id'] = $user['id'];

    return jsonResponse($response, ["message" => "Login successful"]);
});

$app->post('/api/logout', function (Request $request, Response $response) {
    session_destroy();
    return jsonResponse($response, ["message" => "Logout successful"]);
});

$app->post('/api/dictionary', function (Request $request, Response $response) use ($pdo) {
    $data = $request->getParsedBody();

    $word = $data['word'] ?? '';
    $meaning = $data['meaning'] ?? '';
    $image = $data['image'] ?? '';

    if (!$word || !$meaning) {
        return jsonResponse($response, ["message" => "Word and meaning are required"]);
    }

    $stmt = $pdo->prepare("INSERT INTO dictionary (word, meaning, image) VALUES (?, ?, ?)");
    $stmt->execute([$word, $meaning, $image]);

    return jsonResponse($response, ["message" => "Dictionary entry added successfully"]);
});

$app->get('/api/dictionary', function (Request $request, Response $response) use ($pdo) {
    $stmt = $pdo->query("SELECT * FROM dictionary ORDER BY id DESC");
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return jsonResponse($response, $records);
});

$app->get('/api/dictionary/{id}', function (Request $request, Response $response, $args) use ($pdo) {
    $id = $args['id'];

    $stmt = $pdo->prepare("SELECT * FROM dictionary WHERE id = ?");
    $stmt->execute([$id]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$record) {
        return jsonResponse($response, ["message" => "Record not found"]);
    }

    return jsonResponse($response, $record);
});

$app->put('/api/dictionary', function (Request $request, Response $response) use ($pdo) {
    $data = $request->getParsedBody();

    $id = $data['id'] ?? '';
    $word = $data['word'] ?? '';
    $meaning = $data['meaning'] ?? '';
    $image = $data['image'] ?? '';

    if (!$id || !$word || !$meaning) {
        return jsonResponse($response, ["message" => "ID, word, and meaning are required"]);
    }

    $stmt = $pdo->prepare("UPDATE dictionary SET word = ?, meaning = ?, image = ? WHERE id = ?");
    $stmt->execute([$word, $meaning, $image, $id]);

    return jsonResponse($response, ["message" => "Dictionary entry updated successfully"]);
});

$app->delete('/api/dictionary', function (Request $request, Response $response) use ($pdo) {
    $data = $request->getParsedBody();
    $id = $data['id'] ?? '';

    if (!$id) {
        return jsonResponse($response, ["message" => "ID is required"]);
    }

    $stmt = $pdo->prepare("DELETE FROM dictionary WHERE id = ?");
    $stmt->execute([$id]);

    return jsonResponse($response, ["message" => "Dictionary entry deleted successfully"]);
});

$app->run();