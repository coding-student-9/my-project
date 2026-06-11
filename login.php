<?php
// login.php
require_once __DIR__ . '/includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if (isAdmin()) {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    if (empty($password)) {
        $errors[] = "Password is required.";
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Initialize Session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                
                // Sync cart and wishlist from session to DB
                syncCartOnLogin($user['id']);
                syncWishlistOnLogin($user['id']);
                
                // Remember Me Cookie
                if ($remember) {
                    // Set a secure remember cookie for 30 days
                    setcookie('remember_user_email', $user['email'], time() + (86400 * 30), "/");
                } else {
                    // Clear cookie if not checked
                    if (isset($_COOKIE['remember_user_email'])) {
                        setcookie('remember_user_email', '', time() - 3600, "/");
                    }
                }
                
                setFlashMessage('success', "Welcome back, {$user['name']}!");
                
                // Redirect depending on user role
                if ($user['role'] === 'admin') {
                    header("Location: admin/dashboard.php");
                } else {
                    // If checkout redirect exists
                    if (isset($_SESSION['redirect_after_login'])) {
                        $redir = $_SESSION['redirect_after_login'];
                        unset($_SESSION['redirect_after_login']);
                        header("Location: $redir");
                    } else {
                        header("Location: dashboard.php");
                    }
                }
                exit();
            } else {
                $errors[] = "Invalid email address or password.";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

// Pre-fill email from remember cookie if exists
if (empty($email) && isset($_COOKIE['remember_user_email'])) {
    $email = $_COOKIE['remember_user_email'];
}
?>

<?php include 'includes/header.php'; ?>

<main class="container section-padding">
    <div class="auth-panel-card">
        <div class="auth-header">
            <h2>Welcome Back</h2>
            <p>Sign in to access your orders, cart, and profile</p>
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

        <form action="login.php" method="POST">
            <div class="form-group-block">
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email" required placeholder="Enter your email address" value="<?php echo htmlspecialchars($email); ?>">
            </div>
            
            <div class="form-group-block">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" required placeholder="Enter your password">
            </div>
            
            <div class="form-row-flex">
                <label class="checkbox-flex">
                    <input type="checkbox" name="remember" <?php echo isset($_COOKIE['remember_user_email']) ? 'checked' : ''; ?>>
                    Remember Me
                </label>
                <a href="#" onclick="showToast('Password recovery is disabled for demo purposes.', 'info')" style="color:var(--secondary-color); font-weight:500;">Forgot Password?</a>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width:100%;">Sign In</button>
        </form>
        

        <p style="text-align:center; font-size:0.9rem; margin-top:1.5rem; color:var(--text-muted);">
            New customer? <a href="signup.php" style="color:var(--secondary-color); font-weight:600;">Create Account</a>
        </p>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
