<?php
require_once './config/database.php';

class EventCRUD
{
    private $conn;

    public function __construct()
    {
        $this->conn = getDBConnection();
    }
    public function createEvent($data, $file_name = null)
    {
        // Debug: Check what data is being received
        error_log("Event Data Received: " . print_r($data, true));
        
        // Check if client_id column exists
        $hasClientId = $this->checkColumnExists('events', 'client_id');
        
        if ($hasClientId) {
            $sql = "INSERT INTO events (
                event_date, event_name, client_name, client_id, mobile, address, email, 
                venu_address, venu_contact, requirements, description, 
                model, image_url, location_url, status, attachment
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        } else {
            // Fallback: Insert without client_id (for backward compatibility)
            $sql = "INSERT INTO events (
                event_date, event_name, client_name, mobile, address, email, 
                venu_address, venu_contact, requirements, description, 
                model, image_url, location_url, status, attachment
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        }

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Prepare failed: " . $this->conn->error);
            return false;
        }

        // Get values from data array
        $event_date = $data['event_date'] ?? date('Y-m-d');
        $event_name = $data['event_name'] ?? '';
        $client_name = $data['client_name'] ?? '';
        $client_id = isset($data['client_id']) ? (int)$data['client_id'] : null;
        $mobile = $data['mobile'] ?? '';
        $address = $data['address'] ?? '';
        $email = $data['email'] ?? '';
        $venu_address = $data['venu_address'] ?? '';
        $venu_contact = $data['venu_contact'] ?? '';
        $requirements = $data['requirements'] ?? '';
        $description = $data['description'] ?? '';
        $model = $data['model'] ?? '';
        $image_url = $data['image_url'] ?? '';
        $location_url = $data['location_url'] ?? '';
        $status = $data['status'] ?? 'pending';
        $attachment = $file_name;

        // Debug: Check the values
        error_log("Has client_id column: " . ($hasClientId ? 'YES' : 'NO'));
        error_log("Client ID: " . $client_id);

        if ($hasClientId) {
            // With client_id column
            if ($client_id === null || $client_id === 0) {
                $null = null;
                $stmt->bind_param(
                    "sssississsssssss",  // 16 type specifiers
                    $event_date, $event_name, $client_name, $null, 
                    $mobile, $address, $email, $venu_address, $venu_contact,
                    $requirements, $description, $model, $image_url, 
                    $location_url, $status, $attachment
                );
            } else {
                $stmt->bind_param(
                    "sssississsssssss",
                    $event_date, $event_name, $client_name, $client_id,
                    $mobile, $address, $email, $venu_address, $venu_contact,
                    $requirements, $description, $model, $image_url, 
                    $location_url, $status, $attachment
                );
            }
        } else {
            // Without client_id column
            $stmt->bind_param(
                "sssssssssssssss",  // 15 type specifiers
                $event_date, $event_name, $client_name, 
                $mobile, $address, $email, $venu_address, $venu_contact,
                $requirements, $description, $model, $image_url, 
                $location_url, $status, $attachment
            );
        }

