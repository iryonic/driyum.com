<?php
/**
 * DRIYUM - Activity Tracker
 * Tracks live users by session id and last activity timestamp.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

function track_user_activity() {
    $session_id = session_id();
    if (!$session_id) return;

    $current_page = $_SERVER['REQUEST_URI'] ?? null;
    $now = time();
    $last_at = $_SESSION['_last_track_at'] ?? 0;
    $last_uri = $_SESSION['_last_track_uri'] ?? '';
    if ($last_uri === $current_page && ($now - (int)$last_at) < 30) {
        return;
    }

    $conn = get_db_connection();
    $user_id = $_SESSION['user_id'] ?? null;
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;

    // Cleanup old sessions probabilistically (5% of requests) to avoid write locks on every hit
    if (mt_rand(1, 20) === 1) {
        $conn->query("DELETE FROM live_users WHERE last_activity < (NOW() - INTERVAL 30 MINUTE)");
    }

    $stmt = $conn->prepare("INSERT INTO live_users (session_id, user_id, ip_address, current_page, last_activity) 
                            VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP) 
                            ON DUPLICATE KEY UPDATE 
                            user_id = VALUES(user_id), 
                            ip_address = VALUES(ip_address), 
                            current_page = VALUES(current_page), 
                            last_activity = CURRENT_TIMESTAMP");

    if ($stmt) {
        $stmt->bind_param("siss", $session_id, $user_id, $ip_address, $current_page);
        $stmt->execute();
        $stmt->close();
        $_SESSION['_last_track_at'] = $now;
        $_SESSION['_last_track_uri'] = $current_page;
    }
}

// Only track if not an admin page or if you want to track admins too (usually not)
if (strpos($_SERVER['REQUEST_URI'], '/admin/') === false) {
    track_user_activity();
}
?>
