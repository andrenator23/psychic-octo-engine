<?php
header('Content-Type: application/json');
try {
    $db = new PDO('sqlite:chat.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    if ($username === '' || $message === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Username and message are required.']);
        exit;
    }
    // Sanitize input (basic)
    $username = filter_var($username, FILTER_SANITIZE_STRING);
    $message = filter_var($message, FILTER_SANITIZE_STRING);
    
    // Ensure user exists
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $userId = $user['id'];
    } else {
        $stmt = $db->prepare("INSERT INTO users (username) VALUES (?)");
        $stmt->execute([$username]);
        $userId = $db->lastInsertId();
    }
    // Insert message
    $stmt = $db->prepare("INSERT INTO messages (user_id, message) VALUES (?, ?)");
    $stmt->execute([$userId, $message]);
    echo json_encode(['success' => true]);
} elseif ($method === 'GET') {
    // Fetch last 100 messages with username, ordered by timestamp DESC then reversed
    $stmt = $db->prepare("SELECT m.id, u.username, m.message, m.timestamp FROM messages m JOIN users u ON m.user_id = u.id ORDER BY m.timestamp DESC LIMIT 100");
    $stmt->execute();
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Apply htmlspecialchars to prevent XSS when displayed
    foreach ($messages as &$msg) {
        $msg['username'] = htmlspecialchars($msg['username'], ENT_QUOTES, 'UTF-8');
        $msg['message'] = htmlspecialchars($msg['message'], ENT_QUOTES, 'UTF-8');
    }
    unset($msg);
    // Return in chronological order
    $messages = array_reverse($messages);
    echo json_encode($messages);
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
}
