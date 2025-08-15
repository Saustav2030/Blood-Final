<?php
// We start the session to handle user login state. This must be at the very top.
session_start();
// We include the database connection file.
require_once 'config.php';

// If the user is not logged in, redirect them to the index page.
if (!isset($_SESSION['donor_id'])) {
    header("Location: index.php");
    exit();
}

// Get the logged-in donor's ID and details from the session.
$donor_id = $_SESSION['donor_id'];
$donor_name = $_SESSION['donor_name'];
$success_message = '';
$errors = [];

// --- LOGIC TO HANDLE INCOMING STATUS UPDATES (ACCEPT/DENY) ---
if (isset($_POST['update_status'])) {
    $request_id = (int)$_POST['request_id'];
    $new_status = $_POST['new_status'];

    // Validate the new status to ensure it's either 'Accepted' or 'Denied'
    if ($new_status === 'Accepted' || $new_status === 'Denied') {
        // Prepare a statement to update the status of a specific request
        // We also check that the request belongs to the logged-in donor to prevent unauthorized changes
        $stmt = $conn->prepare("UPDATE donor_requests SET status = ? WHERE id = ? AND donor_id = ?");
        $stmt->bind_param("sii", $new_status, $request_id, $donor_id);
        
        if ($stmt->execute()) {
            $success_message = "Request status updated successfully.";
        } else {
            $errors[] = "Failed to update status.";
        }
        $stmt->close();
    }
}

// --- LOGIC TO HANDLE OUTGOING REQUEST REMOVAL ---
if (isset($_POST['remove_request'])) {
    $request_id = (int)$_POST['request_id'];

    // Prepare a statement to delete the request
    // CRITICAL: We check that the request was made by the logged-in user to ensure they can only delete their own requests.
    $stmt = $conn->prepare("DELETE FROM donor_requests WHERE id = ? AND requester_name = ?");
    $stmt->bind_param("is", $request_id, $donor_name);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $success_message = "Your request has been successfully removed.";
        } else {
            $errors[] = "Could not remove the request. It may have already been processed.";
        }
    } else {
        $errors[] = "Failed to remove the request.";
    }
    $stmt->close();
}


// --- FETCH INCOMING REQUESTS ---
$incoming_requests_sql = "SELECT id, requester_name, requester_contact, message, request_date, status FROM donor_requests WHERE donor_id = ?";
$stmt_incoming = $conn->prepare($incoming_requests_sql);
$stmt_incoming->bind_param("i", $donor_id);
$stmt_incoming->execute();
$incoming_requests_result = $stmt_incoming->get_result();
$stmt_incoming->close();

// --- FETCH OUTGOING REQUESTS ---
$outgoing_requests_sql = "SELECT dr.id, d.full_name as donor_name, dr.message, dr.request_date, dr.status 
                          FROM donor_requests dr 
                          JOIN donors d ON dr.donor_id = d.id 
                          WHERE dr.requester_name = ?";
