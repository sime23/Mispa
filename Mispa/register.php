<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/includes/functions.php';

startSession();

// Redirect if already logged in
if (User::isLoggedIn()) {
    redirect('./');
}

$error = '';
$success = '';
$pageTitle = 'Sign Up';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        $error = 'Username must be 3-50 characters and contain only letters, numbers, and underscores.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            $user = User::register($username, $email, $password);
            
            if ($user) {
                // Auto-login after registration
                $_SESSION['user_id'] = $user->id;
                $_SESSION['username'] = $user->username;
                
                setFlashMessage('success', 'Welcome to Mispa, ' . $username . '!');
                redirect('./');
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-md mx-auto">
    <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-8">
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-mispa-orange rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-white" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M10 0a10 10 0 1010 10A10 10 0 0010 0zm5.17 6.44a1.35 1.35 0 11-1.35-1.35 1.35 1.35 0 011.35 1.35zM10 14.55a4.92 4.92 0 01-3.14-1.12l.67-.9a3.85 3.85 0 004.94 0l.67.9A4.92 4.92 0 0110 14.55zm-4.27-5a1.35 1.35 0 111.35 1.35 1.35 1.35 0 01-1.35-1.35z"/>
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-white mb-2">Sign Up</h1>
            <p class="text-mispa-muted">Create your Mispa account</p>
        </div>
        
        <?php if ($error): ?>
            <div class="bg-red-500/10 border border-red-500 text-red-400 px-4 py-3 rounded-lg mb-6 flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <?= e($error) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="bg-green-500/10 border border-green-500 text-green-400 px-4 py-3 rounded-lg mb-6 flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <?= e($success) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" class="space-y-5">
            <div>
                <label for="username" class="block text-sm font-medium text-mispa-text mb-2">Username</label>
                <input type="text" id="username" name="username" required 
                       class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-3 text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange transition-colors"
                       placeholder="Choose a username"
                       value="<?= e($_POST['username'] ?? '') ?>"
                       pattern="[a-zA-Z0-9_]{3,50}"
                       title="3-50 characters, letters, numbers, and underscores only">
                <p class="text-xs text-mispa-muted mt-1">3-50 characters, letters, numbers, and underscores only</p>
            </div>
            
            <div>
                <label for="email" class="block text-sm font-medium text-mispa-text mb-2">Email</label>
                <input type="email" id="email" name="email" required 
                       class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-3 text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange transition-colors"
                       placeholder="Enter your email"
                       value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            
            <div>
                <label for="password" class="block text-sm font-medium text-mispa-text mb-2">Password</label>
                <input type="password" id="password" name="password" required 
                       class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-3 text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange transition-colors"
                       placeholder="Create a password"
                       minlength="8">
                <p class="text-xs text-mispa-muted mt-1">At least 8 characters</p>
            </div>
            
            <div>
                <label for="confirm_password" class="block text-sm font-medium text-mispa-text mb-2">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required 
                       class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-3 text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange transition-colors"
                       placeholder="Confirm your password">
            </div>
            
            <button type="submit" class="w-full bg-mispa-orange text-white py-3 rounded-lg font-semibold btn-primary">
                Sign Up
            </button>
        </form>
        
        <div class="mt-6 text-center">
            <p class="text-mispa-muted">
                Already have an account? 
                <a href="login" class="text-mispa-orange hover:underline font-medium">Log In</a>
            </p>
        </div>
        
        <div class="mt-6 text-center">
            <p class="text-xs text-mispa-muted">
                By signing up, you agree to our <a href="#" class="text-mispa-orange hover:underline">Terms of Service</a> and <a href="#" class="text-mispa-orange hover:underline">Privacy Policy</a>.
            </p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>








