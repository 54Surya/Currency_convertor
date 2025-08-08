<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

// Configuration
$logDir = __DIR__ . '/logs';
$logFile = $logDir . '/currency_converter.log';

// Create logs directory if it doesn't exist
if (!file_exists($logDir)) {
    if (!mkdir($logDir, 0755, true)) {
        die(json_encode(['status' => 'error', 'message' => 'Failed to create logs directory']));
    }
}

// Handle GET request for logs
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get_logs') {
    if (!file_exists($logFile)) {
        die(json_encode(['status' => 'success', 'logs' => []])); // Return empty array if no logs exist
    }
    
    $logContent = file_get_contents($logFile);
    $lines = explode("\n", trim($logContent));
    $logs = [];
    
    foreach ($lines as $line) {
        if (empty($line)) continue;
        
        // Parse log line format: [timestamp] {"message":"...","type":"..."}
        if (preg_match('/^\[(.*?)\]\s({.*})$/', $line, $matches)) {
            $logData = json_decode($matches[2], true);
            if ($logData) {
                $logs[] = [
                    'timestamp' => $matches[1],
                    'message' => $logData['message'],
                    'type' => $logData['type'] ?? 'info'
                ];
            }
        }
    }
    
    // Return logs in chronological order (oldest first)
    echo json_encode(['status' => 'success', 'logs' => $logs]);
    exit;
}

// Handle POST request for new logs
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['timestamp']) || !isset($data['message'])) {
        http_response_code(400);
        die(json_encode(['status' => 'error', 'message' => 'Invalid log data']));
    }
    
    $logEntry = sprintf(
        "[%s] %s\n",
        $data['timestamp'],
        json_encode([
            'message' => $data['message'],
            'type' => $data['type'] ?? 'info'
        ])
    );
    
    if (file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX) === false) {
        http_response_code(500);
        die(json_encode(['status' => 'error', 'message' => 'Failed to write to log file']));
    }
    
    echo json_encode(['status' => 'success']);
    exit;
}
?>