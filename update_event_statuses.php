<?php
// update_event_statuses.php
require_once './config/database.php';

class EventStatusUpdater {
    private $conn;

    public function __construct() {
        $this->conn = getDBConnection();
    }

    public function updateStatuses() {
        $today = date('Y-m-d');
        
        try {
            // Start transaction
            $this->conn->begin_transaction();

            // 1. Update pending events that are past their date to cancelled
            $sql1 = "UPDATE events 
                    SET status = 'cancelled', 
                        updated_at = NOW() 
                    WHERE status = 'pending' 
                    AND event_date <= ?";
            
            $stmt1 = $this->conn->prepare($sql1);
            $stmt1->bind_param("s", $today);
            $stmt1->execute();
            $pendingUpdated = $stmt1->affected_rows;
            $stmt1->close();

            // 2. Update confirmed events that are past their date to completed
            $sql2 = "UPDATE events 
                    SET status = 'completed', 
                        updated_at = NOW() 
                    WHERE status = 'confirmed' 
                    AND event_date <= ?";
            
            $stmt2 = $this->conn->prepare($sql2);
            $stmt2->bind_param("s", $today);
            $stmt2->execute();
            $confirmedUpdated = $stmt2->affected_rows;
            $stmt2->close();

            // Commit transaction
            $this->conn->commit();

            return [
                'success' => true,
                'pending_to_cancelled' => $pendingUpdated,
                'confirmed_to_completed' => $confirmedUpdated,
                'timestamp' => date('Y-m-d H:i:s')
            ];

        } catch (Exception $e) {
            $this->conn->rollback();
            error_log("Update event statuses error: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function __destruct() {
        $this->conn->close();
    }
}

// Run the updater
if (php_sapi_name() === 'cli') {
    $updater = new EventStatusUpdater();
    $result = $updater->updateStatuses();
    echo json_encode($result, JSON_PRETTY_PRINT);
}