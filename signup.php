<?php
// signup.php
require_once __DIR__ . '/includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header("Location: index.php");
    exit();
}

$errors = [];
$name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Server-side validation
    if (empty($name)) $errors[] = "Name is required.";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Please enter a valid email address.";
    if (empty($phone) || !preg_match("/^[0-9]{10}$/", $phone)) $errors[] = "Please enter a valid 10-digit mobile number.";
    
    // Password complexity check
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
    }
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }
    
    if (empty($errors)) {
        try {
            // Check if email already registered
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
            $stmt->execute(['email' => $email]);
            if ($stmt->fetch()) {
                $errors[] = "An account with this email address already exists.";
            } else {
                // Insert user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $insert = $pdo->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (:name, :email, :phone, :password, 'customer')");
                $insert->execute([
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'password' => $hashed_password
                ]);
                
                setFlashMessage('success', 'Registration successful! Please login.');
                header("Location: login.php");
                exit();
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<main class="container section-padding">
    <div class="auth-panel-card">
        <div class="auth-header">
            <h2>Create Account</h2>
            <p>Join UrbanLook today for a premium shopping experience</p>
        </div>
        
        <?php if (!empty($errors)): ?>
            <div class="toast-alert error show" style="position:static; width:100%; margin-bottom:1.5rem; transform:none; opacity:1;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                <div style="display:flex; flex-direction:column;">
                    <?php foreach ($errors as $error): ?>
                        <span style="font-size:0.85rem; font-weight:500;"><?php echo htmlspecialchars($error); ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <form action="signup.php" method="POST" id="signupForm">
            <div class="form-group-block">
                <label for="name">Full Name</label>
                <input type="text" name="name" id="name" required placeholder="Enter your full name" value="<?php echo htmlspecialchars($name); ?>">
            </div>
            
            <div class="form-group-block">
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email" required placeholder="Enter your email address" value="<?php echo htmlspecialchars($email); ?>">
            </div>
            
            <div class="form-group-block">
                <label for="phone">Phone Number</label>
                <input type="tel" name="phone" id="phone" required placeholder="10-digit mobile number" pattern="[0-9]{10}" value="<?php echo htmlspecialchars($phone); ?>">
            </div>
            
            <div class="form-group-block">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" required placeholder="Min 6 characters">
            </div>
            
            <div class="form-group-block">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" name="confirm_password" id="confirm_password" required placeholder="Re-enter password">
            </div>
            
            <button type="submit" class="btn btn-primary" style="width:100%; margin-top:1rem;">Sign Up</button>
        </form>
        
        <p style="text-align:center; font-size:0.9rem; margin-top:1.5rem; color:var(--text-muted);">
            Already have an account? <a href="login.php" style="color:var(--secondary-color); font-weight:600;">Sign In</a>
        </p>
    </div>
</main>

<script>
document.getElementById('signupForm').addEventListener('submit', function(e) {
    const pwd = document.getElementById('password').value;
    const cpwd = document.getElementById('confirm_password').value;
    const phone = document.getElementById('phone').value;
    
    if (pwd.length < 6) {
        e.preventDefault();
        showToast("Password must be at least 6 characters long.", "error");
        return;
    }
    
    if (pwd !== cpwd) {
        e.preventDefault();
        showToast("Passwords do not match.", "error");
        return;
    }
    
    if (!/^[0-9]{10}$/.test(phone)) {
        e.preventDefault();
        showToast("Please enter a valid 10-digit phone number.", "error");
        return;
    }
});
</script>

<?php include 'includes/footer.php'; ?>
