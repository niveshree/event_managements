<?php
// Enable detailed error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', './logs/event_add_errors.log');

// Create logs directory if it doesn't exist
if (!is_dir('./logs')) {
    mkdir('./logs', 0755, true);
}

require_once './functions/auth.php';
require_once './config/database.php';
require_once './functions/event_crud.php';
require_once './functions/client_crud.php';

requireLogin();

$eventCRUD = new EventCRUD();
$clientCRUD = new ClientCrud();

// Add this debug function
function debug_log($message, $data = null) {
    $log_message = date('Y-m-d H:i:s') . " - " . $message;
    if ($data !== null) {
        $log_message .= " - " . print_r($data, true);
    }
    error_log($log_message);
    echo "<!-- DEBUG: " . htmlspecialchars($message) . " -->\n";
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    debug_log("=== FORM SUBMISSION STARTED ===");
    
    try {
        // Debug: Check POST data
        debug_log("POST Data received", $_POST);
        debug_log("FILES Data received", $_FILES);
        
        // Handle client file uploads
        $clientFiles = [];
        if (!empty($_FILES['client_pic']['name'])) {
            $clientFiles['pic'] = $_FILES['client_pic'];
            debug_log("Client picture file found");
        }
        if (!empty($_FILES['client_file']['name'])) {
            $clientFiles['file'] = $_FILES['client_file'];
            debug_log("Client document file found");
        }
        if (!empty($_FILES['client_attachment']['name'][0])) {
            $clientFiles['attachment'] = $_FILES['client_attachment'];
            debug_log("Client attachments found");
        }
        
        $clientTitle = $_POST['client_title'] ?? "";
        $clientName = $_POST['client_name'] ?? "";
        $fullClientName = trim($clientTitle . ' ' . $clientName);
        
        debug_log("Client Title: " . $clientTitle);
        debug_log("Client Name: " . $clientName);
        debug_log("Full Client Name: " . $fullClientName);

        $clientData = [
            'name' => $fullClientName,
            'title' => $clientTitle,
            'phone' => $_POST['client_phone'] ?? "",
            'email' => $_POST['client_email'] ?? "",
            'address' => $_POST['client_address'] ?? "",
            'location' => $_POST['client_location'] ?? "",
            'url' => $_POST['client_url'] ?? "",
            'note' => $_POST['client_note'] ?? "",
        ];
        
        debug_log("Client Data prepared", $clientData);
        
        // Validate required client fields
        $clientErrors = [];
        if (empty($clientData['name'])) {
            $clientErrors[] = 'Client name is required';
        }
        if (empty($clientData['phone'])) {
            $clientErrors[] = 'Client phone is required';
        }
        if (empty($clientData['email'])) {
            $clientErrors[] = 'Client email is required';
        } elseif (!filter_var($clientData['email'], FILTER_VALIDATE_EMAIL)) {
            $clientErrors[] = 'Invalid email format';
        }
        
        if (!empty($clientErrors)) {
            debug_log("Client validation errors", $clientErrors);
            throw new Exception("Client validation failed: " . implode(', ', $clientErrors));
        }
        
        // Create client with files
        debug_log("Creating client...");
        $clientResult = $clientCRUD->createClientSimple($clientData, $clientFiles);
        debug_log("Client creation result", $clientResult);
        
        if (!$clientResult['success']) {
            throw new Exception("Failed to create client: " . $clientResult['message']);
        }
        
        $clientId = $clientResult['id'];
        debug_log("Client created successfully with ID: " . $clientId);
        
        // 2. SECOND: Create/Save Event (with the new client ID)
        $file_name = null;
        if (isset($_FILES['event_attachment']) && $_FILES['event_attachment']['error'] === UPLOAD_ERR_OK) {
            debug_log("Processing event attachment...");
            $file_name = $eventCRUD->uploadAttachment($_FILES['event_attachment']);
            debug_log("Event attachment uploaded: " . $file_name);
        }

        // Validate required event fields
        $eventErrors = [];
        if (empty($_POST['event_date'])) {
            $eventErrors[] = 'Event date is required';
        }
        if (empty($_POST['event_name'])) {
            $eventErrors[] = 'Event name is required';
        }
        if (empty($_POST['venu_address'])) {
            $eventErrors[] = 'Venue address is required';
        }
        if (empty($_POST['status'])) {
            $eventErrors[] = 'Event status is required';
        }
        
        if (!empty($eventErrors)) {
            debug_log("Event validation errors", $eventErrors);
            // Clean up: delete the client if event validation fails
            debug_log("Deleting client ID: " . $clientId . " due to event validation failure");
            $clientCRUD->deleteClientSimple($clientId);
            throw new Exception("Event validation failed: " . implode(', ', $eventErrors));
        }

        $eventData = [
            'event_date' => $_POST['event_date'] ?? "",
            'event_name' => $_POST['event_name'] ?? "",
            'client_name' => $clientData['name'],
            'client_id' => $clientId,
            'mobile' => $clientData['phone'],
            'address' => $clientData['address'],
            'email' => $clientData['email'],
            'venu_address' => $_POST['venu_address'] ?? "",
            'venu_contact' => $_POST['venu_contact'] ?? "",
            'requirements' => $_POST['requirements'] ?? "",
            'description' => $_POST['description'] ?? "",
            'model' => $_POST['model'] ?? "",
            'image_url' => $_POST['image_url'] ?? "",
            'location_url' => $_POST['location_url'] ?? "",
            'status' => $_POST['status'] ?? "",
        ];
        
        debug_log("Event data to create", $eventData);
        
        // Create event
        debug_log("Creating event...");
        $eventId = $eventCRUD->createEvent($eventData, $file_name);
        
        if ($eventId) {
            debug_log("Event created successfully with ID: " . $eventId);
            
            // Store success message
            $_SESSION['success_message'] = '✅ Event and Client added successfully!';
            $_SESSION['message_type'] = 'success';
            
            debug_log("Redirecting to events.php...");
            
            // Redirect to events page
            header("Location: events.php");
            exit();
        } else {
            debug_log("Event creation failed");
            // If event creation fails, delete the client
            debug_log("Deleting client ID: " . $clientId . " due to event creation failure");
            $clientCRUD->deleteClientSimple($clientId);
            throw new Exception("Failed to create event");
        }
        
    } catch (Exception $e) {
        // Show error message
        debug_log("Exception caught: " . $e->getMessage());
        $error_message = addslashes($e->getMessage());
        echo '<script>
        document.addEventListener("DOMContentLoaded", function() {
            Swal.fire({
                title: "Error!",
                text: "' . $error_message . '",
                icon: "error",
                confirmButtonColor: "#d33",
                confirmButtonText: "OK"
            });
        });
        </script>';
    }
}
?>