$stmt_outgoing = $conn->prepare($outgoing_requests_sql);
$stmt_outgoing->bind_param("s", $donor_name);
$stmt_outgoing->execute();
$outgoing_requests_result = $stmt_outgoing->get_result();
$stmt_outgoing->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Blood Requests - Blood Donor Directory</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <style>
        :root {
            --primary-color: #000000ff;
            --primary-dark-hover: #1e2124ff;
            --background-color: #000000ff;
            --surface-color: #cbcbcbff;
            --text-color: #4c4c4cff;
            --subtle-text-color: #ffffffff;
            --border-color: #000000ff;
            --font-family: 'Poppins', sans-serif;
            --border-radius: 8px;
            --shadow: 0 4px 15px rgba(0, 0, 0, 0.07);
            --status-pending: #007bff;
            --status-accepted: #28a745;
            --status-denied: #dc3545;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        
        body {
            font-family: var(--font-family);
            line-height: 1.6;
            color: var(--text-color);
            background-color: var(--background-color);
        }

        .container { max-width: 1100px; margin: auto; overflow: hidden; padding: 0 2rem; }

        /* Header Styles */
        .header { background: var(--surface-color); box-shadow: var(--shadow); position: fixed; width: 100%; top: 0; z-index: 1000; }
        .navbar { display: flex; justify-content: space-between; align-items: center; height: 70px; }
        .logo { font-size: 1.8rem; font-weight: 700; color: var(--primary-color); text-decoration: none; }
        .logo i { margin-left: 2px; transition: transform 0.3s ease; }
        .logo:hover i { transform: rotate(-15deg) scale(1.1); }
        .nav-menu { display: flex; list-style: none; }
        .nav-menu li a { color: var(--text-color); padding: 0.5rem 1rem; text-decoration: none; font-weight: 600; transition: color 0.3s ease; }
        .nav-menu li a:hover, .nav-menu li.active a { color: var(--primary-color); }
        .nav-actions { display: flex; align-items: center; }
        .nav-actions > * { margin-left: 1rem; }
        .nav-greeting-link { font-weight: 600; color: var(--text-color); text-decoration: none; }
        .profile-icon-btn { font-size: 1.8rem; color: var(--text-color); text-decoration: none; }
        .btn { display: inline-block; padding: 0.7rem 1.5rem; border-radius: var(--border-radius); text-decoration: none; font-weight: 600; transition: all 0.3s ease; cursor: pointer; border: 1px solid transparent; }
        .btn-primary { background: var(--primary-color); color: var(--surface-color); border-color: var(--primary-color); }
        .btn-primary:hover { background: var(--primary-dark-hover); border-color: var(--primary-dark-hover); }
        .btn-secondary { background: transparent; color: var(--text-color); border-color: var(--border-color); }
        .btn-secondary:hover { background-color: #e0e0e0; }
        
        /* Mobile Navigation */
        .hamburger-menu { display: none; cursor: pointer; padding: 0.5rem; }
        .hamburger-menu .bar { display: block; width: 25px; height: 3px; margin: 5px auto; background-color: var(--text-color); }
        .sidebar { position: fixed; top: 0; right: -300px; width: 280px; height: 100%; background-color: var(--surface-color); box-shadow: -5px 0 15px rgba(0,0,0,0.1); z-index: 1005; transition: right 0.3s ease-in-out; display: flex; flex-direction: column; padding: 1.5rem; }
        .sidebar.active { right: 0; }
        .sidebar-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-color); }
        .sidebar-header .logo { font-size: 1.5rem; }
        .sidebar-close-btn { font-size: 2rem; cursor: pointer; }
        .sidebar .nav-menu { flex-direction: column; align-items: flex-start; }
        .sidebar .nav-menu li { width: 100%; margin-bottom: 1rem; }
        .sidebar .nav-menu li a { font-size: 1.2rem; padding: 0.5rem 0; }
        .sidebar .nav-actions { flex-direction: column; align-items: stretch; margin-top: auto; }
        .sidebar .nav-actions > * { margin: 0.5rem 0; text-align: center; }
        .overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4); z-index: 1004; opacity: 0; transition: opacity 0.3s ease-in-out; }
        .overlay.active { display: block; opacity: 1; }
        
        /* Main Content */
        .main-wrapper { padding-top: 100px; padding-bottom: 40px; }
        .page-title { font-size: 2.5rem; font-weight: 600; margin-bottom: 2rem; text-align: center; color: var(--subtle-text-color) }
        
        .requests-container { display: grid; grid-template-columns: 1fr; gap: 2rem; }
        .request-box { background: var(--surface-color); padding: 2rem; border-radius: var(--border-radius); box-shadow: var(--shadow); }
        .request-box h2 { font-size: 1.8rem; margin-bottom: 1.5rem; border-bottom: 2px solid var(--border-color); padding-bottom: 0.5rem; color: var(--text-color); }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid #aeaeae; }
        th { font-weight: 600; color: var(--text-color); }
        
        /* Status & Action Styles */
        .status-badge { padding: 0.25rem 0.6rem; border-radius: 1rem; font-size: 0.8rem; font-weight: 600; color: #fff; text-transform: capitalize; }
        .status-Pending { background-color: var(--status-pending); }
        .status-Accepted { background-color: var(--status-accepted); }
        .status-Denied { background-color: var(--status-denied); }
        .no-requests { text-align: center; padding: 2rem; color: #777; }
        .action-buttons { display: flex; gap: 0.5rem; }
        .action-btn { background: none; border: none; padding: 0.5rem; cursor: pointer; border-radius: 5px; transition: background-color 0.3s; font-size: 1.5rem; font-weight: bold; line-height: 1; }
        .action-btn.accept { color: var(--status-accepted); }
        .action-btn.accept:hover { background-color: #28a74520; }
        .action-btn.deny { color: var(--status-denied); }
        .action-btn.deny:hover { background-color: #dc354520; }
        .action-btn.remove { color: var(--status-denied); } /* Use a danger color for removal */
        .action-btn.remove:hover { background-color: #dc354520; }
        .action-btn i { font-size: 1rem; }
        
        .message { padding: 1rem; margin-bottom: 1rem; border-radius: var(--border-radius); }
        .message.error { background-color: #f8d7da; color: #721c24; }
        .message.success { background-color: #d4edda; color: #155724; }

        @media (max-width: 992px) {
            .header .nav-menu, .header .nav-actions { display: none; }
            .hamburger-menu { display: block; }
        }
    </style>
</head>
<body>

    <header class="header">
        <nav class="navbar container">
            <a href="index.php" class="logo">Blood<i class="fas fa-tint"></i>Link</a>
            
            <ul class="nav-menu">
                <li><a href="index.php#about" class="nav-link">About Us</a></li>
                <li><a href="index.php#how-it-works" class="nav-link">How It Works</a></li>
                <li><a href="search_donor.php" class="nav-link">Search Donors</a></li>
                <li><a href="index.php#contact" class="nav-link">Contact Us</a></li>
            </ul>
            <div class="nav-actions">
                <a href="profile.php" class="nav-greeting-link" title="My Profile">Hi, <?php echo htmlspecialchars(explode(' ', $_SESSION['donor_name'])[0]); ?></a>
                <a href="profile.php" class="profile-icon-btn" title="My Profile"><i class="fas fa-user-circle"></i></a>
                <a href="index.php?logout=true" class="btn btn-secondary">Logout</a>
            </div>
            
            <div class="hamburger-menu">
                <div class="bar"></div>
                <div class="bar"></div>
                <div class="bar"></div>
            </div>
        </nav>
    </header>

    <div class="overlay"></div>
    <div class="sidebar">
        <div class="sidebar-header">
            <a href="index.php" class="logo">BloodLink</a>
            <span class="sidebar-close-btn">&times;</span>
        </div>
        <ul class="nav-menu">
            <li><a href="index.php#about" class="nav-link">About Us</a></li>
            <li><a href="index.php#how-it-works" class="nav-link">How It Works</a></li>
            <li><a href="search_donor.php" class="nav-link">Search Donors</a></li>
            <li><a href="index.php#contact" class="nav-link">Contact Us</a></li>
        </ul>
        <div class="nav-actions">
            <a href="profile.php" class="btn btn-secondary">My Profile</a>
            <a href="index.php?logout=true" class="btn btn-primary">Logout</a>
        </div>
    </div>

    <main class="main-wrapper">
        <div class="container">
            <h1 class="page-title">My Blood Requests</h1>

            <?php if (!empty($errors)): ?>
                <div class="message error"><?php foreach ($errors as $error) echo "<p>$error</p>"; ?></div>
            <?php endif; ?>
            <?php if (!empty($success_message)): ?>
                <div class="message success"><p><?php echo $success_message; ?></p></div>
            <?php endif; ?>

            <div class="requests-container">
                <div class="request-box">
                    <h2><i class="fas fa-inbox"></i> Incoming Requests</h2>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>From</th>
                                    <th>Contact</th>
                                    <th>Message</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($incoming_requests_result && $incoming_requests_result->num_rows > 0): ?>
                                    <?php while($req = $incoming_requests_result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($req['requester_name']); ?></td>
                                            <td><?php echo htmlspecialchars($req['requester_contact']); ?></td>
                                            <td><?php echo htmlspecialchars($req['message']); ?></td>
                                            <td><?php echo date("d M, Y", strtotime($req['request_date'])); ?></td>
                                            <td><span class="status-badge status-<?php echo $req['status']; ?>"><?php echo $req['status']; ?></span></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <?php
                                                    $status = trim($req['status']);
                                                    // Show 'Accept' button if status is Pending or Denied
                                                    if ($status === 'Pending' || $status === 'Denied') {
                                                        echo '<form action="blood_request.php" method="post" style="display: inline;">
                                                                <input type="hidden" name="request_id" value="' . $req['id'] . '">
                                                                <input type="hidden" name="new_status" value="Accepted">
                                                                <button type="submit" name="update_status" class="action-btn accept" title="Accept Request">&#10004;</button>
                                                              </form>';
                                                    }
                                                    // Show 'Deny' button if status is Pending or Accepted
                                                    if ($status === 'Pending' || $status === 'Accepted') {
                                                        echo '<form action="blood_request.php" method="post" style="display: inline;">
                                                                <input type="hidden" name="request_id" value="' . $req['id'] . '">
                                                                <input type="hidden" name="new_status" value="Denied">
                                                                <button type="submit" name="update_status" class="action-btn deny" title="Deny Request">&#10006;</button>
                                                              </form>';
                                                    }
                                                    ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="no-requests">You have no incoming requests.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="request-box">
                    <h2><i class="fas fa-paper-plane"></i> Outgoing Requests</h2>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>To</th>
                                    <th>Message</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($outgoing_requests_result && $outgoing_requests_result->num_rows > 0): ?>
                                    <?php while($req = $outgoing_requests_result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($req['donor_name']); ?></td>
                                            <td><?php echo htmlspecialchars($req['message']); ?></td>
                                            <td><?php echo date("d M, Y", strtotime($req['request_date'])); ?></td>
                                            <td><span class="status-badge status-<?php echo $req['status']; ?>"><?php echo $req['status']; ?></span></td>
                                            <td>
                                                <?php if ($req['status'] === 'Pending'): ?>
                                                    <form action="blood_request.php" method="post">
                                                        <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                                        <button type="submit" name="remove_request" class="action-btn remove" title="Remove Request"><i class="fas fa-trash"></i></button>
                                                    </form>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="no-requests">You have not sent any requests.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const hamburger = document.querySelector('.hamburger-menu');
            const sidebar = document.querySelector('.sidebar');
            const sidebarClose = document.querySelector('.sidebar-close-btn');
            const overlay = document.querySelector('.overlay');
            const sidebarLinks = document.querySelectorAll('.sidebar .nav-link');

            const openSidebar = () => { sidebar.classList.add('active'); overlay.classList.add('active'); };
            const closeSidebar = () => { sidebar.classList.remove('active'); overlay.classList.remove('active'); };

            hamburger.addEventListener('click', openSidebar);
            sidebarClose.addEventListener('click', closeSidebar);
            overlay.addEventListener('click', closeSidebar);
            sidebarLinks.forEach(link => link.addEventListener('click', closeSidebar));
        });
    </script>
</body>
</html>