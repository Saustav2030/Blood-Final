<?php
// We start the session to handle user login state. This must be at the very top.
session_start();
// We include the database connection file. Make sure config.php exists in the same folder.
require_once 'config.php';

$errors = [];
$success_message = '';

// Get today's date to prevent future date selection
$today = date("Y-m-d");

// --- REGISTRATION LOGIC ---
if (isset($_POST['register'])) {
    // Sanitize and retrieve form data
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $date_of_birth = mysqli_real_escape_string($conn, $_POST['date_of_birth']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone_number = mysqli_real_escape_string($conn, $_POST['phone_number']);
    $blood_group = mysqli_real_escape_string($conn, $_POST['blood_group']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);

    // --- Validation Checks ---
    if (empty($full_name) || empty($email) || empty($date_of_birth) || empty($password) || empty($phone_number) || empty($blood_group) || empty($address)) {
        $errors[] = "All fields are required.";
    }
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    if ($date_of_birth > $today) {
        $errors[] = "Date of Birth cannot be in the future.";
    }

    $stmt = $conn->prepare("SELECT id FROM donors WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $errors[] = "An account with this email already exists.";
    }
    $stmt->close();

    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO donors (full_name, email, date_of_birth, password, phone_number, blood_group, address) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $full_name, $email, $date_of_birth, $hashed_password, $phone_number, $blood_group, $address);
        if ($stmt->execute()) {
            $success_message = "Registration successful! You can now log in.";
        } else {
            $errors[] = "Error during registration. Please try again.";
        }
        $stmt->close();
    }
}

// --- LOGIN LOGIC ---
if (isset($_POST['login'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $errors[] = "Both email and password are required.";
    } else {
        $stmt = $conn->prepare("SELECT id, full_name, password FROM donors WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['donor_id'] = $user['id'];
                $_SESSION['donor_name'] = $user['full_name'];
                header("Location: index.php");
                exit();
            } else {
                $errors[] = "Invalid email or password.";
            }
        } else {
            $errors[] = "Invalid email or password.";
        }
        $stmt->close();
    }
}

