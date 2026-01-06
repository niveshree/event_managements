<?php
require_once './functions/auth.php';
require_once './functions/event_crud.php';
require_once './functions/client_crud.php';

requireLogin();

$eventCRUD = new EventCRUD();
$clientCRUD = new ClientCrud();

$id = $_GET['id'] ?? "";
$message = '';

if ($id == '') {
    header("Location: events.php");
    exit;
}

// Get event details
$event = $eventCRUD->getEventById($id);
if (!$event) {
    header("Location: events.php");
    exit;
}

// Get client details if client_id exists
$client = null;
if (!empty($event['client_id'])) {
    $client = $clientCRUD->getClientByIdSimple($event['client_id']);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Check if we're updating client info too
        $updateClient = isset($_POST['update_client']) && $_POST['update_client'] == '1';
        
        if ($updateClient && !empty($event['client_id'])) {
            $clientFiles = [];
            if (!empty($_FILES['client_pic']['name'])) {
                $clientFiles['pic'] = $_FILES['client_pic'];
            }
            if (!empty($_FILES['client_file']['name'])) {
                $clientFiles['file'] = $_FILES['client_file'];
            }
            if (!empty($_FILES['client_attachment']['name'][0])) {
                $clientFiles['attachment'] = $_FILES['client_attachment'];
            }
            
            // Combine title and name
            $clientTitle = $_POST['client_title'] ?? '';
            $clientName = $_POST['client_name'] ?? '';
            $fullClientName = trim($clientTitle . ' ' . $clientName);
            
            $clientData = [
                'name' => $fullClientName,
                'title' => $clientTitle, // ADD TITLE HERE
                'phone' => $_POST['client_phone'] ?? "",
                'email' => $_POST['client_email'] ?? "",
                'address' => $_POST['client_address'] ?? "",
                'location' => $_POST['client_location'] ?? "",
                'url' => $_POST['client_url'] ?? "",
                'note' => $_POST['client_note'] ?? "",
            ];
            
            $clientResult = $clientCRUD->updateClientSimple($event['client_id'], $clientData, $clientFiles);
            
            if (!$clientResult['success']) {
                throw new Exception("Failed to update client: " . $clientResult['message']);
            }
        }
        
        // 2. SECOND: Update Event
        $file_name = $event['attachment'] ?? null;

        if (isset($_FILES['event_attachment']) && $_FILES['event_attachment']['error'] === UPLOAD_ERR_OK) {
            if ($event['attachment']) {
                $eventCRUD->deleteAttachment($event['attachment']);
            }
            $file_name = $eventCRUD->uploadAttachment($_FILES['event_attachment']);
        }

        $eventData = [
            'event_date' => $_POST['event_date'] ?? "",
            'event_name' => $_POST['event_name'] ?? "",
            'client_name' => $fullClientName, // USE FULL NAME WITH TITLE
            'client_id' => $event['client_id'] ?? null,
            'mobile' => $_POST['mobile'] ?? "",
            'address' => $_POST['address'] ?? "",
            'email' => $_POST['email'] ?? "",
            'venu_address' => $_POST['venu_address'] ?? "",
            'venu_contact' => $_POST['venu_contact'] ?? "",
            'requirements' => $_POST['requirements'] ?? "",
            'description' => $_POST['description'] ?? "",
            'model' => $_POST['model'] ?? "",
            'image_url' => $_POST['image_url'] ?? "",
            'location_url' => $_POST['location_url'] ?? "",
            'status' => $_POST['status'] ?? "",
        ];

        $result = $eventCRUD->updateEvent($id, $eventData, $file_name);
        
        if ($result) {
            // Store success message
            $_SESSION['success_message'] = '✅ Event updated successfully!' . ($updateClient ? ' (Client also updated)' : '');
            $_SESSION['message_type'] = 'success';
            
            // Redirect to events page
            header("Location: events.php");
            exit;
        } else {
            $message = '<div class="alert alert-danger">Failed to update event. Please try again.</div>';
        }
        
    } catch (Exception $e) {
        $message = '<div class="alert alert-danger">' . htmlspecialchars($e->getMessage()) . '</div>';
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
                            <div class="bg-gradient-warning rounded-4 p-4 p-md-5 position-relative overflow-hidden">
                               
                                <div class="row align-items-center position-relative">
                                    <div class="col-lg-8">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="avatar avatar-lg me-3">
                                                <div class="avatar-initial bg-white text-warning rounded-3 shadow-sm">
                                                    <i class="bx bx-edit fs-4"></i>
                                                </div>
                                            </div>
                                            <div>
                                                <h3 class="text-white mb-1">Edit Event & Client</h3>
                                                <p class="text-white opacity-75 mb-0">Update event and client information</p>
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
                                                <li class="breadcrumb-item">
                                                    <a href="view_event.php?id=<?= $id ?>" class="text-white opacity-75">View Event</a>
                                                </li>
                                                <li class="breadcrumb-item active text-white">Edit Event & Client</li>
                                            </ol>
                                        </nav>
                                    </div>
                                    <div class="col-lg-4 text-lg-end mt-4 mt-lg-0">
                                        <a href="view_event.php?id=<?= $id ?>" class="btn btn-light btn-hover-lift shadow-sm me-2">
                                            <i class="bx bx-show me-2"></i>View Event
                                        </a>
                                        <a href="events.php" class="btn btn-outline-light btn-hover-lift shadow-sm">
                                            <i class="bx bx-arrow-back me-2"></i>Back to Events
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php echo $message; ?>

                        <!-- Main Form Card -->
                        <div class="card shadow-sm border-0 overflow-hidden mb-4">
                            <div class="card-header bg-transparent border-bottom p-4">
                                <div class="d-flex align-items-center justify-content-between">
                                    <h5 class="mb-0">
                                        <i class="bx bx-calendar-edit text-warning me-2"></i>
                                        Event Information - <?= htmlspecialchars($event['event_name'] ?? 'Event') ?>
                                    </h5>
                                    <span class="badge bg-light text-dark border">
                                        <i class="bx bx-asterisk text-danger fs-tiny"></i> Required fields
                                    </span>
                                </div>
                            </div>
                            
                            <form action="<?php echo $_SERVER['PHP_SELF'] ?>?id=<?= $id ?>" method="POST" enctype="multipart/form-data" id="eventForm" class="needs-validation" novalidate>
                                <input type="hidden" name="update_client" value="1">
                                
                                <div class="card-body p-4">
                                    
                                    <!-- SECTION 1: CLIENT INFORMATION -->
                                    <div class="mb-5">
                                        <div class="d-flex align-items-center justify-content-between mb-4">
                                            <h6 class="section-title mb-0">
                                                <i class="bx bx-user-circle text-warning me-2"></i>
                                                Client Information
                                            </h6>
                                            <?php if ($client): ?>
                                            <span class="badge bg-success">Client ID: <?= $client['id'] ?></span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="alert alert-info border-info bg-info bg-opacity-10 mb-4">
                                            <div class="d-flex align-items-center">
                                                <i class="bx bx-info-circle me-2"></i>
                                                <div>
                                                    <small>Client information is linked to this event. Changes here will update the client record.</small>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="row g-4">
                                            <!-- Client Name with Title -->
                                            <div class="col-md-6">
                                                <div class="row">
                                                    <div class="col-4">
                                                        <div class="form-floating">
                                                            <?php
                                                            // Extract title and name from existing data
                                                            $existingName = $client['name'] ?? $event['client_name'] ?? '';
                                                            $title = '';
                                                            $name = $existingName;
                                                            
                                                            // Check if name starts with a title
                                                            $titles = ['Mr.', 'Mrs.', 'Miss', 'Ms.', 'Dr.', 'Prof.'];
                                                            foreach ($titles as $t) {
                                                                if (strpos($existingName, $t . ' ') === 0) {
                                                                    $title = $t;
                                                                    $name = trim(substr($existingName, strlen($t)));
                                                                    break;
                                                                }
                                                            }
                                                            ?>
                                                            <select class="form-select shadow-sm" 
                                                                    name="client_title" 
                                                                    id="client_title">
                                                                <option value="">Title</option>
                                                                <option value="Mr." <?= $title == 'Mr.' ? 'selected' : '' ?>>Mr.</option>
                                                                <option value="Mrs." <?= $title == 'Mrs.' ? 'selected' : '' ?>>Mrs.</option>
                                                                <option value="Miss" <?= $title == 'Miss' ? 'selected' : '' ?>>Miss</option>
                                                                <option value="Ms." <?= $title == 'Ms.' ? 'selected' : '' ?>>Ms.</option>
                                                                <option value="Dr." <?= $title == 'Dr.' ? 'selected' : '' ?>>Dr.</option>
                                                                <option value="Prof." <?= $title == 'Prof.' ? 'selected' : '' ?>>Prof.</option>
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
                                                                value="<?= htmlspecialchars($name) ?>"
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
                                                           value="<?= htmlspecialchars($client['phone'] ?? $event['mobile'] ?? '') ?>"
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
                                                           value="<?= htmlspecialchars($client['email'] ?? $event['email'] ?? '') ?>"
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
                                                           placeholder="Location"
                                                           value="<?= htmlspecialchars($client['location'] ?? '') ?>">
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
                                                              required><?= htmlspecialchars($client['address'] ?? $event['address'] ?? '') ?></textarea>
                                                    <label for="client_address" class="form-label">
                                                        Full Address <span class="text-danger">*</span>
                                                    </label>
                                                    <div class="form-text ms-1">Complete address of the client</div>
                                                    <div class="character-count mt-1">
                                                        <small class="text-muted"><span id="clientAddressCount"><?= strlen($client['address'] ?? $event['address'] ?? '') ?></span>/200 characters</small>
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
                                                           placeholder="Google Maps URL"
                                                           value="<?= htmlspecialchars($client['url'] ?? '') ?>">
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
                                                              style="height: 100px;"><?= htmlspecialchars($client['note'] ?? '') ?></textarea>
                                                    <label for="client_note" class="form-label">Additional Notes</label>
                                                    <div class="form-text ms-1">Any additional information about the client</div>
                                                    <div class="character-count mt-1">
                                                        <small class="text-muted"><span id="clientNoteCount"><?= strlen($client['note'] ?? '') ?></span>/500 characters</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- SECTION 2: CLIENT FILES (Collapsible) -->
                                    <div class="mb-5">
                                        <div class="d-flex align-items-center justify-content-between mb-3">
                                            <h6 class="section-title mb-0">
                                                <i class="bx bx-paperclip text-warning me-2"></i>
                                                Client Files & Attachments
                                            </h6>
                                            <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="collapse" data-bs-target="#clientFilesSection">
                                                <i class="bx bx-chevron-down me-1"></i> Show/Hide
                                            </button>
                                        </div>
                                        
                                        <div class="collapse" id="clientFilesSection">
                                            <div class="alert alert-warning border-warning bg-warning bg-opacity-10 mb-4">
                                                <div class="d-flex align-items-center">
                                                    <i class="bx bx-info-circle me-2"></i>
                                                    <div>
                                                        <small>Client files are optional. Leave empty to keep existing files.</small>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="row g-4">
                                                <!-- Client Profile Picture -->
                                                <div class="col-md-6">
                                                    <div class="card border-dashed h-100">
                                                        <div class="card-body text-center p-4">
                                                            <div class="avatar avatar-xl mx-auto mb-3">
                                                                <div class="avatar-initial bg-light-warning rounded-circle">
                                                                    <i class="bx bx-camera text-warning fs-4"></i>
                                                                </div>
                                                            </div>
                                                            <h6 class="mb-2">Client Profile Picture</h6>
                                                            <p class="text-muted fs-tiny mb-3">JPG, PNG, GIF, WebP • Max 5MB</p>
                                                            
                                                            <?php if (!empty($client['picture'])): ?>
                                                            <div class="mb-3">
                                                                <label class="form-label d-block">Current Picture:</label>
                                                                <img src="<?= htmlspecialchars($client['picture']) ?>" 
                                                                     alt="Profile" 
                                                                     class="img-thumbnail rounded" 
                                                                     style="width: 80px; height: 80px; object-fit: cover;"
                                                                     onerror="this.onerror=null; this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iODAiIGhlaWdodD0iODAiIHZpZXdCb3g9IjAgMCA4MCA4MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3Qgd2lkdGg9IjgwIiBoZWlnaHQ9IjgwIiByeD0iOCIgZmlsbD0iI0YzRjRGNyIvPgo8cGF0aCBkPSJNNDAgNDBDNDUuNTIyOCA0MCA1MCAzNS41MjI4IDUwIDMwQzUwIDI0LjQ3NzIgNDUuNTIyOCAyMCA0MCAyMEMzNC40NzcyIDIwIDMwIDI0LjQ3NzIgMzAgMzBDMzAgMzUuNTIyOCAzNC40NzcyIDQwIDQwIDQwWiIgZmlsbD0iI0Q4REFFMSIvPgo8cGF0aCBkPSJNNDAgNDVDNTAuMTI1NCA0NSA1OC41IDM2LjYyNTQgNTguNSAyNi41QzU4LjUgMTYuMzc0NiA1MC4xMjU0IDggNDAgOEMyOS44NzQ2IDggMjEuNSAxNi4zNzQ2IDIxLjUgMjYuNUMyMS41IDM2LjYyNTQgMjkuODc0NiA0NSA0MCA0NVoiIGZpbGw9IiNDN0M5REIiLz4KPHBhdGggZD0iTTQ4Ljc1IDU1Ljc1SDU1VjY5LjI1QzU1IDcxLjMyODQgNTMuMzI4NCA3MyA1MS4yNSA3M0gyOC43NUMyNi42NzE2IDczIDI1IDcxLjMyODQgMjUgNjkuMjVWNTUuNzVIMzEuMjVDMzEuODI4NCA1NS43NSAzMi4zNTU3IDU1LjUxNjkgMzIuNzE3NSA1NS4xMDkyQzMzLjA3OTMgNTQuNzAxNiAzMy4yNSA1NC4xNjggMzMuMjUgNTMuNTkxN1Y1MS4yNUMzMy4yNSA1MC4xMTgzIDM0LjExODMgNDkuMjUgMzUuMjUgNDkuMjVINDQuNzVDNDUuODgxNyA0OS4yNSA0Ni43NSA1MC4xMTgzIDQ2Ljc1IDUxLjI1VjUzLjU5MTdDNDYuNzUgNTQuMTY4IDQ2LjkyMDcgNTQuNzAxNiA0Ny4yODI1IDU1LjEwOTJDNDcuNjQ0MyA1NS41MTY5IDQ4LjE3MTYgNTUuNzUgNDguNzUgNTUuNzVaIiBmaWxsPSIjQzdCOUQ5Ii8+Cjwvc3ZnPgo=';">
                                                            </div>
                                                            <?php endif; ?>
                                                            
                                                            <div class="d-grid">
                                                                <input type="file" class="form-control" 
                                                                       id="client_pic" name="client_pic" 
                                                                       accept="image/*">
                                                                <label for="client_pic" class="btn btn-outline-warning btn-sm mt-2">
                                                                    <i class="bx bx-upload me-1"></i> <?= empty($client['picture']) ? 'Choose Image' : 'Change Image' ?>
                                                                </label>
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
                                                            
                                                            <?php if (!empty($client['file'])): ?>
                                                            <div class="mb-3">
                                                                <label class="form-label d-block">Current Document:</label>
                                                                <div class="d-flex align-items-center justify-content-center">
                                                                    <i class="bx bx-file text-muted fs-4 me-2"></i>
                                                                    <div>
                                                                        <span class="d-block"><?= htmlspecialchars(basename($client['file'])) ?></span>
                                                                        <small class="text-muted">Click to download</small>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <?php endif; ?>
                                                            
                                                            <div class="d-grid">
                                                                <input type="file" class="form-control" 
                                                                       id="client_file" name="client_file" 
                                                                       accept=".pdf,.doc,.docx,.txt">
                                                                <label for="client_file" class="btn btn-outline-info btn-sm mt-2">
                                                                    <i class="bx bx-upload me-1"></i> <?= empty($client['file']) ? 'Choose Document' : 'Change Document' ?>
                                                                </label>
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
                                                            
                                                            <?php 
                                                            $attachments = [];
                                                            if ($client) {
                                                                $attachments = $clientCRUD->getAttachmentsByUserId($client['id']);
                                                            }
                                                            
                                                            if (!empty($attachments)): ?>
                                                            <div class="mb-3">
                                                                <label class="form-label d-block mb-2">Current Attachments:</label>
                                                                <div class="row g-2">
                                                                    <?php foreach ($attachments as $attachment): ?>
                                                                    <div class="col-md-4">
                                                                        <div class="d-flex align-items-center justify-content-between bg-light rounded p-2">
                                                                            <div class="d-flex align-items-center">
                                                                                <i class="bx bx-file text-muted me-2"></i>
                                                                                <small class="text-truncate" style="max-width: 150px;" title="<?= htmlspecialchars($attachment['original_name']) ?>">
                                                                                    <?= htmlspecialchars($attachment['original_name']) ?>
                                                                                </small>
                                                                            </div>
                                                                            <small class="text-muted">
                                                                                <?= round($attachment['file_size'] / 1024, 2) ?> KB
                                                                            </small>
                                                                        </div>
                                                                    </div>
                                                                    <?php endforeach; ?>
                                                                </div>
                                                            </div>
                                                            <?php endif; ?>
                                                            
                                                            <input type="file" class="form-control" 
                                                                   id="client_attachments" name="client_attachment[]" 
                                                                   multiple>
                                                            <div class="mt-2" id="clientFileList"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- SECTION 3: EVENT INFORMATION -->
                                    <div class="mb-5">
                                        <h6 class="section-title mb-4">
                                            <i class="bx bx-calendar text-warning me-2"></i>
                                            Event Information
                                        </h6>
                                        <div class="row g-4">
                                            <!-- Event Date -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <input type="date" 
                                                           class="form-control shadow-sm" 
                                                           name="event_date" 
                                                           id="event_date"
                                                           value="<?= htmlspecialchars($event['event_date'] ?? '') ?>"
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
                                                           value="<?= htmlspecialchars($event['event_name'] ?? '') ?>"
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

                                    <!-- SECTION 4: CONTACT INFORMATION (Auto-filled from client) -->
                                    <div class="mb-5">
                                        <h6 class="section-title mb-4">
                                            <i class="bx bx-phone text-warning me-2"></i>
                                            Contact Information for Event
                                        </h6>
                                        <div class="alert alert-info border-info bg-info bg-opacity-10 mb-4">
                                            <div class="d-flex align-items-center">
                                                <i class="bx bx-info-circle me-2"></i>
                                                <div>
                                                    <small>These fields are automatically filled from client information but can be overridden for this specific event.</small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row g-4">
                                            <!-- Mobile -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <input type="tel" 
                                                           class="form-control shadow-sm" 
                                                           name="mobile" 
                                                           id="mobile"
                                                           placeholder="Mobile Number"
                                                           value="<?= htmlspecialchars($event['mobile'] ?? '') ?>"
                                                           pattern="[0-9]{10}"
                                                           required>
                                                    <label for="mobile" class="form-label">
                                                        Mobile Number <span class="text-danger">*</span>
                                                    </label>
                                                    <div class="invalid-feedback">Please enter a valid 10-digit mobile number</div>
                                                    <div class="form-text ms-1">10 digits without spaces</div>
                                                </div>
                                            </div>

                                            <!-- Email -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <input type="email" 
                                                           class="form-control shadow-sm" 
                                                           name="email" 
                                                           id="email"
                                                           placeholder="Email Address"
                                                           value="<?= htmlspecialchars($event['email'] ?? '') ?>"
                                                           required>
                                                    <label for="email" class="form-label">
                                                        Email Address <span class="text-danger">*</span>
                                                    </label>
                                                    <div class="invalid-feedback">Please enter a valid email address</div>
                                                    <div class="form-text ms-1">client@example.com</div>
                                                </div>
                                            </div>

                                            <!-- Address -->
                                            <div class="col-12">
                                                <div class="form-floating">
                                                    <textarea class="form-control shadow-sm" 
                                                              name="address" 
                                                              id="address" 
                                                              placeholder="Client Address"
                                                              style="height: 100px;"
                                                              required><?= htmlspecialchars($event['address'] ?? '') ?></textarea>
                                                    <label for="address" class="form-label">
                                                        Client Address <span class="text-danger">*</span>
                                                    </label>
                                                    <div class="form-text ms-1">Enter the complete client address</div>
                                                    <div class="character-count mt-1">
                                                        <small class="text-muted"><span id="addressCount"><?= strlen($event['address'] ?? '') ?></span>/200 characters</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- SECTION 5: VENUE DETAILS -->
                                    <div class="mb-5">
                                        <h6 class="section-title mb-4">
                                            <i class="bx bx-map text-warning me-2"></i>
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
                                                              required><?= htmlspecialchars($event['venu_address'] ?? '') ?></textarea>
                                                    <label for="venu_address" class="form-label">
                                                        Venue Address <span class="text-danger">*</span>
                                                    </label>
                                                    <div class="invalid-feedback">Please enter the venue address</div>
                                                    <div class="form-text ms-1">Complete address of the event venue</div>
                                                    <div class="character-count mt-1">
                                                        <small class="text-muted"><span id="venueAddressCount"><?= strlen($event['venu_address'] ?? '') ?></span>/300 characters</small>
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
                                                           placeholder="Venue Contact"
                                                           value="<?= htmlspecialchars($event['venu_contact'] ?? '') ?>">
                                                    <label for="venu_contact" class="form-label">Venue Contact</label>
                                                    <div class="form-text ms-1">Contact person or number at the venue</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- SECTION 6: EVENT DETAILS -->
                                    <div class="mb-5">
                                        <h6 class="section-title mb-4">
                                            <i class="bx bx-detail text-warning me-2"></i>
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
                                                           placeholder="Requirements"
                                                           value="<?= htmlspecialchars($event['requirements'] ?? '') ?>">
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
                                                           placeholder="Model/Type"
                                                           value="<?= htmlspecialchars($event['model'] ?? '') ?>">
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
                                                              style="height: 120px;"><?= htmlspecialchars($event['description'] ?? '') ?></textarea>
                                                    <label for="description" class="form-label">Event Description</label>
                                                    <div class="form-text ms-1">Detailed description of the event</div>
                                                    <div class="character-count mt-1">
                                                        <small class="text-muted"><span id="descriptionCount"><?= strlen($event['description'] ?? '') ?></span>/500 characters</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- SECTION 7: EVENT MEDIA & STATUS -->
                                    <div class="mb-4">
                                        <h6 class="section-title mb-4">
                                            <i class="bx bx-images text-warning me-2"></i>
                                            Event Media & Status
                                        </h6>
                                        <div class="row g-4">
                                            <!-- Event Image URL -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <input type="url" 
                                                           class="form-control shadow-sm" 
                                                           name="image_url" 
                                                           id="image_url"
                                                           placeholder="Image URL"
                                                           value="<?= htmlspecialchars($event['image_url'] ?? '') ?>">
                                                    <label for="image_url" class="form-label">Event Image URL</label>
                                                    <div class="form-text ms-1">URL of event image or reference photo</div>
                                                </div>
                                                <?php if (!empty($event['image_url'])): ?>
                                                <div class="mt-3">
                                                    <label class="form-label d-block">Current Image:</label>
                                                    <img src="<?= htmlspecialchars($event['image_url']) ?>" 
                                                         alt="Event Image" 
                                                         class="img-thumbnail rounded border-warning"
                                                         style="max-height: 150px; max-width: 100%; object-fit: cover;"
                                                         onerror="this.style.display='none';">
                                                </div>
                                                <?php endif; ?>
                                            </div>

                                            <!-- Event Location URL -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <input type="url" 
                                                           class="form-control shadow-sm" 
                                                           name="location_url" 
                                                           id="location_url"
                                                           placeholder="Location URL"
                                                           value="<?= htmlspecialchars($event['location_url'] ?? '') ?>">
                                                    <label for="location_url" class="form-label">Google Maps URL</label>
                                                    <div class="form-text ms-1">Paste Google Maps embed or share URL</div>
                                                </div>
                                                <?php if (!empty($event['location_url'])): ?>
                                                <div class="mt-3">
                                                    <label class="form-label d-block">Map Preview:</label>
                                                    <div class="border rounded" style="height: 150px; overflow: hidden;">
                                                        <iframe src="<?= htmlspecialchars($event['location_url']) ?>" 
                                                                width="100%" 
                                                                height="100%" 
                                                                style="border:0;" 
                                                                allowfullscreen 
                                                                loading="lazy" 
                                                                referrerpolicy="no-referrer-when-downgrade">
                                                        </iframe>
                                                    </div>
                                                </div>
                                                <?php endif; ?>
                                            </div>

                                            <!-- Event Status -->
                                            <div class="col-md-6">
                                                <div class="form-floating">
                                                    <select class="form-select shadow-sm" 
                                                            name="status" 
                                                            id="status"
                                                            required>
                                                        <option value="">Select status...</option>
                                                        <option value="pending" <?= ($event['status'] ?? '') == 'pending' ? 'selected' : '' ?>>Pending</option>
                                                        <option value="confirmed" <?= ($event['status'] ?? '') == 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                                        <option value="completed" <?= ($event['status'] ?? '') == 'completed' ? 'selected' : '' ?>>Completed</option>
                                                        <option value="cancelled" <?= ($event['status'] ?? '') == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                                    </select>
                                                    <label for="status" class="form-label">
                                                        Status <span class="text-danger">*</span>
                                                    </label>
                                                    <div class="invalid-feedback">Please select event status</div>
                                                    <div class="form-text ms-1">
                                                        Current status: 
                                                        <span class="badge <?php 
                                                            $statusColor = 'bg-secondary';
                                                            if (isset($event['status'])) {
                                                                switch($event['status']) {
                                                                    case 'pending': $statusColor = 'bg-secondary text-dark'; break;
                                                                    case 'ongoing': $statusColor = 'bg-info text-dark'; break;
                                                                    case 'confirmed': $statusColor = 'bg-warning'; break;
                                                                    case 'completed': $statusColor = 'bg-success'; break;
                                                                    case 'cancelled': $statusColor = 'bg-danger'; break;
                                                                }
                                                            }
                                                            echo $statusColor;
                                                        ?> ms-2">
                                                            <?= htmlspecialchars(ucfirst($event['status'] ?? 'Not set')) ?>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Event Attachment -->
                                            <div class="col-md-6">
                                                <div class="card border-dashed h-100">
                                                    <div class="card-body p-4">
                                                        <div class="d-flex align-items-start mb-4">
                                                            <div class="avatar avatar-xl me-3">
                                                                <div class="avatar-initial bg-light-warning rounded-circle">
                                                                    <i class="bx bx-paperclip text-warning fs-4"></i>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <h6 class="mb-1">Event Attachment</h6>
                                                                <p class="text-muted fs-tiny mb-0">Images, PDF, Word • Max 5MB</p>
                                                            </div>
                                                        </div>
                                                        
                                                        <!-- Current Attachment -->
                                                        <?php if (!empty($event['attachment'])): ?>
                                                        <div class="mb-3">
                                                            <label class="form-label d-block">Current Attachment:</label>
                                                            <div class="d-flex align-items-center justify-content-between bg-light rounded p-3">
                                                                <div class="d-flex align-items-center">
                                                                    <i class="bx bx-file text-muted fs-4 me-2"></i>
                                                                    <div>
                                                                        <span class="d-block"><?= htmlspecialchars($event['attachment']) ?></span>
                                                                        <small class="text-muted">Click to download</small>
                                                                    </div>
                                                                </div>
                                                                <div>
                                                                    <a href="uploads/<?= htmlspecialchars($event['attachment']) ?>" 
                                                                       target="_blank" 
                                                                       class="btn btn-sm btn-outline-warning me-1">
                                                                        <i class="bx bx-show"></i>
                                                                    </a>
                                                                    <a href="uploads/<?= htmlspecialchars($event['attachment']) ?>" 
                                                                       class="btn btn-sm btn-warning" 
                                                                       download>
                                                                        <i class="bx bx-download"></i>
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <?php endif; ?>
                                                        
                                                        <!-- New Attachment Upload -->
                                                        <div class="d-grid">
                                                            <input type="file" class="form-control" 
                                                                   id="event_attachment" name="event_attachment" 
                                                                   accept="image/*,.pdf,.doc,.docx">
                                                            <label for="event_attachment" class="btn btn-outline-warning btn-sm mt-2">
                                                                <i class="bx bx-upload me-1"></i> Choose New File
                                                            </label>
                                                        </div>
                                                        <div id="filePreview" class="mt-3 d-none">
                                                            <label class="form-label d-block">New File Preview:</label>
                                                            <img src="" class="img-thumbnail rounded border-success" style="max-height: 100px;">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Event Meta Information -->
                                    <div class="alert alert-warning border-warning bg-warning bg-opacity-10 mb-0">
                                        <div class="d-flex align-items-center">
                                            <i class="bx bx-info-circle me-2"></i>
                                            <div>
                                                <small>Event created: <?= date('d M Y, h:i A', strtotime($event['created_at'] ?? '')) ?></small><br>
                                                <small>Last updated: <?= date('d M Y, h:i A', strtotime($event['updated_at'] ?? '')) ?></small>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Form Actions -->
                                <div class="card-footer bg-transparent border-top p-4">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <a href="events.php" class="btn btn-label-secondary btn-hover-lift me-2">
                                                <i class="bx bx-x me-1"></i> Cancel
                                            </a>
                                            <a href="view_event.php?id=<?= $id ?>" class="btn btn-outline-warning btn-hover-lift">
                                                <i class="bx bx-show me-1"></i> View Event
                                            </a>
                                        </div>
                                        <div>
                                            <button type="reset" class="btn btn-outline-warning btn-hover-lift me-2">
                                                <i class="bx bx-reset me-1"></i> Reset Changes
                                            </button>
                                            <button type="submit" class="btn btn-warning btn-hover-lift px-4" id="submitBtn">
                                                <i class="bx bx-save me-1"></i> Update Event & Client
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
            'address': 200,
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
        
        // Auto-fill event contact fields when client info changes
        const clientPhoneInput = document.getElementById('client_phone');
        const clientEmailInput = document.getElementById('client_email');
        const clientAddressInput = document.getElementById('client_address');
        const eventPhoneInput = document.getElementById('mobile');
        const eventEmailInput = document.getElementById('email');
        const eventAddressInput = document.getElementById('address');
        
        // Auto-update event contact fields when client fields change
        [clientPhoneInput, clientEmailInput, clientAddressInput].forEach(input => {
            if (input) {
                input.addEventListener('blur', function() {
                    if (this.value && this.value.trim() !== '') {
                        if (this.id === 'client_phone' && eventPhoneInput && !eventPhoneInput.value) {
                            eventPhoneInput.value = this.value;
                        }
                        if (this.id === 'client_email' && eventEmailInput && !eventEmailInput.value) {
                            eventEmailInput.value = this.value;
                        }
                        if (this.id === 'client_address' && eventAddressInput && !eventAddressInput.value) {
                            eventAddressInput.value = this.value;
                        }
                    }
                });
            }
        });
        
        // File preview for event attachment
        const fileInput = document.getElementById('event_attachment');
        const filePreview = document.getElementById('filePreview');
        
        if (fileInput) {
            fileInput.addEventListener('change', function(e) {
                const file = this.files[0];
                if (file) {
                    // Validate size (5MB)
                    const maxSize = 5 * 1024 * 1024;
                    if (file.size > maxSize) {
                        showToast('Error: File size exceeds 5MB limit.', 'error');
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
                            filePreview.innerHTML = `
                                <label class="form-label d-block">New File Preview:</label>
                                <img src="${e.target.result}" class="img-thumbnail rounded border-success" style="max-height: 100px;">
                                <small class="d-block mt-1">${file.name}</small>
                            `;
                            filePreview.classList.remove('d-none');
                        };
                        reader.readAsDataURL(file);
                    } else {
                        // For non-image files
                        filePreview.innerHTML = `
                            <label class="form-label d-block">New File:</label>
                            <div class="avatar avatar-lg mx-auto mb-2">
                                <div class="avatar-initial bg-light-info rounded-circle">
                                    <i class="bx bx-file text-info fs-3"></i>
                                </div>
                            </div>
                            <small class="d-block mt-1">${file.name}</small>
                        `;
                        filePreview.classList.remove('d-none');
                    }
                } else {
                    filePreview.classList.add('d-none');
                }
            });
        }
        
        // Phone number formatting
        const phoneInputs = [clientPhoneInput, eventPhoneInput];
        phoneInputs.forEach(input => {
            if (input) {
                input.addEventListener('input', function(e) {
                    let value = e.target.value.replace(/\D/g, '');
                    if (value.length > 10) {
                        value = value.substring(0, 10);
                    }
                    e.target.value = value;
                });
            }
        });
        
        // Client Multiple Attachments
        const clientAttachmentsInput = document.getElementById('client_attachments');
        const clientFileList = document.getElementById('clientFileList');
        
        if (clientAttachmentsInput) {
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
                    
                    let html = '<div class="mt-3"><h6 class="mb-2">New Client Files:</h6><div class="row g-2">';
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
                            <div class="col-12">
                                <div class="d-flex align-items-center justify-content-between bg-light rounded p-2">
                                    <div class="d-flex align-items-center">
                                        <i class="bx bx-file text-muted me-2"></i>
                                        <small class="text-truncate" style="max-width: 200px;">${file.name}</small>
                                    </div>
                                    <small class="text-muted">${size} KB</small>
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
        }
        
        // Form submission
        form.addEventListener('submit', function(e) {
            // Show loading spinner
            submitBtn.disabled = true;
            loadingSpinner.classList.remove('d-none');
            
            // Validate all file sizes
            const filesToValidate = [
                { input: document.getElementById('client_pic'), name: 'Client profile picture' },
                { input: document.getElementById('client_file'), name: 'Client document' },
                { input: fileInput, name: 'Event attachment' }
            ];
            
            // Validate individual file sizes
            for (const fileItem of filesToValidate) {
                if (fileItem.input && fileItem.input.files.length > 0) {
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
            if (clientAttachmentsInput && clientAttachmentsInput.files.length > 0) {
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
            --warning-gradient: linear-gradient(270deg, var(--bs-primary) -10%, var(--bs-primary) 100%);
        }
        
        .bg-gradient-warning {
            background: var(--warning-gradient) !important;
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
            box-shadow: 0 0 0 0.25rem rgba(245, 158, 11, 0.1);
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
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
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
        
        .bg-light-warning {
            background-color: rgba(245, 158, 11, 0.1) !important;
        }
        
        .bg-light-info {
            background-color: rgba(23, 162, 184, 0.1) !important;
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
        }
        
        .character-count {
            text-align: right;
            font-size: 0.85rem;
        }
        
        /* Floating label focus state */
        .form-floating.focused label {
            color: var(--bs-primary);
            transform: scale(0.85) translateY(-0.5rem) translateX(0.15rem);
        }
        
        .bx-edit{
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
    </style>
</body>
</html>