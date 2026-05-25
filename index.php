<?php
session_start();

// Show errors in dev, suppress in production
// Set to false on live server
define('DEV_MODE', true);
if (DEV_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

include('includes/dbconnection.php');

// Already logged in? Skip the login page
if (isset($_SESSION['sturecmsaid'])) {
    header('Location: dashboard.php');
    exit;
}

if (isset($_POST['login'])) {
    $username     = trim($_POST['username'] ?? '');
    $inputPassword = $_POST['password'] ?? '';

    $sql   = "SELECT ID, Password FROM tbladmin WHERE UserName = :username";
    $query = $dbh->prepare($sql);
    $query->bindParam(':username', $username, PDO::PARAM_STR);
    $query->execute();
    $admin = $query->fetch(PDO::FETCH_OBJ);

    $isValidLogin = $admin && isset($admin->Password)
                    && password_verify($inputPassword, $admin->Password);

    if ($isValidLogin) {
        // Regenerate session ID on login to prevent session fixation
        session_regenerate_id(true);

        $_SESSION['sturecmsaid'] = $admin->ID;
        $_SESSION['login']       = $username;

        // Remember me: store ONLY the username cookie — never the password
        if (!empty($_POST['remember'])) {
            setcookie('user_login', $username, [
                'expires'  => time() + (30 * 24 * 60 * 60), // 30 days (not 10 years)
                'path'     => '/',
                'httponly' => true,   // JS cannot read it
                'samesite' => 'Lax',
            ]);
        } else {
            // Clear cookie if "remember me" was unchecked
            if (isset($_COOKIE['user_login'])) {
                setcookie('user_login', '', time() - 3600, '/');
            }
        }

        header('Location: dashboard.php');
        exit;
    } else {
        $loginError = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampusDesk - Education Management System | Admin Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50%       { transform: translateY(-15px); }
        }
        .floating    { animation: float 6s ease-in-out infinite; }
        .gradient-bg { background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 50%, #a855f7 100%); }
        .login-card  { backdrop-filter: blur(16px) saturate(180%); -webkit-backdrop-filter: blur(16px) saturate(180%); }
        .input-focus:focus { box-shadow: 0 0 0 3px rgba(99,102,241,0.3); }
        .btn-hover:hover  { transform: translateY(-2px); box-shadow: 0 10px 25px -5px rgba(79,70,229,0.4); }
        .btn-hover:active { transform: translateY(0); }
    </style>
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center p-4">

    <!-- Floating decorative elements -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none">
        <div class="absolute top-1/4 left-1/4 w-32 h-32 rounded-full bg-purple-300 opacity-10 floating" style="animation-delay:0s"></div>
        <div class="absolute top-1/3 right-1/4 w-40 h-40 rounded-full bg-indigo-300 opacity-10 floating" style="animation-delay:1s"></div>
        <div class="absolute bottom-1/4 right-1/3 w-28 h-28 rounded-full bg-blue-300 opacity-10 floating" style="animation-delay:2s"></div>
        <div class="absolute bottom-1/3 left-1/4 w-36 h-36 rounded-full bg-violet-300 opacity-10 floating" style="animation-delay:3s"></div>
    </div>

    <div class="login-card bg-white/10 border border-white/20 rounded-2xl shadow-xl overflow-hidden w-full max-w-md animate__animated animate__fadeInUp">
        <div class="p-8">

            <!-- Logo -->
            <div class="flex flex-col items-center mb-8">
                <div class="flex items-center">
                    <img src="assets/images/logo-icon.png" alt="CampusDesk" class="h-8">
                    <span class="ml-2 text-xl font-semibold text-white">CampusDesk</span>
                </div>
                <p class="mt-2 text-sm text-white/60">Education Management System</p>
            </div>

            <!-- Server-side error (PHP, not JS alert) -->
            <?php if (!empty($loginError)): ?>
            <div class="mb-4 p-3 bg-red-500/20 border border-red-400/40 rounded-lg text-red-100 text-sm text-center">
                <?php echo htmlspecialchars($loginError); ?>
            </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form class="space-y-6" method="post" autocomplete="on">
                <div class="space-y-2">
                    <label class="block text-sm font-medium text-white">Username</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-user text-indigo-300"></i>
                        </div>
                        <input
                            type="text"
                            name="username"
                            autocomplete="username"
                            class="input-focus w-full pl-10 pr-3 py-3 bg-white/10 border border-white/20 rounded-lg text-white placeholder-white/50 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition duration-200"
                            placeholder="Enter username"
                            required
                            value="<?php echo isset($_COOKIE['user_login']) ? htmlspecialchars($_COOKIE['user_login'], ENT_QUOTES) : ''; ?>"
                        >
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="block text-sm font-medium text-white">Password</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-lock text-indigo-300"></i>
                        </div>
                        <input
                            type="password"
                            name="password"
                            autocomplete="current-password"
                            id="passwordField"
                            class="input-focus w-full pl-10 pr-10 py-3 bg-white/10 border border-white/20 rounded-lg text-white placeholder-white/50 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition duration-200"
                            placeholder="Enter password"
                            required
                        >
                        <!-- Password toggle — no cookie pre-fill, ever -->
                        <button type="button" onclick="togglePwd()" class="absolute inset-y-0 right-0 pr-3 flex items-center text-indigo-300 hover:text-white">
                            <i class="fas fa-eye" id="pwdEyeIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <input
                            id="remember"
                            name="remember"
                            type="checkbox"
                            class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-white/30 rounded"
                            <?php echo isset($_COOKIE['user_login']) ? 'checked' : ''; ?>
                        >
                        <label for="remember" class="ml-2 block text-sm text-white">Remember me</label>
                    </div>
                    <a href="forgot-password.php" class="text-sm font-medium text-indigo-200 hover:text-white transition-colors duration-200">
                        Forgot password?
                    </a>
                </div>

                <button type="submit" name="login" class="btn-hover w-full flex justify-center py-3 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-all duration-300">
                    Sign in
                </button>
            </form>

            <div class="mt-6 text-center">
                <p class="text-xs text-white/60">&copy; <?php echo date('Y'); ?> CampusDesk. All rights reserved.</p>
            </div>
        </div>
    </div>

    <script>
        function togglePwd() {
            const f = document.getElementById('passwordField');
            const i = document.getElementById('pwdEyeIcon');
            if (f.type === 'password') {
                f.type = 'text';
                i.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                f.type = 'password';
                i.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }
    </script>
</body>
</html>