        if ($stmt->execute()) {
            $eventId = $this->conn->insert_id;
            error_log("Event created successfully with ID: " . $eventId);
            return $eventId;
        } else {
            error_log("Execute failed: " . $stmt->error);
            error_log("SQL Error: " . $this->conn->error);
            return false;
        }
    }

    // Helper method to check if column exists
    private function checkColumnExists($table, $column)
    {
        $sql = "SHOW COLUMNS FROM $table LIKE '$column'";
        $result = $this->conn->query($sql);
        return $result && $result->num_rows > 0;
    }

    // CREATE - Simple method using SET syntax
    public function createEventSimple($data, $file_name = null)
    {
        try {
            // Check if client_id column exists
            $hasClientId = $this->checkColumnExists('events', 'client_id');
            
            // Build SQL based on available columns
            $sql = "INSERT INTO events SET ";
            $fields = [];
            $values = [];
            
            // Always include these fields
            $alwaysFields = [
                'event_date' => $data['event_date'] ?? date('Y-m-d'),
                'event_name' => $data['event_name'] ?? '',
                'client_name' => $data['client_name'] ?? '',
                'mobile' => $data['mobile'] ?? '',
                'address' => $data['address'] ?? '',
                'email' => $data['email'] ?? '',
                'venu_address' => $data['venu_address'] ?? '',
                'venu_contact' => $data['venu_contact'] ?? '',
                'requirements' => $data['requirements'] ?? '',
                'description' => $data['description'] ?? '',
                'model' => $data['model'] ?? '',
                'image_url' => $data['image_url'] ?? '',
                'location_url' => $data['location_url'] ?? '',
                'status' => $data['status'] ?? 'pending'
            ];
            
            foreach ($alwaysFields as $field => $value) {
                $fields[] = "$field = ?";
                $values[] = $value;
            }
            
            // Add client_id only if column exists and value is provided
            if ($hasClientId && isset($data['client_id']) && $data['client_id']) {
                $fields[] = "client_id = ?";
                $values[] = $data['client_id'];
            }
            
            // Add attachment if exists
            if ($file_name !== null) {
                $fields[] = "attachment = ?";
                $values[] = $file_name;
            }
            
            // Add created_at
            $fields[] = "created_at = NOW()";
            
            $sql .= implode(', ', $fields);
            
            error_log("SQL Query: " . $sql);
            error_log("Values: " . print_r($values, true));
            
            $stmt = $this->conn->prepare($sql);
            if (!$stmt) {
                error_log("Prepare failed: " . $this->conn->error);
                return false;
            }
            
            // Bind parameters dynamically
            if (!empty($values)) {
                $types = str_repeat('s', count($values)); // All are strings for simplicity
                $stmt->bind_param($types, ...$values);
            }
            
            if ($stmt->execute()) {
                $eventId = $this->conn->insert_id;
                error_log("Event created successfully with ID: " . $eventId);
                return $eventId;
            } else {
                error_log("Execute failed: " . $stmt->error);
                return false;
            }
            
        } catch (Exception $e) {
            error_log("createEventSimple error: " . $e->getMessage());
            return false;
        }
    }


    // CREATE - Add new event in transaction (for combined form)
    public function createEventInTransaction($data, $file_name = null)
    {
        try {
            $sql = "INSERT INTO events (
                event_date, event_name, client_name, client_id, mobile, address, email, 
                venu_address, venu_contact, requirements, description, 
                model, image_url, location_url, status, attachment, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

            $stmt = $this->conn->prepare($sql);

            if (!$stmt) {
                error_log("Prepare failed in transaction: " . $this->conn->error);
                return false;
            }

            // Get values from data array
            $event_date = $data['event_date'] ?? date('Y-m-d');
            $event_name = $data['event_name'] ?? '';
            $client_name = $data['client_name'] ?? '';
            $client_id = isset($data['client_id']) ? (int)$data['client_id'] : null;
            $mobile = $data['mobile'] ?? '';
            $address = $data['address'] ?? '';
            $email = $data['email'] ?? '';
            $venu_address = $data['venu_address'] ?? '';
            $venu_contact = $data['venu_contact'] ?? '';
            $requirements = $data['requirements'] ?? '';
            $description = $data['description'] ?? '';
            $model = $data['model'] ?? '';
            $image_url = $data['image_url'] ?? '';
            $location_url = $data['location_url'] ?? '';
            $status = $data['status'] ?? 'pending';
            $attachment = $file_name;

            // FIXED: Handle NULL client_id properly
            if ($client_id === null || $client_id === 0) {
                $null = null;
                $stmt->bind_param(
                    "sssississssssss",  // 15 type specifiers (attachment not included in this version)
                    $event_date,
                    $event_name,
                    $client_name,
                    $null,  // client_id as NULL
                    $mobile,
                    $address,
                    $email,
                    $venu_address,
                    $venu_contact,
                    $requirements,
                    $description,
                    $model,
                    $image_url,
                    $location_url,
                    $status,
                    $attachment
                );
            } else {
                $stmt->bind_param(
                    "sssississssssss",
                    $event_date,
                    $event_name,
                    $client_name,
                    $client_id,
                    $mobile,
                    $address,
                    $email,
                    $venu_address,
                    $venu_contact,
                    $requirements,
                    $description,
                    $model,
                    $image_url,
                    $location_url,
                    $status,
                    $attachment
                );
            }

            if ($stmt->execute()) {
                $eventId = $this->conn->insert_id;
                $stmt->close();
                return $eventId;
            } else {
                error_log("Execute failed: " . $stmt->error);
                $stmt->close();
                return false;
            }
        } catch (Exception $e) {
            error_log("createEventInTransaction error: " . $e->getMessage());
            return false;
        }
    }

    // The rest of your class methods remain the same...
    // READ - Get all events with client info
    public function getAllEvents() {
        try {
            // Check if client_id column exists
            $hasClientId = $this->checkColumnExists('events', 'client_id');
            
            if ($hasClientId) {
                $sql = "SELECT e.*, c.name as client_full_name, c.phone as client_phone, c.email as client_email 
                        FROM events e 
                        LEFT JOIN client c ON e.client_id = c.id 
                        ORDER BY e.event_date DESC";
            } else {
                $sql = "SELECT e.*, 
                        e.client_name as client_full_name, 
                        e.mobile as client_phone, 
                        e.email as client_email 
                        FROM events e 
                        ORDER BY e.event_date DESC";
            }
            
            $result = $this->conn->query($sql);
            
            $events = [];
            while ($row = $result->fetch_assoc()) {
                $events[] = $row;
            }
            
            return $events;
        } catch (Exception $e) {
            error_log("getAllEvents error: " . $e->getMessage());
            return [];
        }
    }

    // Fix other methods that use client_id
    public function getEventById($id)
    {
        $hasClientId = $this->checkColumnExists('events', 'client_id');
        
        if ($hasClientId) {
            $sql = "SELECT e.*, c.name as client_full_name, c.phone as client_phone, c.email as client_email, 
                    c.address as client_address, c.location as client_location, c.url as client_url, 
                    c.note as client_note, c.picture as client_picture, c.file as client_file
                    FROM events e 
                    LEFT JOIN client c ON e.client_id = c.id 
                    WHERE e.id = ?";
        } else {
            $sql = "SELECT e.*, 
                    e.client_name as client_full_name, 
                    e.mobile as client_phone, 
                    e.email as client_email,
                    e.address as client_address
                    FROM events e 
                    WHERE e.id = ?";
        }
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    // Test method to check table structure
    public function getTableStructure()
    {
        $result = $this->conn->query("DESCRIBE events");
        $columns = [];
        while ($row = $result->fetch_assoc()) {
            $columns[] = $row;
        }
        return $columns;
    }

    // Method to add missing columns to events table
    public function fixTableStructure()
    {
        try {
            // Check if client_id column exists
            if (!$this->checkColumnExists('events', 'client_id')) {
                $sql = "ALTER TABLE events ADD COLUMN client_id INT NULL";
                if ($this->conn->query($sql)) {
                    error_log("Added client_id column to events table");
                    return true;
                } else {
                    error_log("Failed to add client_id column: " . $this->conn->error);
                    return false;
                }
            }
            
            // Check for other important columns
            $importantColumns = [
                'created_at' => "ALTER TABLE events ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP",
                'updated_at' => "ALTER TABLE events ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
            ];
            
            foreach ($importantColumns as $column => $sql) {
                if (!$this->checkColumnExists('events', $column)) {
                    if (!$this->conn->query($sql)) {
                        error_log("Failed to add $column column: " . $this->conn->error);
                    }
                }
            }
            
            return true;
        } catch (Exception $e) {
            error_log("fixTableStructure error: " . $e->getMessage());
            return false;
        }
    }

    // UPDATE - Update event with client reference
    public function updateEvent($id, $data, $file_name = null) {
        try {
            // Debug log
            error_log("Updating event ID: $id");
            
            // Start transaction
            $this->conn->begin_transaction();

            // Build update query
            $updates = [];
            $params = [];
            $types = '';
            
            // Add all fields to update
            $fields = [
                'event_date', 'event_name', 'client_name', 'client_id', 'mobile', 
                'address', 'email', 'venu_address', 'venu_contact',
                'requirements', 'description', 'model', 'image_url',
                'location_url', 'status'
            ];
            
            foreach ($fields as $field) {
                if (isset($data[$field])) {
                    $updates[] = "$field = ?";
                    $params[] = $data[$field];
                    // Check if it's client_id (integer) or other field (string)
                    if ($field === 'client_id') {
                        $types .= 'i'; // integer
                    } else {
                        $types .= 's'; // string
                    }
                }
            }
            
            // Add attachment if exists
            if ($file_name !== null) {
                $updates[] = "attachment = ?";
                $params[] = $file_name;
                $types .= 's';
            }
            
            // Add updated_at
            $updates[] = "updated_at = NOW()";
            
            // Prepare SQL
            $sql = "UPDATE events SET " . implode(', ', $updates) . " WHERE id = ?";
            $params[] = $id;
            $types .= 'i';
            
            // Debug log
            error_log("SQL Query: $sql");
            error_log("Params: " . print_r($params, true));
            
            $stmt = $this->conn->prepare($sql);
            if (!$stmt) {
                error_log("Prepare failed: " . $this->conn->error);
                return false;
            }
            
            // Bind parameters
            $bindParams = array_merge([$types], $params);
            $refs = [];
            foreach ($bindParams as $key => $value) {
                $refs[$key] = &$bindParams[$key];
            }
            
            call_user_func_array([$stmt, 'bind_param'], $refs);
            
            if ($stmt->execute()) {
                $this->conn->commit();
                $stmt->close();
                error_log("Update successful for event ID: $id");
                return true;
            } else {
                error_log("Execute failed: " . $stmt->error);
                $this->conn->rollback();
                $stmt->close();
                return false;
            }
            
        } catch (Exception $e) {
            error_log("Update exception: " . $e->getMessage());
            if (isset($this->conn)) {
                $this->conn->rollback();
            }
            return false;
        }
    }

    // DELETE - Delete event
    public function deleteEvent($id)
    {
        // First get event to delete attachment file
        $event = $this->getEventById($id);

        $sql = "DELETE FROM events WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            // Delete attachment file if exists
            if (!empty($event['attachment'])) {
                $file_path = "uploads/" . $event['attachment'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }
            return true;
        }

        return false;
    }

    // Delete attachment file
    public function deleteAttachment($filename)
    {
        if (!empty($filename)) {
            $file_path = "uploads/" . $filename;
            if (file_exists($file_path)) {
                return unlink($file_path);
            }
        }
        return false;
    }

    // Count total events
    public function countEvents()
    {
        $result = $this->conn->query("SELECT COUNT(*) as total FROM events");
        $row = $result->fetch_assoc();
        return $row['total'];
    }

    // Search events
    public function searchEvents($search_term)
    {
        $search = "%" . $this->conn->real_escape_string($search_term) . "%";

        $sql = "SELECT e.*, c.name as client_name 
                FROM events e 
                LEFT JOIN client c ON e.client_id = c.id
                WHERE e.event_name LIKE ? 
                OR e.client_name LIKE ? 
                OR e.mobile LIKE ? 
                OR e.email LIKE ? 
                OR c.name LIKE ?
                ORDER BY e.created_at DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sssss", $search, $search, $search, $search, $search);
        $stmt->execute();
        return $stmt->get_result();
    }

    // Handle file upload
    public function uploadAttachment($file)
    {
        if ($file['error'] === UPLOAD_ERR_OK) {
            $file_name = uniqid() . '_' . basename($file['name']);
            $upload_dir = "uploads/";

            // Create uploads directory if not exists
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $target_file = $upload_dir . $file_name;

            // Check file type
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'application/msword'];
            $file_type = mime_content_type($file['tmp_name']);

            if (in_array($file_type, $allowed_types)) {
                if (move_uploaded_file($file['tmp_name'], $target_file)) {
                    return $file_name;
                }
            }
        }

        return null;
    }

    public function getCalendarColor($type)
    {
        $colors = [
            'Business' => 'background: linear-gradient(270deg, rgb(242 136 150) -10%, var(--bs-primary) 100%);',
            'Holiday' => '#28c76f',
            'Personal' => '#ea5455',
            'Family' => '#ff9f43',
            'ETC' => '#00cfe8'
        ];
        return $colors[$type] ?? 'background: linear-gradient(270deg, rgb(242 136 150) -10%, var(--bs-primary) 100%);';
    }

    public function getEventsPaginated($limit, $offset, $month = null, $status = null) {
        try {
            $sql = "SELECT e.*, c.name as client_full_name 
                    FROM events e 
                    LEFT JOIN client c ON e.client_id = c.id
                    WHERE 1=1";
            
            $params = [];
            $types = '';
            
            if (!empty($month)) {
                // Filter by month number regardless of year
                $sql .= " AND MONTH(e.event_date) = ?";
                $params[] = (int)$month;
                $types .= 'i';
            }
            
            if (!empty($status)) {
                if ($status == 'upcoming') {
                    $sql .= " AND e.event_date >= CURDATE() AND e.status != 'cancelled'";
                } else if ($status == 'completed' || $status == 'cancelled') {
                    $sql .= " AND e.status = ?";
                    $params[] = $status;
                    $types .= 's';
                } else {
                    $sql .= " AND e.status = ?";
                    $params[] = $status;
                    $types .= 's';
                }
            }
            
            $sql .= " ORDER BY e.event_date DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
            $types .= 'ii';
            
            $stmt = $this->conn->prepare($sql);
            if (!$stmt) {
                error_log("Prepare failed: " . $this->conn->error);
                return [];
            }
            
            // Bind parameters
            if (!empty($params)) {
                $bindParams = array_merge([$types], $params);
                $refs = [];
                foreach ($bindParams as $key => $value) {
                    $refs[$key] = &$bindParams[$key];
                }
                call_user_func_array([$stmt, 'bind_param'], $refs);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            $events = [];
            while ($row = $result->fetch_assoc()) {
                $events[] = $row;
            }
            
            return $events;
            
        } catch (Exception $e) {
            error_log("getEventsPaginated error: " . $e->getMessage());
            return [];
        }
    }

    public function countFilteredEvents($month = null, $status = null) {
        try {
            $sql = "SELECT COUNT(*) as total FROM events e WHERE 1=1";
            $params = [];
            $types = '';
            
            // Add month filter if provided
            if (!empty($month)) {
                $year = date('Y');
                $monthFilter = $year . '-' . $month;
                $sql .= " AND DATE_FORMAT(e.event_date, '%Y-%m') = ?";
                $params[] = $monthFilter;
                $types .= 's';
            }
            
            // Add status filter if provided
            if (!empty($status)) {
                if ($status == 'upcoming') {
                    $sql .= " AND e.event_date >= CURDATE() AND e.status != 'cancelled'";
                } else if ($status == 'completed' || $status == 'cancelled') {
                    $sql .= " AND e.status = ?";
                    $params[] = $status;
                    $types .= 's';
                } else {
                    $sql .= " AND e.status = ?";
                    $params[] = $status;
                    $types .= 's';
                }
            }
            
            $stmt = $this->conn->prepare($sql);
            if (!$stmt) {
                error_log("Prepare failed: " . $this->conn->error);
                return 0;
            }
            
            // Bind parameters
            if (!empty($params)) {
                $bindParams = array_merge([$types], $params);
                $refs = [];
                foreach ($bindParams as $key => $value) {
                    $refs[$key] = &$bindParams[$key];
                }
                call_user_func_array([$stmt, 'bind_param'], $refs);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            
            return $row['total'] ?? 0;
            
        } catch (Exception $e) {
            error_log("countFilteredEvents error: " . $e->getMessage());
            return 0;
        }
    }

    public function getUpcomingEventsPaginated($limit, $offset, $start, $end)
    {
        $sql = "SELECT e.*, c.name as client_full_name
                FROM events e
                LEFT JOIN client c ON e.client_id = c.id
                WHERE e.event_date BETWEEN ? AND ?
                ORDER BY e.event_date ASC
                LIMIT ? OFFSET ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssii", $start, $end, $limit, $offset);
        $stmt->execute();

        $result = $stmt->get_result();
        $events = [];

        while ($row = $result->fetch_assoc()) {
            $events[] = $row;
        }

        return $events;
    }

    public function countUpcomingEvents($start, $end)
    {
        $sql = "SELECT COUNT(*) as total
                FROM events
                WHERE event_date BETWEEN ? AND ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $start, $end);
        $stmt->execute();

        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        return $row['total'] ?? 0;
    }

    public function __destruct()
    {
        $this->conn->close();
    }

    public function autoUpdateStatuses() {
        $today = date('Y-m-d');
        
        try {
            // Start transaction
            $this->conn->begin_transaction();

            // 1. Update pending events that are past their date to cancelled
            $sql1 = "UPDATE events 
                    SET status = 'cancelled', 
                        updated_at = NOW() 
                    WHERE status = 'pending' 
                    AND DATE(event_date) < ?";
            
            $stmt1 = $this->conn->prepare($sql1);
            $stmt1->bind_param("s", $today);
            $stmt1->execute();
            $pendingUpdated = $stmt1->affected_rows;
            $stmt1->close();

            // 2. Update pending events with today's date to cancelled (if you want)
            $sql2 = "UPDATE events 
                    SET status = 'cancelled', 
                        updated_at = NOW() 
                    WHERE status = 'pending' 
                    AND DATE(event_date) = ?";
            
            $stmt2 = $this->conn->prepare($sql2);
            $stmt2->bind_param("s", $today);
            $stmt2->execute();
            $todayPendingUpdated = $stmt2->affected_rows;
            $stmt2->close();

            // 3. Update confirmed events that are past their date to completed
            $sql3 = "UPDATE events 
                    SET status = 'completed', 
                        updated_at = NOW() 
                    WHERE status = 'confirmed' 
                    AND DATE(event_date) < ?";
            
            $stmt3 = $this->conn->prepare($sql3);
            $stmt3->bind_param("s", $today);
            $stmt3->execute();
            $confirmedUpdated = $stmt3->affected_rows;
            $stmt3->close();

            // 4. Update confirmed events with today's date to completed
            $sql4 = "UPDATE events 
                    SET status = 'completed', 
                        updated_at = NOW() 
                    WHERE status = 'confirmed' 
                    AND DATE(event_date) = ?";
            
            $stmt4 = $this->conn->prepare($sql4);
            $stmt4->bind_param("s", $today);
            $stmt4->execute();
            $todayConfirmedUpdated = $stmt4->affected_rows;
            $stmt4->close();

            // Commit transaction
            $this->conn->commit();

            error_log("Auto-updated statuses: Pending->Cancelled: {$pendingUpdated}, Today Pending->Cancelled: {$todayPendingUpdated}, Confirmed->Completed: {$confirmedUpdated}, Today Confirmed->Completed: {$todayConfirmedUpdated}");

            return [
                'success' => true,
                'pending_to_cancelled' => $pendingUpdated + $todayPendingUpdated,
                'confirmed_to_completed' => $confirmedUpdated + $todayConfirmedUpdated,
                'timestamp' => date('Y-m-d H:i:s')
            ];

        } catch (Exception $e) {
            $this->conn->rollback();
            error_log("Auto update event statuses error: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function validateAndUpdateEventStatus($eventId = null) {
        $today = date('Y-m-d');
        
        if ($eventId) {
            // Validate single event
            $sql = "SELECT id, status, event_date FROM events WHERE id = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $eventId);
            $stmt->execute();
            $result = $stmt->get_result();
            $event = $result->fetch_assoc();
            
            if ($event) {
                $newStatus = $this->getAutoStatus($event['status'], $event['event_date']);
                
                if ($newStatus && $newStatus !== $event['status']) {
                    $updateSql = "UPDATE events SET status = ? WHERE id = ?";
                    $updateStmt = $this->conn->prepare($updateSql);
                    $updateStmt->bind_param("si", $newStatus, $eventId);
                    $updateStmt->execute();
                    $updateStmt->close();
                    return $newStatus;
                }
            }
            return false;
        } else {
            // Validate all events
            return $this->autoUpdateStatuses();
        }
    }

    private function getAutoStatus($currentStatus, $eventDate) {
        $today = date('Y-m-d');
        
        if ($eventDate < $today) {
            switch ($currentStatus) {
                case 'pending':
                    return 'cancelled';
                case 'confirmed':
                    return 'completed';
                default:
                    return null;
            }
        }
        return null;
    }
}