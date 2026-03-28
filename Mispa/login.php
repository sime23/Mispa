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
$pageTitle = 'Log In';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameOrEmail = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($usernameOrEmail) || empty($password)) {
        $error = 'Please enter both username/email and password.';
    } else {
        $user = User::login($usernameOrEmail, $password);
        
        if ($user) {
            setFlashMessage('success', 'Welcome back, ' . $user->username . '!');
            redirect('./');
        } else {
            $error = 'Invalid username/email or password.';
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
            <h1 class="text-2xl font-bold text-white mb-2">Log In</h1>
            <p class="text-mispa-muted">Welcome back to Mispa</p>
        </div>
        
        <?php if ($error): ?>
            <div class="bg-red-500/10 border border-red-500 text-red-400 px-4 py-3 rounded-lg mb-6 flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <?= e($error) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" class="space-y-6">
            <div>
                <label for="username" class="block text-sm font-medium text-mispa-text mb-2">Username or Email</label>
                <input type="text" id="username" name="username" required 
                       class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-3 text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange transition-colors"
                       placeholder="Enter your username or email"
                       value="<?= e($_POST['username'] ?? '') ?>">
            </div>
            
            <div>
                <label for="password" class="block text-sm font-medium text-mispa-text mb-2">Password</label>
                <input type="password" id="password" name="password" required 
                       class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-3 text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange transition-colors"
                       placeholder="Enter your password">
            </div>
            
            <button type="submit" class="w-full bg-mispa-orange text-white py-3 rounded-lg font-semibold btn-primary">
                Log In
            </button>
        </form>
        
        <div class="mt-6 text-center">
            <p class="text-mispa-muted">
                Don't have an account? 
                <a href="register" class="text-mispa-orange hover:underline font-medium">Sign Up</a>
            </p>
        </div>
        
        <div class="mt-8 pt-6 border-t border-mispa-lightgray">
            <p class="text-xs text-mispa-muted text-center">
                Demo credentials:<br>
                User: <strong>sarahsmith</strong> / <strong>password123</strong>
            </p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>