// --- UNIFIED LOGOUT LOGIC ---
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// Determine the correct link for the Admin button
$admin_link = 'admin/admin_login.php';
if (isset($_SESSION['admin_loggedin']) && $_SESSION['admin_loggedin'] === true) {
    $admin_link = 'admin/admin_dashboard.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BloodLink - Save a Life</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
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

        /* --- START: NEW & IMPROVED DESKTOP LAYOUT (CSS GRID) --- */
        @media (min-width: 993px) {
            body {
                display: grid;
                /* Define two columns: a 280px sidebar and the rest of the space */
                grid-template-columns: 280px 1fr;
            }

            .header {
                /* The header is now the first grid item */
                background: var(--surface-color);
                box-shadow: var(--shadow);
                display: flex;
                flex-direction: column;
                padding: 1.5rem;
                /* This makes the sidebar stick to the top when the right side scrolls */
                position: sticky;
                top: 0;
                height: 100vh;
            }

            .content-wrapper {
                /* The wrapper for main/footer is the second grid item */
                grid-column: 2; /* Explicitly place it in the second column */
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
            .nav-menu li a:hover { background: #e0e0e0; color: var(--primary-color); }

            .nav-actions {
                margin-top: auto;
                width: 100%;
                display: flex;
                flex-direction: column;
                align-items: stretch;
            }
            .nav-actions > * { margin: 0.5rem 0; text-align: center; }

            .hero { margin-top: 0; padding: 80px 0; }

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
            .hero { margin-top: 70px; }
        }

        .logo { font-size: 1.8rem; font-weight: 700; color: var(--primary-color); text-decoration: none; }
        .logo i { margin-left: 2px; transition: transform 0.3s ease; }
        .logo:hover i { transform: rotate(-15deg) scale(1.1); }
        .btn { display: inline-block; padding: 0.7rem 1.5rem; border-radius: var(--border-radius); text-decoration: none; font-weight: 600; transition: all 0.3s ease; cursor: pointer; border: 1px solid transparent; }
        .btn-primary { background: var(--primary-color); color: var(--surface-color); border-color: var(--primary-color); }
        .btn-primary:hover { background: var(--primary-dark-hover); border-color: var(--primary-dark-hover); transform: translateY(-2px); }
        .btn-secondary { background: transparent; color: var(--text-color); border-color: var(--border-color); }
        .btn-secondary:hover { background: #eaf2f8; }
        .btn-lg { font-size: 1.1rem; padding: 0.9rem 2rem; }
        .nav-greeting-link { font-weight: 600; color: var(--subtle-text-color); text-decoration: none; transition: color 0.3s ease; }
        .nav-greeting-link:hover { color: var(--primary-color); }
        .profile-icon-btn { font-size: 1.8rem; color: var(--text-color); text-decoration: none; transition: color 0.3s ease; line-height: 1; }
        .profile-icon-btn:hover { color: var(--primary-color); }
        .hero { background: var(--surface-color); padding: 120px 0; overflow: hidden; }
        .hero-content { display: grid; grid-template-columns: 1fr 1fr; align-items: center; gap: 2rem; }
        .hero-title { font-size: 3rem; line-height: 1.2; margin-bottom: 1rem; font-weight: 700; color: var(--text-color); }
        .hero-subtitle { font-size: 1.1rem; margin-bottom: 2rem; color: var(--subtle-text-color); }
        .hero-image-container { text-align: center; }
        .hero-image { max-width: 100%; border-radius: var(--border-radius); }
        .animate-on-load { opacity: 0; transform: translateY(20px); animation: fadeInUp 0.8s ease-out forwards; }
        .hero-title { animation-delay: 0.2s; }
        .hero-subtitle { animation-delay: 0.4s; }
        .hero-image-container { animation-delay: 0.5s; }
        .btn-lg { animation-delay: 0.6s; }
        @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }
        .section-title { text-align: center; font-size: 2.5rem; margin-bottom: 1rem; color: var(--text-color); }
        .section-subtitle { text-align: center; max-width: 600px; margin: auto; margin-bottom: 3rem; color: var(--subtle-text-color); }
        .how-it-works-section { padding: 80px 0; background: var(--background-color); }
        .steps-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem; text-align: center; }
        .step { background: var(--surface-color); padding: 2rem; border-radius: var(--border-radius); box-shadow: var(--shadow); transition: transform 0.3s ease, box-shadow 0.3s ease; }
        .step:hover { transform: translateY(-10px); box-shadow: 0 15px 25px rgba(0,0,0,0.1); }
        .step-icon { font-size: 3rem; color: var(--primary-color); margin-bottom: 1rem; }
        .step h3 { margin-bottom: 0.5rem; }
        .content-section { padding: 80px 0; }
        .contact-container { display: grid; grid-template-columns: 1fr 1fr; gap: 3rem; align-items: center; }
        .contact-info p { margin-bottom: 1rem; }
        .contact-info i { color: var(--primary-color); margin-right: 10px; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 0.8rem; border: 1px solid var(--border-color); border-radius: var(--border-radius); font-family: inherit; }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus { outline: none; border-color: var(--primary-color); box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2); }
        .form-extra-link { text-align: right; margin-top: -1rem; margin-bottom: 1.5rem; }
        .form-extra-link a { font-size: 0.9rem; color: var(--subtle-text-color); text-decoration: none; }
        .form-extra-link a:hover { color: var(--primary-color); }
        .footer { background: var(--text-color); color: var(--background-color); text-align: center; padding: 2rem 0; }
        .modal { display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.5); }
        .modal-content { background-color: var(--surface-color); margin: 5% auto; padding: 30px; border: 1px solid #888; width: 80%; max-width: 500px; border-radius: var(--border-radius); position: relative; animation: slideIn 0.5s ease-out; }
        .close-btn { color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer; }
        .close-btn:hover, .close-btn:focus { color: var(--text-color); text-decoration: none; }
        @keyframes slideIn { from { transform: translateY(-50px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .message { padding: 1rem; margin-bottom: 1rem; border-radius: var(--border-radius); text-align: left; }
        .message.error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .message.success { background-color: #d1e7dd; color: #0f5132; border: 1px solid #badbcc; }
        .hamburger-menu .bar { display: block; width: 25px; height: 3px; margin: 5px auto; background-color: var(--text-color); transition: all 0.3s ease-in-out; }
        .sidebar { position: fixed; top: 0; right: -300px; width: 280px; height: 100%; background-color: var(--surface-color); box-shadow: -5px 0 15px rgba(0,0,0,0.1); z-index: 1005; transition: right 0.3s ease-in-out; display: flex; flex-direction: column; padding: 1.5rem; }
        .sidebar.active { right: 0; }
        .sidebar-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-color); }
        .sidebar-header .logo { font-size: 1.5rem; }
        .sidebar-close-btn { font-size: 2rem; cursor: pointer; }
        .sidebar .nav-menu { display: flex; flex-direction: column; align-items: flex-start; list-style:none; }
        .sidebar .nav-menu li { width: 100%; margin-bottom: 1rem; }
        .sidebar .nav-menu li a { font-size: 1.2rem; padding: 0.5rem 0; text-decoration:none; color: var(--text-color); font-weight: 600; }
        .sidebar .nav-actions { display: flex; flex-direction: column; align-items: stretch; margin-top: auto; }
        .sidebar .nav-actions > * { margin: 0.5rem 0; text-align: center; }
        .overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4); z-index: 1004; transition: opacity 0.3s ease-in-out; opacity: 0; }
        .overlay.active { display: block; opacity: 1; }
        @media (max-width: 768px) {
            .hero-content, .contact-container { grid-template-columns: 1fr; text-align: center; }
            .contact-info { margin-bottom: 2rem; }
            .hero-image-container { margin-top: 2rem; }
            .hero-title { font-size: 2.5rem; }
            .steps-container { grid-template-columns: 1fr; }
            .section-title { font-size: 2rem; }
        }
    </style>
</head>
<body>

    <header class="header">
        <nav class="navbar container">
            <a href="index.php" class="logo">Blood<i class="fas fa-tint"></i>Link</a>
            <ul class="nav-menu">
                <li><a href="#about" class="nav-link">About Us</a></li>
                <li><a href="#how-it-works" class="nav-link">How It Works</a></li>
                <li><a href="search_donor.php" class="nav-link">Search Donors</a></li>
                <li><a href="#contact" class="nav-link">Contact Us</a></li>
                <li><a href="<?php echo $admin_link; ?>" class="nav-link">Admin</a></li>
            </ul>
            <div class="nav-actions">
                <?php if (isset($_SESSION['donor_id'])): ?>
                    <a href="profile.php" class="btn btn-secondary">My Profile</a>
                    <a href="index.php?logout=true" class="btn btn-primary">Logout</a>
                <?php else: ?>
                    <button id="loginBtn" class="btn btn-secondary">Login</button>
                    <button id="registerBtn" class="btn btn-primary">Register</button>
                <?php endif; ?>
            </div>
            <div class="hamburger-menu">
                <div class="bar"></div><div class="bar"></div><div class="bar"></div>
            </div>
        </nav>
    </header>

    <div class="overlay"></div>
    <div class="sidebar">
        </div>

    <div class="content-wrapper">
        <main>
            <section class="hero">
                <div class="hero-content container">
                    <div class="hero-text">
                        <h1 class="hero-title animate-on-load">Your Drop of Blood Can Give a Lifetime.</h1>
                        <p class="hero-subtitle animate-on-load">Connect with voluntary blood donors in your area. Become a part of a community dedicated to saving lives.</p>
                        <a href="search_donor.php" class="btn btn-primary btn-lg animate-on-load">Find a Donor Now &rarr;</a>
                    </div>
                    <div class="hero-image-container animate-on-load">
                        <img src="https://media.istockphoto.com/id/1335544846/photo/senior-human-hand-holding-red-paper-heart-shape-and-red-blood-drop-symbol-on-bandage-for.jpg?s=612x612&w=0&k=20&c=gVXGcm6WOvo-HNqMFztk6QdaQBUr3vDeU1mOfiDrLuI=" alt="Blood Donation Concept" class="hero-image" style="border-radius: 60px;">
                    </div>
                </div>
            </section>
            <section id="about" class="content-section container">
                <h2 class="section-title">Who We Are</h2>
                <p class="section-subtitle">We are a non-profit organization from Dibrugarh, Assam, dedicated to creating a bridge between blood donors and recipients. Our mission is to ensure that no one suffers due to a shortage of blood.</p>
            </section>
            <section id="how-it-works" class="how-it-works-section">
                <div class="container">
                    <h2 class="section-title">How It Works</h2>
                    <div class="steps-container">
                        <div class="step"><div class="step-icon"><i class="fas fa-search"></i></div><h3>1. Search for a Donor</h3><p>Use our simple search to find donors by blood group in your city.</p></div>
                        <div class="step"><div class="step-icon"><i class="fas fa-paper-plane"></i></div><h3>2. Send a Request</h3><p>Select a donor and send a secure, private request for contact.</p></div>
                        <div class="step"><div class="step-icon"><i class="fas fa-hands-helping"></i></div><h3>3. Connect & Save a Life</h3><p>The donor receives your request and can connect with you directly.</p></div>
                    </div>
                </div>
            </section>
            <section id="contact" class="content-section container">
                <h2 class="section-title">Get In Touch</h2>
                <p class="section-subtitle">Have questions or need support? We're here to help.</p>
                <div class="contact-container">
                    <div class="contact-info">
                        <h3>Contact Information</h3>
                        <p><i class="fas fa-map-marker-alt"></i> Dibrugarh, Assam, India</p>
                        <p><i class="fas fa-envelope"></i> contact@bloodlink.org</p>
                        <p><i class="fas fa-phone"></i> +91 123 456 7890</p>
                    </div>
                    <form action="index.php" method="post" class="contact-form">
                        <div class="form-group"><label for="name">Your Name</label><input type="text" name="name" id="name" required></div>
                        <div class="form-group"><label for="email">Your Email</label><input type="email" name="email" id="email" required></div>
                        <div class="form-group"><label for="message">Your Message</label><textarea name="message" id="message" rows="5" required></textarea></div>
                        <button type="submit" name="contact_submit" class="btn btn-primary">Send Message</button>
                    </form>
                </div>
            </section>
        </main>
        <footer class="footer">
            <div class="container">
                <p>&copy; <?php echo date("Y"); ?> BloodLink Directory. All Rights Reserved.</p>
            </div>
        </footer>
    </div>

    <div id="registerModal" class="modal">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <h2>Become a Donor</h2>
            <p>Create an account to join our community of lifesavers.</p><br>
            <?php if (!empty($errors) && isset($_POST['register'])): ?>
                <div class="message error"><?php foreach ($errors as $error) echo "<p>$error</p>"; ?></div>
            <?php endif; ?>
            <?php if (!empty($success_message)): ?>
                <div class="message success"><p><?php echo $success_message; ?></p></div>
            <?php endif; ?>
            <form action="index.php" method="post">
                <div class="form-group"><label for="reg_full_name">Full Name</label><input type="text" name="full_name" id="reg_full_name" required></div>
                <div class="form-group"><label for="reg_email">Email</label><input type="email" name="email" id="reg_email" required></div>
                <div class="form-group"><label for="reg_dob">Date of Birth</label><input type="date" name="date_of_birth" id="reg_dob" max="<?php echo $today; ?>" required></div>
                <div class="form-group"><label for="reg_password">Password</label><input type="password" name="password" id="reg_password" required></div>
                <div class="form-group"><label for="reg_confirm_password">Confirm Password</label><input type="password" name="confirm_password" id="reg_confirm_password" required></div>
                <div class="form-group"><label for="reg_phone">Phone Number</label><input type="tel" name="phone_number" id="reg_phone" required></div>
                <div class="form-group"><label for="reg_blood_group">Blood Group</label><select name="blood_group" id="reg_blood_group" required><option value="">Select Group</option><option value="A+">A+</option><option value="A-">A-</option><option value="B+">B+</option><option value="B-">B-</option><option value="AB+">AB+</option><option value="AB-">AB-</option><option value="O+">O+</option><option value="O-">O-</option></select></div>
                <div class="form-group"><label for="reg_address">City / Address</label><input type="text" name="address" id="reg_address" required></div>
                <button type="submit" name="register" class="btn btn-primary">Register</button>
            </form>
        </div>
    </div>
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <h2>Donor Login</h2>
            <p>Welcome back! Please log in to your account.</p><br>
            <?php if (!empty($errors) && isset($_POST['login'])): ?>
                <div class="message error"><?php foreach ($errors as $error) echo "<p>$error</p>"; ?></div>
            <?php endif; ?>
            <form action="index.php" method="post">
                <div class="form-group"><label for="login_email">Email</label><input type="email" name="email" id="login_email" required></div>
                <div class="form-group"><label for="login_password">Password</label><input type="password" name="password" id="login_password" required></div>
                <div class="form-extra-link"><a href="forgot_password.php">Forgot Password?</a></div>
                <button type="submit" name="login" class="btn btn-primary">Login</button>
            </form>
        </div>
    </div>
    <script>
    // Javascript (no changes needed, it will work with the new structure)
    document.addEventListener('DOMContentLoaded', function() {
        const registerModal = document.getElementById('registerModal');
        const loginModal = document.getElementById('loginModal');
        const registerBtn = document.getElementById('registerBtn');
        const loginBtn = document.getElementById('loginBtn');
        const mobileRegisterBtn = document.getElementById('mobileRegisterBtn');
        const mobileLoginBtn = document.getElementById('mobileLoginBtn');
        const closeBtns = document.querySelectorAll('.close-btn');
        const hamburger = document.querySelector('.hamburger-menu');
        const sidebar = document.querySelector('.sidebar');
        const sidebarClose = document.querySelector('.sidebar-close-btn');
        const overlay = document.querySelector('.overlay');
        const sidebarLinks = document.querySelectorAll('.sidebar .nav-link');
        const openSidebar = () => { sidebar.classList.add('active'); overlay.classList.add('active'); };
        const closeSidebar = () => { sidebar.classList.remove('active'); overlay.classList.remove('active'); };
        if(hamburger) hamburger.addEventListener('click', openSidebar);
        if(sidebarClose) sidebarClose.addEventListener('click', closeSidebar);
        if(overlay) overlay.addEventListener('click', closeSidebar);
        sidebarLinks.forEach(link => link.addEventListener('click', closeSidebar));
        const openModal = (modal) => modal.style.display = 'block';
        const closeModal = () => { if(registerModal) registerModal.style.display = 'none'; if(loginModal) loginModal.style.display = 'none'; };
        if(registerBtn) registerBtn.onclick = () => openModal(registerModal);
        if(loginBtn) loginBtn.onclick = () => openModal(loginModal);
        if(mobileRegisterBtn) mobileRegisterBtn.onclick = () => { closeSidebar(); openModal(registerModal); };
        if(mobileLoginBtn) mobileLoginBtn.onclick = () => { closeSidebar(); openModal(loginModal); };
        closeBtns.forEach(btn => btn.onclick = closeModal);
        window.onclick = function(event) { if (event.target == registerModal || event.target == loginModal) { closeModal(); } }
        <?php if (!empty($errors) && isset($_POST['register'])): ?>openModal(registerModal);<?php endif; ?>
        <?php if (!empty($errors) && isset($_POST['login'])): ?>openModal(loginModal);<?php endif; ?>
        document.querySelectorAll('a[href^="#"]').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    const headerOffset = window.innerWidth <= 992 ? 70 : 0;
                    window.scrollTo({ top: targetElement.offsetTop - headerOffset, behavior: 'smooth' });
                }
            });
        });
    });
    </script>
</body>
</html>     