<!doctype html>
<html lang="en" data-bs-theme="light">
<?php include_once('./include/header.php'); ?>

<body class="bg-light-subtle">
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <!-- menu -->
            <?php include_once('./include/menu.php'); ?>
            <!-- Layout container -->
            <div class="layout-page">
                <!-- Content wrapper -->
                <div class="content-wrapper">
                    <!-- Main Content -->
                    <div class="container-xxl flex-grow-1 container-p-y">
                        
                        <!-- Page Header with Gradient -->
                        <div class="page-header mb-4">
                            <div class="bg-gradient-primary rounded-4 p-4 p-md-5 position-relative overflow-hidden">
                                <div class="row align-items-center position-relative">
                                    <div class="col-lg-8">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="avatar avatar-lg me-3">
                                                <div class="avatar-initial bg-white text-primary rounded-3 shadow-sm">
                                                    <i class="bx bx-calendar-plus fs-4"></i>
                                                </div>
                                            </div>
                                            <div>
                                                <h3 class="text-white mb-1">Add New Event with Client</h3>
                                                <p class="text-white opacity-75 mb-0">Create a new event and add client information</p>
                                            </div>
                                        </div>
                                        <nav aria-label="breadcrumb">
                                            <ol class="breadcrumb breadcrumb-light">
                                                <li class="breadcrumb-item">
                                                    <a href="index.php" class="text-white opacity-75">Dashboard</a>
                                                </li>
                                                <li class="breadcrumb-item">
                                                    <a href="events.php" class="text-white opacity-75">Events</a>
                                                </li>
                                                <li class="breadcrumb-item active text-white">Add Event</li>
                                            </ol>
                                        </nav>
                                    </div>
                                    <div class="col-lg-4 text-lg-end mt-4 mt-lg-0">
                                        <a href="events.php" class="btn btn-light btn-hover-lift shadow-sm">
                                            <i class="bx bx-arrow-back me-2"></i>Back to Events
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Main Form Card -->
                        <div class="card shadow-sm border-0 overflow-hidden mb-4">
                            <div class="card-header bg-transparent border-bottom p-4">
                                <div class="d-flex align-items-center justify-content-between">
                                    <h5 class="mb-0">
                                        <i class="bx bx-calendar-event text-primary me-2"></i>
                                        Create Event with New Client
                                    </h5>
                                    <span class="badge bg-light text-dark border">
                                        <i class="bx bx-asterisk text-danger fs-tiny"></i> Required fields
                                    </span>
                                </div>
                            </div>
                            
                            <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST" enctype="multipart/form-data" id="eventForm" class="needs-validation" novalidate>
                                <div class="card-body p-4">
                                    
                                    <!-- SECTION 1: CLIENT INFORMATION -->
                                    <div class="mb-5">
                                        <h6 class="section-title mb-4">
                                            <i class="bx bx-user-circle text-primary me-2"></i>
                                            Client Information
                                            <small class="text-muted fs-6 ms-2">(Will be saved to Clients table)</small>
                                        </h6>
                                        <div class="row g-4">
                                            <!-- Client Name -->
                                            <div class="col-md-6">
                                                <div class="row">
                                                    <div class="col-4">
                                                        <div class="form-floating">
                                                            <select class="form-select shadow-sm" 
                                                                    name="client_title" 
                                                                    id="client_title">
                                                                <option value="">Title</option>
                                                                <option value="Mr.">Mr.</option>
                                                                <option value="Mrs.">Mrs.</option>
                                                                <option value="Miss">Miss</option>
                                                                <option value="Ms.">Ms.</option>
                                                                <option value="Dr.">Dr.</option>
                                                                <option value="Prof.">Prof.</option>
                                                            </select>
                                                            <label for="client_title" class="form-label">Title</label>
                                                        </div>
                                                    </div>
                                                    <div class="col-8">
                                                        <div class="form-floating">
                                                            <input type="text" 
                                                                class="form-control shadow-sm" 
                                                                name="client_name" 
                                                                id="client_name"
                                                                placeholder="Client Name"
                                                                required>
                                                            <label for="client_name" class="form-label">
                                                                Client Name <span class="text-danger">*</span>
                                                            </label>
                                                            <div class="invalid-feedback">Please enter client name</div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="form-text ms-1 mt-1">Full name of the client with title</div>
                                            </div>

                                            <!-- Client Phone -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <input type="tel" 
                                                           class="form-control shadow-sm" 
                                                           name="client_phone" 
                                                           id="client_phone"
                                                           placeholder="Client Phone"
                                                           pattern="[0-9]{10}"
                                                           required>
                                                    <label for="client_phone" class="form-label">
                                                        Phone Number <span class="text-danger">*</span>
                                                    </label>
                                                    <div class="invalid-feedback">Please enter a valid 10-digit phone number</div>
                                                    <div class="form-text ms-1">10 digits without spaces</div>
                                                </div>
                                            </div>

                                            <!-- Client Email -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <input type="email" 
                                                           class="form-control shadow-sm" 
                                                           name="client_email" 
                                                           id="client_email"
                                                           placeholder="Client Email"
                                                           required>
                                                    <label for="client_email" class="form-label">
                                                        Email Address <span class="text-danger">*</span>
                                                    </label>
                                                    <div class="invalid-feedback">Please enter a valid email address</div>
                                                    <div class="form-text ms-1">client@example.com</div>
                                                </div>
                                            </div>

                                            <!-- Client Location -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <input type="text" 
                                                           class="form-control shadow-sm" 
                                                           name="client_location" 
                                                           id="client_location"
                                                           placeholder="Location">
                                                    <label for="client_location" class="form-label">Location</label>
                                                    <div class="form-text ms-1">City, State, or Country</div>
                                                </div>
                                            </div>

                                            <!-- Client Address -->
                                            <div class="col-12">
                                                <div class="form-floating">
                                                    <textarea class="form-control shadow-sm" 
                                                              name="client_address" 
                                                              id="client_address" 
                                                              placeholder="Client Address"
                                                              style="height: 100px;"
                                                              required></textarea>
                                                    <label for="client_address" class="form-label">
                                                        Full Address <span class="text-danger">*</span>
                                                    </label>
                                                    <div class="form-text ms-1">Complete address of the client</div>
                                                    <div class="character-count mt-1">
                                                        <small class="text-muted"><span id="clientAddressCount">0</span>/200 characters</small>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Google Maps URL -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <input type="url" 
                                                           class="form-control shadow-sm" 
                                                           name="client_url" 
                                                           id="client_url"
                                                           placeholder="Google Maps URL">
                                                    <label for="client_url" class="form-label">Google Maps URL</label>
                                                    <div class="form-text ms-1">Paste Google Maps embed URL</div>
                                                </div>
                                            </div>

                                            <!-- Client Notes -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <textarea class="form-control shadow-sm" 
                                                              name="client_note" 
                                                              id="client_note" 
                                                              placeholder="Additional Notes"
                                                              style="height: 100px;"></textarea>
                                                    <label for="client_note" class="form-label">Additional Notes</label>
                                                    <div class="form-text ms-1">Any additional information about the client</div>
                                                    <div class="character-count mt-1">
                                                        <small class="text-muted"><span id="clientNoteCount">0</span>/500 characters</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- SECTION 2: CLIENT FILES & ATTACHMENTS -->
                                    <div class="mb-5">
                                        <h6 class="section-title mb-4">
                                            <i class="bx bx-paperclip text-primary me-2"></i>
                                            Client Files & Attachments
                                            <small class="text-muted fs-6 ms-2">(Will be saved to Clients table)</small>
                                        </h6>
                                        <div class="row g-4">
                                            <!-- Client Profile Picture -->
                                            <div class="col-md-6">
                                                <div class="card border-dashed h-100">
                                                    <div class="card-body text-center p-4">
                                                        <div class="avatar avatar-xl mx-auto mb-3">
                                                            <div class="avatar-initial bg-light-primary rounded-circle">
                                                                <i class="bx bx-camera text-primary fs-4"></i>
                                                            </div>
                                                        </div>
                                                        <h6 class="mb-2">Client Profile Picture</h6>
                                                        <p class="text-muted fs-tiny mb-3">JPG, PNG, GIF, WebP • Max 5MB</p>
                                                        <div class="d-grid">
                                                            <input type="file" class="form-control" 
                                                                   id="client_pic" name="client_pic" 
                                                                   accept="image/*">
                                                            <label for="client_pic" class="btn btn-outline-primary btn-sm mt-2">
                                                                <i class="bx bx-upload me-1"></i> Choose Image
                                                            </label>
                                                        </div>
                                                        <div id="clientPicPreview" class="mt-3 d-none">
                                                            <img src="" class="img-thumbnail rounded" style="max-height: 100px;">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Client Document File -->
                                            <div class="col-md-6">
                                                <div class="card border-dashed h-100">
                                                    <div class="card-body text-center p-4">
                                                        <div class="avatar avatar-xl mx-auto mb-3">
                                                            <div class="avatar-initial bg-light-info rounded-circle">
                                                                <i class="bx bx-file text-info fs-4"></i>
                                                            </div>
                                                        </div>
                                                        <h6 class="mb-2">Client Document</h6>
                                                        <p class="text-muted fs-tiny mb-3">PDF, DOC, DOCX, TXT • Max 5MB</p>
                                                        <div class="d-grid">
                                                            <input type="file" class="form-control" 
                                                                   id="client_file" name="client_file" 
                                                                   accept=".pdf,.doc,.docx,.txt">
                                                            <label for="client_file" class="btn btn-outline-info btn-sm mt-2">
                                                                <i class="bx bx-upload me-1"></i> Choose Document
                                                            </label>
                                                        </div>
                                                        <div id="clientFilePreview" class="mt-3 d-none">
                                                            <div class="avatar avatar-lg mx-auto mb-2">
                                                                <div class="avatar-initial bg-light-info rounded-circle">
                                                                    <i class="bx bx-file text-info fs-3"></i>
                                                                </div>
                                                            </div>
                                                            <small class="d-block mt-1" id="clientFileName"></small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Client Multiple Attachments -->
                                            <div class="col-12">
                                                <div class="card border-dashed">
                                                    <div class="card-body p-4">
                                                        <div class="d-flex align-items-center mb-3">
                                                            <div class="avatar avatar-sm me-3">
                                                                <div class="avatar-initial bg-light-warning rounded">
                                                                    <i class="bx bx-cloud-upload text-warning"></i>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <h6 class="mb-0">Client Additional Attachments</h6>
                                                                <p class="text-muted fs-tiny mb-0">Maximum 10 files, 5MB each • Total max: 20MB</p>
                                                            </div>
                                                        </div>
                                                        <input type="file" class="form-control" 
                                                               id="client_attachments" name="client_attachment[]" 
                                                               multiple>
                                                        <div class="mt-2" id="clientFileList"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- SECTION 3: EVENT INFORMATION -->
                                    <div class="mb-5">
                                        <h6 class="section-title mb-4">
                                            <i class="bx bx-calendar text-primary me-2"></i>
                                            Event Information
                                            <small class="text-muted fs-6 ms-2">(Will be saved to Events table)</small>
                                        </h6>
                                        <div class="row g-4">
                                            <!-- Event Date -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <input type="date" 
                                                           class="form-control shadow-sm" 
                                                           name="event_date" 
                                                           id="event_date"
                                                           required>
                                                    <label for="event_date" class="form-label">
                                                        Event Date <span class="text-danger">*</span>
                                                    </label>
                                                    <div class="invalid-feedback">Please select the event date</div>
                                                    <div class="form-text ms-1">Select the date of the event</div>
                                                </div>
                                            </div>

                                            <!-- Event Name -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <input type="text" 
                                                           class="form-control shadow-sm" 
                                                           name="event_name" 
                                                           id="event_name"
                                                           placeholder="Event Name"
                                                           required>
                                                    <label for="event_name" class="form-label">
                                                        Event Name <span class="text-danger">*</span>
                                                    </label>
                                                    <div class="invalid-feedback">Please enter the event name</div>
                                                    <div class="form-text ms-1">e.g., Wedding Ceremony, Corporate Meeting</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- SECTION 4: VENUE DETAILS -->
                                    <div class="mb-5">
                                        <h6 class="section-title mb-4">
                                            <i class="bx bx-map text-primary me-2"></i>
                                            Venue Details
                                        </h6>
                                        <div class="row g-4">
                                            <!-- Venue Address -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <textarea class="form-control shadow-sm" 
                                                              name="venu_address" 
                                                              id="venu_address" 
                                                              placeholder="Venue Address"
                                                              style="height: 100px;"
                                                              required></textarea>
                                                    <label for="venu_address" class="form-label">
                                                        Venue Address <span class="text-danger">*</span>
                                                    </label>
                                                    <div class="invalid-feedback">Please enter the venue address</div>
                                                    <div class="form-text ms-1">Complete address of the event venue</div>
                                                    <div class="character-count mt-1">
                                                        <small class="text-muted"><span id="venueAddressCount">0</span>/300 characters</small>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Venue Contact -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <input type="text" 
                                                           class="form-control shadow-sm" 
                                                           name="venu_contact" 
                                                           id="venu_contact"
                                                           placeholder="Venue Contact">
                                                    <label for="venu_contact" class="form-label">Venue Contact</label>
                                                    <div class="form-text ms-1">Contact person or number at the venue</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- SECTION 5: EVENT DETAILS -->
                                    <div class="mb-5">
                                        <h6 class="section-title mb-4">
                                            <i class="bx bx-detail text-primary me-2"></i>
                                            Event Details
                                        </h6>
                                        <div class="row g-4">
                                            <!-- Requirements -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <input type="text" 
                                                           class="form-control shadow-sm" 
                                                           name="requirements" 
                                                           id="requirements"
                                                           placeholder="Requirements">
                                                    <label for="requirements" class="form-label">Requirements</label>
                                                    <div class="form-text ms-1">e.g., Sound system, Catering, Decorations</div>
                                                </div>
                                            </div>

                                            <!-- Model/Type -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <input type="text" 
                                                           class="form-control shadow-sm" 
                                                           name="model" 
                                                           id="model"
                                                           placeholder="Model/Type">
                                                    <label for="model" class="form-label">Model/Type</label>
                                                    <div class="form-text ms-1">e.g., Corporate, Wedding, Birthday</div>
                                                </div>
                                            </div>

                                            <!-- Description -->
                                            <div class="col-12">
                                                <div class="form-floating">
                                                    <textarea class="form-control shadow-sm" 
                                                              name="description" 
                                                              id="description" 
                                                              placeholder="Event Description"
                                                              style="height: 120px;"></textarea>
                                                    <label for="description" class="form-label">Event Description</label>
                                                    <div class="form-text ms-1">Detailed description of the event</div>
                                                    <div class="character-count mt-1">
                                                        <small class="text-muted"><span id="descriptionCount">0</span>/500 characters</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- SECTION 6: EVENT MEDIA & STATUS -->
                                    <div class="mb-4">
                                        <h6 class="section-title mb-4">
                                            <i class="bx bx-images text-primary me-2"></i>
                                            Event Media & Status
                                            <small class="text-muted fs-6 ms-2">(Will be saved to Events table)</small>
                                        </h6>
                                        <div class="row g-4">
                                            <!-- Event Image URL -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <input type="url" 
                                                           class="form-control shadow-sm" 
                                                           name="image_url" 
                                                           id="image_url"
                                                           placeholder="Image URL">
                                                    <label for="image_url" class="form-label">Event Image URL</label>
                                                    <div class="form-text ms-1">URL of event image or reference photo</div>
                                                </div>
                                            </div>

                                            <!-- Event Location URL -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <input type="url" 
                                                           class="form-control shadow-sm" 
                                                           name="location_url" 
                                                           id="location_url"
                                                           placeholder="Location URL">
                                                    <label for="location_url" class="form-label">Google Maps URL</label>
                                                    <div class="form-text ms-1">Paste Google Maps embed or share URL</div>
                                                </div>
                                            </div>

                                            <!-- Event Status -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <select class="form-select shadow-sm" 
                                                            name="status" 
                                                            id="status"
                                                            required>
                                                        <option value="">Select status...</option>
                                                        <option value="pending">Pending</option>
                                                        <option value="confirmed">Confirmed</option>
                                                        <option value="completed">Completed</option>
                                                        <option value="cancelled">Cancelled</option>
                                                    </select>
                                                    <label for="status" class="form-label">
                                                        Event Status <span class="text-danger">*</span>
                                                    </label>
                                                    <div class="invalid-feedback">Please select event status</div>
                                                    <div class="form-text ms-1">Current status of the event</div>
                                                </div>
                                            </div>

                                            <!-- Event Attachment -->
                                            <div class="col-md-6">
                                                <div class="card border-dashed h-100">
                                                    <div class="card-body text-center p-4">
                                                        <div class="avatar avatar-xl mx-auto mb-3">
                                                            <div class="avatar-initial bg-light-primary rounded-circle">
                                                                <i class="bx bx-paperclip text-primary fs-4"></i>
                                                            </div>
                                                        </div>
                                                        <h6 class="mb-2">Event Attachment</h6>
                                                        <p class="text-muted fs-tiny mb-3">Images, PDF, Word • Max 5MB</p>
                                                        <div class="d-grid">
                                                            <input type="file" class="form-control" 
                                                                   id="event_attachment" name="event_attachment" 
                                                                   accept="image/*,.pdf,.doc,.docx">
                                                            <label for="event_attachment" class="btn btn-outline-primary btn-sm mt-2">
                                                                <i class="bx bx-upload me-1"></i> Choose File
                                                            </label>
                                                        </div>
                                                        <div id="eventFilePreview" class="mt-3 d-none">
                                                            <img src="" class="img-thumbnail rounded" style="max-height: 100px;">
                                                            <small class="d-block mt-1" id="eventFileName"></small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Form Actions -->
                                <div class="card-footer bg-transparent border-top p-4">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <a href="events.php" class="btn btn-label-secondary btn-hover-lift">
                                            <i class="bx bx-x me-1"></i> Cancel
                                        </a>
                                        <div>
                                            <button type="reset" class="btn btn-outline-primary btn-hover-lift me-2">
                                                <i class="bx bx-reset me-1"></i> Reset Form
                                            </button>
                                            <button type="submit" class="btn btn-primary btn-hover-lift px-4" id="submitBtn">
                                                <i class="text-white bx bx-save me-1"></i> Save Event & Client
                                                <span class="spinner-border spinner-border-sm d-none ms-1" role="status" aria-hidden="true" id="loadingSpinner"></span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <!-- / Content wrapper -->

                <!-- Footer -->
                <?php include_once('./include/footer.php'); ?>
            </div>
        </div>

        <!-- Overlay -->
        <div class="layout-overlay layout-menu-toggle"></div>
        <div class="drag-target"></div>
    </div>
    <!-- / Layout wrapper -->

    <?php include_once('./include/script.php'); ?>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('eventForm');
        const submitBtn = document.getElementById('submitBtn');
        const loadingSpinner = document.getElementById('loadingSpinner');
        
        // Form validation
        (function () {
            'use strict'
            
            var forms = document.querySelectorAll('.needs-validation')
            
            Array.prototype.slice.call(forms)
                .forEach(function (form) {
                    form.addEventListener('submit', function (event) {
                        if (!form.checkValidity()) {
                            event.preventDefault()
                            event.stopPropagation()
                        }
                        
                        form.classList.add('was-validated')
                    }, false)
                })
        })()
        
        // Character counters for all textareas
        const textareas = {
            'client_address': 200,
            'client_note': 500,
            'venu_address': 300,
            'description': 500
        };
        
        Object.entries(textareas).forEach(([id, maxLength]) => {
            const textarea = document.getElementById(id);
            const counter = document.getElementById(id + 'Count');
            
            if (textarea && counter) {
                textarea.addEventListener('input', function() {
                    const length = this.value.length;
                    counter.textContent = length;
                    
                    if (length > maxLength) {
                        this.value = this.value.substring(0, maxLength);
                        counter.textContent = maxLength;
                    }
                    
                    // Color coding
                    if (length > maxLength * 0.9) {
                        counter.style.color = '#dc3545';
                    } else if (length > maxLength * 0.75) {
                        counter.style.color = '#ffc107';
                    } else {
                        counter.style.color = '#6c757d';
                    }
                });
                
                // Initialize
                textarea.dispatchEvent(new Event('input'));
            }
        });
        
        // CLIENT FILES HANDLING
        
        // Client Profile Picture Preview
        const clientPicInput = document.getElementById('client_pic');
        const clientPicPreview = document.getElementById('clientPicPreview');
        
        clientPicInput.addEventListener('change', function(e) {
            const file = this.files[0];
            if (file) {
                // Validate size (5MB)
                const maxSize = 5 * 1024 * 1024;
                if (file.size > maxSize) {
                    showToast('Error: Profile picture size exceeds 5MB limit.', 'error');
                    this.value = '';
                    return;
                }
                
                // Validate type
                if (!file.type.startsWith('image/')) {
                    showToast('Error: Please select a valid image file.', 'error');
                    this.value = '';
                    return;
                }
                
                // Preview image
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = clientPicPreview.querySelector('img');
                    img.src = e.target.result;
                    clientPicPreview.classList.remove('d-none');
                };
                reader.readAsDataURL(file);
            } else {
                clientPicPreview.classList.add('d-none');
            }
        });
        
        // Client Document File Preview
        const clientFileInput = document.getElementById('client_file');
        const clientFilePreview = document.getElementById('clientFilePreview');
        const clientFileName = document.getElementById('clientFileName');
        
        clientFileInput.addEventListener('change', function(e) {
            const file = this.files[0];
            if (file) {
                // Validate size (5MB)
                const maxSize = 5 * 1024 * 1024;
                if (file.size > maxSize) {
                    showToast('Error: Document file size exceeds 5MB limit.', 'error');
                    this.value = '';
                    return;
                }
                
                // Validate type
                const validTypes = ['.pdf', '.doc', '.docx', '.txt'];
                const fileExt = '.' + file.name.split('.').pop().toLowerCase();
                if (!validTypes.includes(fileExt)) {
                    showToast('Error: Please select a valid document (PDF, DOC, DOCX, TXT).', 'error');
                    this.value = '';
                    return;
                }
                
                // Show preview
                clientFileName.textContent = file.name;
                clientFilePreview.classList.remove('d-none');
            } else {
                clientFilePreview.classList.add('d-none');
            }
        });
        
        // Client Multiple Attachments
        const clientAttachmentsInput = document.getElementById('client_attachments');
        const clientFileList = document.getElementById('clientFileList');
        
        clientAttachmentsInput.addEventListener('change', function(e) {
            const files = e.target.files;
            
            if (files.length > 0) {
                // Validate number of files
                if (files.length > 10) {
                    showToast('Error: Maximum 10 files allowed for client attachments.', 'error');
                    this.value = '';
                    clientFileList.innerHTML = '';
                    return;
                }
                
                let totalSize = 0;
                let maxTotalSize = 20 * 1024 * 1024; // 20MB
                
                let html = '<div class="mt-3"><h6 class="mb-2">Selected Client Files:</h6><div class="list-group">';
                for (let i = 0; i < files.length; i++) {
                    const file = files[i];
                    const size = (file.size / 1024).toFixed(2);
                    totalSize += file.size;
                    
                    // Validate individual file size
                    if (file.size > 5 * 1024 * 1024) {
                        showToast(`Error: File "${file.name}" exceeds 5MB limit.`, 'error');
                        this.value = '';
                        clientFileList.innerHTML = '';
                        return;
                    }
                    
                    html += `
                        <div class="list-group-item list-group-item-action">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="bx bx-file me-2"></i>
                                    <span>${file.name}</span>
                                </div>
                                <span class="badge bg-light text-dark">${size} KB</span>
                            </div>
                        </div>
                    `;
                }
                
                // Validate total size
                if (totalSize > maxTotalSize) {
                    showToast('Error: Total client attachments size exceeds 20MB limit.', 'error');
                    this.value = '';
                    clientFileList.innerHTML = '';
                    return;
                }
                
                html += '</div></div>';
                clientFileList.innerHTML = html;
            } else {
                clientFileList.innerHTML = '';
            }
        });
        
        // EVENT FILES HANDLING
        
        // Event Attachment Preview
        const eventAttachmentInput = document.getElementById('event_attachment');
        const eventFilePreview = document.getElementById('eventFilePreview');
        const eventFileName = document.getElementById('eventFileName');
        
        eventAttachmentInput.addEventListener('change', function(e) {
            const file = this.files[0];
            if (file) {
                // Validate size (5MB)
                const maxSize = 5 * 1024 * 1024;
                if (file.size > maxSize) {
                    showToast('Error: Event attachment size exceeds 5MB limit.', 'error');
                    this.value = '';
                    return;
                }
                
                // Validate type
                const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
                if (!validTypes.includes(file.type) && !file.type.startsWith('image/')) {
                    showToast('Error: Please select a valid file (Image, PDF, or Word document).', 'error');
                    this.value = '';
                    return;
                }
                
                // Preview image if it's an image
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const img = eventFilePreview.querySelector('img');
                        img.src = e.target.result;
                        eventFileName.textContent = file.name;
                        eventFilePreview.classList.remove('d-none');
                    };
                    reader.readAsDataURL(file);
                } else {
                    // For non-image files
                    eventFilePreview.innerHTML = `
                        <div class="avatar avatar-lg mx-auto mb-2">
                            <div class="avatar-initial bg-light-info rounded-circle">
                                <i class="bx bx-file text-info fs-3"></i>
                            </div>
                        </div>
                        <small class="d-block mt-1">${file.name}</small>
                    `;
                    eventFilePreview.classList.remove('d-none');
                }
            } else {
                eventFilePreview.classList.add('d-none');
            }
        });
        
        // Phone number formatting for client phone
        const clientPhoneInput = document.getElementById('client_phone');
        clientPhoneInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 10) {
                value = value.substring(0, 10);
            }
            e.target.value = value;
        });
        
        // Set minimum date to today for event date
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('event_date').min = today;
        
        // Form submission
        form.addEventListener('submit', function(e) {
            // Show loading spinner
            submitBtn.disabled = true;
            loadingSpinner.classList.remove('d-none');
            
            // Validate all file sizes
            const filesToValidate = [
                { input: clientPicInput, name: 'Client profile picture' },
                { input: clientFileInput, name: 'Client document' },
                { input: eventAttachmentInput, name: 'Event attachment' }
            ];
            
            // Validate individual file sizes
            for (const fileItem of filesToValidate) {
                if (fileItem.input.files.length > 0) {
                    const fileSize = fileItem.input.files[0].size;
                    if (fileSize > 5 * 1024 * 1024) {
                        e.preventDefault();
                        showToast(`${fileItem.name} size must be less than 5MB`, 'error');
                        submitBtn.disabled = false;
                        loadingSpinner.classList.add('d-none');
                        return false;
                    }
                }
            }
            
            // Validate client attachments
            if (clientAttachmentsInput.files.length > 0) {
                let totalSize = 0;
                for (let i = 0; i < clientAttachmentsInput.files.length; i++) {
                    totalSize += clientAttachmentsInput.files[i].size;
                }
                
                if (totalSize > 20 * 1024 * 1024) {
                    e.preventDefault();
                    showToast('Total client attachments size must be less than 20MB', 'error');
                    submitBtn.disabled = false;
                    loadingSpinner.classList.add('d-none');
                    return false;
                }
            }
            
            return true;
        });
        
        // Toast notification function
        function showToast(message, type = 'info') {
            const toastContainer = document.createElement('div');
            toastContainer.className = 'position-fixed bottom-0 end-0 p-3';
            toastContainer.style.zIndex = '1050';
            
            const toastId = 'toast-' + Date.now();
            const bgClass = type === 'error' ? 'bg-danger' : type === 'success' ? 'bg-success' : 'bg-info';
            
            toastContainer.innerHTML = `
                <div id="${toastId}" class="toast show" role="alert">
                    <div class="toast-header ${bgClass} text-white">
                        <i class="bx ${type === 'error' ? 'bx-error' : type === 'success' ? 'bx-check-circle' : 'bx-info-circle'} me-2"></i>
                        <strong class="me-auto">${type === 'error' ? 'Error' : type === 'success' ? 'Success' : 'Info'}</strong>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
                    </div>
                    <div class="toast-body">
                        ${message}
                    </div>
                </div>
            `;
            
            document.body.appendChild(toastContainer);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                const toast = document.getElementById(toastId);
                if (toast) {
                    toast.remove();
                }
                toastContainer.remove();
            }, 5000);
        }
    });
    </script>
    
    <style>
        :root {
            --primary-gradient: linear-gradient(270deg, rgb(242 136 150) -10%, var(--bs-primary) 100%);
        }
        
        .bg-gradient-primary {
            background: var(--primary-gradient) !important;
        }
        
        .form-floating > .form-control:focus,
        .form-floating > .form-control:not(:placeholder-shown) {
            padding-top: 1.625rem;
            padding-bottom: 0.625rem;
        }
        
        .form-floating > label {
            transition: all 0.2s ease;
        }
        
        .form-control, .form-select {
            border: 2px solid #e0e0e0;
            transition: all 0.3s ease;
            border-radius: 0.5rem;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--bs-primary);
            box-shadow: 0 0 0 0.25rem var(--bs-primary);
        }
        
        .card {
            border: none;
            border-radius: 1rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-2px);
        }
        
        .card.border-dashed {
            border: 2px dashed #dee2e6 !important;
            background: #f8f9fa;
        }
        
        .btn-hover-lift {
            transition: all 0.3s ease;
        }
        
        .btn-hover-lift:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px var(--bs-primary);
        }
        
        .avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .avatar-initial {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .bg-light-primary {
            background-color: var(--bs-primary) !important;
        }
        
        .bg-light-info {
            background-color: #17a2b8 !important;
        }
        
        .bg-light-warning {
            background-color: #ffc107 !important;
        }
        
        .border-dashed {
            border-style: dashed !important;
        }
        
        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--bs-primary);
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #f0f2f5;
            margin-bottom: 1.5rem;
            position: relative;
        }
        
        .section-title small {
            font-size: 0.85rem;
            font-weight: normal;
        }
        
        .character-count {
            text-align: right;
            font-size: 0.85rem;
        }
        
        .list-group-item {
            border-radius: 0.5rem !important;
            margin-bottom: 0.5rem;
            border: 1px solid #e0e0e0;
        }
        
        /* Floating label focus state */
        .form-floating.focused label {
            color: var(--bs-primary);
            transform: scale(0.85) translateY(-0.5rem) translateX(0.15rem);
        }

        .bx{
            color: var(--bs-primary);
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .card-body {
                padding: 1.5rem !important;
            }
            
            .page-header {
                padding: 1rem !important;
            }
            
            .d-flex.justify-content-between {
                flex-direction: column;
                gap: 1rem;
            }
            
            .d-flex.justify-content-between > div {
                width: 100%;
                display: flex;
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .btn {
                width: 100%;
                margin-bottom: 0.5rem;
            }
            
            .form-floating > .form-control {
                padding: 1rem 0.75rem;
            }
        }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }
        
        /* Form section spacing */
        .mb-5 {
            margin-bottom: 2.5rem !important;
        }
        
        .mb-4 {
            margin-bottom: 2rem !important;
        }
        
        .g-4 {
            --bs-gutter-x: 1.5rem;
            --bs-gutter-y: 1.5rem;
        }
       
        /* Section divider */
        .section-divider {
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--bs-primary), transparent);
            margin: 2rem 0;
        }
    </style>
</body>
</html>