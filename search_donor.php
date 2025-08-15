<?php
session_start();
require_once 'config.php';

$errors = [];
$success_message = '';
$logged_in_user = null;

// Check if a user is logged in and fetch their details
if (isset($_SESSION['donor_id'])) {
    // Fetched email and address for the logged-in user
    $stmt = $conn->prepare("SELECT id, full_name, phone_number, email, address FROM donors WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['donor_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $logged_in_user = $result->fetch_assoc();
    $stmt->close();
}

// --- LOGIC TO HANDLE REQUEST SUBMISSION ---
if (isset($_POST['submit_request'])) {
    if (!$logged_in_user) {
        $errors[] = "You must be logged in to send a request.";
    } else {
        $donor_id = (int)$_POST['donor_id'];
        $message = mysqli_real_escape_string($conn, $_POST['message']);
        
        // The requester is the currently logged-in user
        $requester_name = $logged_in_user['full_name'];
        $requester_contact = $logged_in_user['phone_number'];

        if (empty($message)) {
            $errors[] = "A message is required to send a request.";
        }

        if (empty($errors)) {
            $stmt = $conn->prepare("INSERT INTO donor_requests (donor_id, requester_name, requester_contact, message) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $donor_id, $requester_name, $requester_contact, $message);
            if ($stmt->execute()) {
                $success_message = "Your request has been sent successfully!";
            } else {
                $errors[] = "There was an error sending your request. Please try again.";
            }
            $stmt->close();
        }
    }
}


// --- Function to calculate age from Date of Birth ---
function calculateAge($dob) {
    if ($dob) {
        $birthDate = new DateTime($dob);
        $today = new DateTime('today');
        $age = $birthDate->diff($today)->y;
        return $age;
    }
    return 'N/A';
}

// --- Fetch Donors Logic ---
$sql = "SELECT id, full_name, email, phone_number, blood_group, address, date_of_birth FROM donors WHERE status = 'active'";

// Exclude the logged-in user from the search results
if (isset($_SESSION['donor_id'])) {
    $current_donor_id = (int)$_SESSION['donor_id'];
    $sql .= " AND id != $current_donor_id";
}


if (isset($_GET['search'])) {
    $blood_group_search = mysqli_real_escape_string($conn, $_GET['blood_group']);
    $address_search = mysqli_real_escape_string($conn, $_GET['address']);

    if (!empty($blood_group_search)) {
        $sql .= " AND blood_group = '$blood_group_search'";
    }
    if (!empty($address_search)) {
        $sql .= " AND address LIKE '%$address_search%'";
    }
}

$donors_result = $conn->query($sql);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Donors - BloodLink</title>
    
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
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body {
            font-family: var(--font-family);
            line-height: 1.6;
            background: var(--background-color);
            color: var(--text-color);
        }
        .container { max-width: 1100px; margin: auto; overflow: hidden; padding: 0 2rem; }

        /* --- START: NEW DESKTOP LAYOUT (CSS GRID) --- */
        @media (min-width: 993px) {
            body {
                display: grid;
                grid-template-columns: 280px 1fr;
            }

            .header {
                background: var(--surface-color);
                box-shadow: var(--shadow);
                display: flex;
                flex-direction: column;
                padding: 1.5rem;
                position: sticky;
                top: 0;
                height: 100vh;
            }

            .content-wrapper {
                grid-column: 2;
            }

            .navbar {
                display: flex;
                flex-direction: column;
                align-items: flex-start;
                height: 100%;
                width: 100%;
            }

            .logo { font-size: 2rem; margin-bottom: 2.5rem; }

            .nav-menu {
                display: flex;
                flex-direction: column;
                list-style: none;
                width: 100%;
            }

            .nav-menu li { width: 100%; margin-bottom: 0.5rem; }
            .nav-menu li a {
                display: block;
                padding: 0.8rem 1rem;
                border-radius: var(--border-radius);
                text-decoration: none;
                color: var(--text-color);
                font-weight: 600;
                transition: background-color 0.2s ease-in-out, color 0.2s ease-in-out;
            }
            .nav-menu li a:hover { background: #e0e0e0; }
            .nav-menu li.active a { background: #e0e0e0; color: var(--primary-color); }

            .nav-actions {
                margin-top: auto;
                width: 100%;
                display: flex;
                flex-direction: column;
                align-items: stretch;
            }
            .nav-actions > * { margin: 0.5rem 0; text-align: center; }

            .main-wrapper { padding-top: 40px; }

            /* Hide mobile-only elements on desktop */
            .hamburger-menu, .sidebar, .overlay { display: none !important; }
        }
        /* --- END: NEW DESKTOP LAYOUT --- */

        /* Original Mobile Header (now scoped to max-width) */
        @media (max-width: 992px) {
            .header {
                background: var(--surface-color);
                box-shadow: var(--shadow);
                position: fixed;
                width: 100%;
                top: 0;
                z-index: 1000;
            }
            .navbar {
                display: flex;
                justify-content: space-between;
                align-items: center;
                height: 70px;
            }
            .header .nav-menu, .header .nav-actions { display: none; }
            .hamburger-menu { display: block; }
            .main-wrapper { padding-top: 100px; }
        }

        .logo { font-size: 1.8rem; font-weight: 700; color: var(--primary-color); text-decoration: none; }
        .logo i { margin-left: 2px; transition: transform 0.3s ease; }
        .logo:hover i { transform: rotate(-15deg) scale(1.1); }
        .btn { display: inline-block; padding: 0.7rem 1.5rem; border-radius: var(--border-radius); text-decoration: none; font-weight: 600; transition: all 0.3s ease; cursor: pointer; border: 1px solid transparent; }
        .btn-primary { background: var(--primary-color); color: var(--surface-color); border-color: var(--primary-color); }
        .btn-primary:hover { background: var(--primary-dark-hover); border-color: var(--primary-dark-hover); }
        .btn-secondary { background: transparent; color: var(--text-color); border: 1px solid var(--border-color); }
        .btn-secondary:hover { background: #e9ecef; }
        .nav-greeting-link { font-weight: 600; color: var(--text-color); text-decoration: none; }
        .profile-icon-btn { font-size: 1.8rem; color: var(--text-color); text-decoration: none; margin-left: 0.5rem; }
        .nav-actions > a.btn { margin-left: 1rem;}
        
        .hamburger-menu { cursor: pointer; padding: 0.5rem; }
        .hamburger-menu .bar { display: block; width: 25px; height: 3px; margin: 5px auto; background-color: var(--text-color); transition: all 0.3s ease-in-out; }
        .sidebar { position: fixed; top: 0; right: -300px; width: 280px; height: 100%; background-color: var(--surface-color); box-shadow: -5px 0 15px rgba(0,0,0,0.1); z-index: 1005; transition: right 0.3s ease-in-out; display: flex; flex-direction: column; padding: 1.5rem; }
        .sidebar.active { right: 0; }
        .sidebar-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-color); }
        .sidebar-header .logo { font-size: 1.5rem; }
        .sidebar-close-btn { font-size: 2rem; cursor: pointer; }
        .sidebar .nav-menu { flex-direction: column; align-items: flex-start; list-style: none;}
        .sidebar .nav-menu li { width: 100%; margin-bottom: 1rem; }
        .sidebar .nav-menu li a { font-size: 1.2rem; padding: 0.5rem 0; text-decoration: none; color: var(--text-color); }
        .sidebar .nav-actions { flex-direction: column; align-items: stretch; margin-top: auto; display: flex; }
        .sidebar .nav-actions > * { margin: 0.5rem 0; text-align: center; }
        .overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4); z-index: 1004; transition: opacity 0.3s ease-in-out; opacity: 0; }
        .overlay.active { display: block; opacity: 1; }

        .main-wrapper { padding-bottom: 40px; }
        .search-container { background: var(--surface-color); padding: 2rem; border-radius: var(--border-radius); box-shadow: var(--shadow); margin-bottom: 2rem; }
        .search-form { display: grid; grid-template-columns: 1fr 1fr auto; gap: 1rem; align-items: flex-end; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 0.8rem; border: 1px solid var(--border-color); border-radius: var(--border-radius); font-family: inherit; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: var(--primary-dark-hover); }
        .form-group input[disabled] { background-color: #e9ecef; cursor: not-allowed; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: var(--text-color); }
        .user-actions-container { margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid var(--border-color); text-align: center; }
        .donor-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem; }
        .donor-card { background: var(--surface-color); border-radius: var(--border-radius); box-shadow: var(--shadow); display: flex; flex-direction: column; transition: transform 0.3s ease, box-shadow 0.3s ease; }
        .donor-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1); }
        .card-header { padding: 1rem 1.5rem; border-bottom: 1px solid var(--border-color); }
        .card-header h3 { font-size: 1.2rem; color: var(--primary-color); display: flex; align-items: center; }
        .card-header h3 i { margin-right: 10px; }
        .card-body { padding: 1rem 1.5rem 1.5rem; flex-grow: 1; }
        .card-body ul { list-style: none; }
        .card-body li { padding: 0.6rem 0; display: flex; align-items: center; font-size: 0.9rem; }
        .card-body li i { color: var(--primary-color); width: 25px; text-align: center; margin-right: 10px; }
        .card-body li strong { margin-right: 5px; }
        .card-footer { padding: 1rem 1.5rem; border-top: 1px solid var(--border-color); }
        .card-footer .btn { width: 100%; }
        .no-donors { background: var(--surface-color); padding: 2rem; text-align: center; border-radius: var(--border-radius); box-shadow: var(--shadow); }
        .modal { display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.5); }
        .modal-content { background-color: var(--surface-color); margin: 5% auto; padding: 30px; border: 1px solid var(--border-color); width: 80%; max-width: 500px; border-radius: var(--border-radius); position: relative; animation: slideIn 0.5s ease-out; }
        .close-btn { color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer; }
        .close-btn:hover { color: black; }
        @keyframes slideIn { from { transform: translateY(-50px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .message { padding: 1rem; margin-bottom: 1rem; border-radius: var(--border-radius); }
        .message.error { background-color: #f8d7da; color: #721c24; }
        .message.success { background-color: #d4edda; color: #155724; }
        .modal-content h2 { margin-bottom: 1rem; }
        .modal-content p { color: #666; margin-bottom: 1.5rem; }
        .modal-actions { display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1.5rem; }
        
        @media (max-width: 768px) {
            .search-form { grid-template-columns: 1fr; }
            .search-form button { width: 100%; }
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
                <li class="active"><a href="search_donor.php" class="nav-link">Search Donors</a></li>
                <li><a href="index.php#contact" class="nav-link">Contact Us</a></li>
            </ul>
            <div class="nav-actions">
                <?php if (isset($_SESSION['donor_id'])): ?>
                    <a href="profile.php" class="nav-greeting-link" title="My Profile">Hi, <?php echo htmlspecialchars(explode(' ', $_SESSION['donor_name'])[0]); ?></a>
                    <a href="profile.php" class="profile-icon-btn" title="My Profile"><i class="fas fa-user-circle"></i></a>
                    <a href="index.php?logout=true" class="btn btn-secondary">Logout</a>
                <?php else: ?>
                    <a href="index.php" class="btn btn-primary">Login / Register</a>
                <?php endif; ?>
            </div>
            
            <div class="hamburger-menu">
                <div class="bar"></div> <div class="bar"></div> <div class="bar"></div>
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
            <li class="active"><a href="search_donor.php" class="nav-link">Search Donors</a></li>
            <li><a href="index.php#contact" class="nav-link">Contact Us</a></li>
        </ul>
        <div class="nav-actions">
            <?php if (isset($_SESSION['donor_id'])): ?>
                <a href="profile.php" class="btn btn-secondary">My Profile</a>
                <a href="index.php?logout=true" class="btn btn-primary">Logout</a>
            <?php else: ?>
               <a href="index.php" class="btn btn-primary">Login / Register</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="content-wrapper">
        <main class="main-wrapper">
            <div class="container">
                <div class="search-container">
                    <form action="search_donor.php" method="get" class="search-form">
                        <div class="form-group">
                            <label for="blood_group">Blood Group</label>
                            <select name="blood_group" id="blood_group">
                                <option value="">Any</option>
                                <option value="A+" <?php if(isset($_GET['blood_group']) && $_GET['blood_group'] == 'A+') echo 'selected'; ?>>A+</option>
                                <option value="A-" <?php if(isset($_GET['blood_group']) && $_GET['blood_group'] == 'A-') echo 'selected'; ?>>A-</option>
                                <option value="B+" <?php if(isset($_GET['blood_group']) && $_GET['blood_group'] == 'B+') echo 'selected'; ?>>B+</option>
                                <option value="B-" <?php if(isset($_GET['blood_group']) && $_GET['blood_group'] == 'B-') echo 'selected'; ?>>B-</option>
                                <option value="AB+" <?php if(isset($_GET['blood_group']) && $_GET['blood_group'] == 'AB+') echo 'selected'; ?>>AB+</option>
                                <option value="AB-" <?php if(isset($_GET['blood_group']) && $_GET['blood_group'] == 'AB-') echo 'selected'; ?>>AB-</option>
                                <option value="O+" <?php if(isset($_GET['blood_group']) && $_GET['blood_group'] == 'O+') echo 'selected'; ?>>O+</option>
                                <option value="O-" <?php if(isset($_GET['blood_group']) && $_GET['blood_group'] == 'O-') echo 'selected'; ?>>O-</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="address">City / Address</label>
                            <input type="text" name="address" id="address" placeholder="e.g., Dibrugarh" value="<?php echo htmlspecialchars($_GET['address'] ?? ''); ?>">
                        </div>
                        <button type="submit" name="search" class="btn btn-primary">Search</button>
                    </form>

                    <?php if (isset($_SESSION['donor_id'])): ?>
                        <div class="user-actions-container">
                            <a href="blood_request.php" class="btn btn-secondary">
                                <i class="fas fa-history"></i> View My Requests
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($errors) && isset($_POST['submit_request'])): ?>
                    <div class="message error" style="margin-bottom: 1.5rem;"><?php foreach ($errors as $error) echo "<p>$error</p>"; ?></div>
                <?php endif; ?>
                <?php if (!empty($success_message)): ?>
                    <div class="message success" style="margin-bottom: 1.5rem;"><p><?php echo $success_message; ?></p></div>
                <?php endif; ?>

                <div class="donor-grid">
                    <?php if ($donors_result && $donors_result->num_rows > 0): ?>
                        <?php while($donor = $donors_result->fetch_assoc()): ?>
                            <div class="donor-card">
                                <div class="card-header">
                                    <h3><i class="fas fa-user"></i><?php echo htmlspecialchars($donor['full_name']); ?></h3>
                                </div>
                                <div class="card-body">
                                    <ul>
                                        <li><i class="fas fa-tint"></i> <strong>Blood Group:</strong> <?php echo htmlspecialchars($donor['blood_group']); ?></li>
                                        <li><i class="fas fa-birthday-cake"></i> <strong>Age:</strong> <?php echo calculateAge($donor['date_of_birth']); ?></li>
                                        <li><i class="fas fa-phone-alt"></i> <strong>Mobile:</strong> <?php echo htmlspecialchars($donor['phone_number']); ?></li>
                                        <li><i class="fas fa-envelope"></i> <strong>Email:</strong> <?php echo htmlspecialchars($donor['email']); ?></li>
                                        <li><i class="fas fa-map-marker-alt"></i> <strong>Address:</strong> <?php echo htmlspecialchars($donor['address']); ?></li>
                                    </ul>
                                </div>
                                <div class="card-footer">
                                    <button class="btn btn-primary request-btn" 
                                            data-donor-id="<?php echo $donor['id']; ?>" 
                                            data-donor-name="<?php echo htmlspecialchars($donor['full_name']); ?>">
                                        <i class="fas fa-paper-plane"></i> Request
                                    </button>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="no-donors">
                            <h3>No Donors Found</h3>
                            <p>No active donors match your search criteria. Please try again later or broaden your search.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <div id="requestModal" class="modal">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <h2>Send Request to <span id="modalDonorName"></span></h2>
            <p>Your details below will be shared with the donor.</p>
            <form action="search_donor.php" method="post">
                <input type="hidden" name="donor_id" id="modalDonorId">
                <div class="form-group"><label for="requester_name">Your Name</label><input type="text" value="<?php echo htmlspecialchars($logged_in_user['full_name'] ?? ''); ?>" disabled></div>
                <div class="form-group"><label for="requester_email">Your Email</label><input type="text" value="<?php echo htmlspecialchars($logged_in_user['email'] ?? ''); ?>" disabled></div>
                <div class="form-group"><label for="requester_contact">Your Contact Number</label><input type="text" value="<?php echo htmlspecialchars($logged_in_user['phone_number'] ?? ''); ?>" disabled></div>
                <div class="form-group"><label for="requester_address">Your Address</label><input type="text" value="<?php echo htmlspecialchars($logged_in_user['address'] ?? ''); ?>" disabled></div>
                <div class="form-group"><label for="message">Message (Purpose of request)</label><textarea name="message" id="message" rows="4" required placeholder="e.g., Urgent need for a family member at XYZ Hospital."></textarea></div>
                <button type="submit" name="submit_request" class="btn btn-primary">Confirm Request</button>
            </form>
        </div>
    </div>

    <div id="loginRequiredModal" class="modal">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <h2>Login Required</h2>
            <p>You must be logged in to send a request to a donor. Please log in or create an account.</p>
            <div class="modal-actions">
                <a href="index.php" class="btn btn-primary">Login / Register</a>
            </div>
        </div>
    </div>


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

            const requestModal = document.getElementById('requestModal');
            const loginRequiredModal = document.getElementById('loginRequiredModal');
            const requestBtns = document.querySelectorAll('.request-btn');
            const closeBtns = document.querySelectorAll('.close-btn');
            
            const isUserLoggedIn = <?php echo isset($_SESSION['donor_id']) ? 'true' : 'false'; ?>;

            requestBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    if (isUserLoggedIn) {
                        const donorId = btn.dataset.donorId;
                        const donorName = btn.dataset.donorName;
                        document.getElementById('modalDonorId').value = donorId;
                        document.getElementById('modalDonorName').innerText = donorName;
                        requestModal.style.display = 'block';
                    } else {
                        loginRequiredModal.style.display = 'block';
                    }
                });
            });

            const closeModal = () => {
                if(requestModal) requestModal.style.display = 'none';
                if(loginRequiredModal) loginRequiredModal.style.display = 'none';
            };

            closeBtns.forEach(btn => btn.onclick = closeModal);
            window.onclick = function(event) {
                if (event.target == requestModal || event.target == loginRequiredModal) {
                    closeModal();
                }
            };
        });
    </script>
</body>
</html>