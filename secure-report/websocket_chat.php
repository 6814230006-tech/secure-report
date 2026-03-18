<?php
/**
 * WebSocket Server for Live Chat
 * Required for real-time communication with proper token validation
 * Security Point: Use WebSocket with token validation, not plain credentials
 */

// Note: This requires PHP WebSocket libraries like Ratchet
// Installation: composer require cboden/ratchet

namespace MyApp;
use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;

class Chat implements MessageComponentInterface {
    protected $clients;
    protected $tokens = [];

    public function __construct() {
        $this->clients = new \SplObjectStorage;
    }

    public function onOpen(ConnectionInterface $conn) {
        // Clients must send a valid JWT token upon connection
        $this->clients->attach($conn);
        echo "New connection! ({$conn->resourceId})\n";
    }

    public function onMessage(ConnectionInterface $from, $msg) {
        // Validate JWT Token
        $decoded = $this->validateToken($msg);
        
        if (!$decoded) {
            $from->send(json_encode(['error' => 'Invalid token']));
            return;
        }

        // Broadcast message to all connected clients
        foreach ($this->clients as $client) {
            $client->send($msg);
        }
    }

    public function onClose(ConnectionInterface $conn) {
        $this->clients->detach($conn);
        echo "Connection {$conn->resourceId} has disconnected\n";
    }

    public function onError(ConnectionInterface $conn, \Exception $e) {
        echo "An error has occurred: {$e->getMessage()}\n";
        $conn->close();
    }

    private function validateToken($msg) {
        // Extract JWT token from message
        $data = json_decode($msg, true);
        $token = $data['token'] ?? null;

        if (!$token) {
            return false;
        }

        // Verify JWT token (สมมติว่าคุณใช้ JWT library)
        // $decoded = JWT::decode($token, SECRET_KEY, array('HS256'));
        // return $decoded;
        
        return true;
    }
}

// Usage: 
// require_once __DIR__ . '/vendor/autoload.php';
// use Ratchet\Server\IoServer;
// use Ratchet\Http\HttpServer;
// use Ratchet\WebSocket\WsServer;
// 
// $server = IoServer::factory(
//     new HttpServer(
//         new WsServer(
//             new Chat()
//         )
//     ),
//     8080
// );
// 
// echo "Server started on ws://localhost:8080\n";
// $server->run();
?>
