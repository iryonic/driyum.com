<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (isset($_SESSION['user_id'])) {
    header("Location: " . get_url('account'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $remember = isset($_POST['remember']);
    
    $user = fetch_one("SELECT * FROM users WHERE email = ?", [$email]);
    
    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['is_admin'] = (int)($user['is_admin'] ?? 0);
        
        // Handle Secure Remember Me
        if ($remember) {
            $token = create_remember_token($user);
            setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/', '', false, true);
        }
        
        if ($user['is_admin'] == 1) {
            $redirect = get_url('admin/index.php');
        } else {
            $redirect = $_SESSION['redirect_url'] ?? get_url('account');
            // Security: Prevent redirecting non-admins to admin pages
            if (strpos($redirect, 'admin/') !== false) {
                $redirect = get_url('account');
            }
        }
        
        unset($_SESSION['redirect_url']);
        set_flash_message("Welcome back, " . $user['name'] . "!");
        header("Location: $redirect");
        exit;
    } else {
        set_flash_message($user ? "Invalid password." : "Account not found.", "error");
    }
}

if (isset($_GET['msg'])) {
    switch ($_GET['msg']) {
        case 'logged_out':
            set_flash_message("You have been successfully logged out. See you soon!", "success");
            break;
        case 'login_required':
            set_flash_message("Please log in to continue.", "error");
            break;
    }
}

$flash = get_flash_message();
$error = $flash ? $flash['message'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php 
    $page_title = 'Sign In';
    $page_description = "Sign in to your DRIYUM account to access your snack wishlist, manage orders, and unlock mountain-fresh deals.";
    include 'includes/head.php'; 
    ?>
</head>
<body class="bg-[#f6f7f5] text-slate-900 font-sans antialiased min-h-screen flex items-center justify-center p-4 sm:p-6">

    <main class="w-full max-w-4xl bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden grid grid-cols-1 md:grid-cols-12">

        <!-- Left Brand Panel -->
        <div class="md:col-span-5 bg-[#004F42] p-8 sm:p-10 text-white flex flex-col justify-between gap-8">
            <div class="flex items-center justify-between gap-4">
                <a href="<?php echo get_url(''); ?>" class="inline-flex items-center gap-2 text-xs font-semibold text-emerald-100/90 hover:text-white transition-colors">
                    <i class="fas fa-arrow-left text-[11px] text-[#19DC7E]" aria-hidden="true"></i>
                    <span>Back to Store</span>
                </a>
                <span class="px-2.5 py-1 rounded-lg bg-white/10 border border-white/15 text-[11px] font-semibold text-[#19DC7E]">
                    Customer Portal
                </span>
            </div>

            <div>
                <p class="text-xs font-semibold text-[#19DC7E] mb-2">Welcome back</p>
                <h1 class="!text-2xl sm:!text-3xl font-heading font-bold text-white leading-snug">
                    Sign in to your Driyum account
                </h1>
                <p class=" hidden md:block text-sm text-emerald-100/80 mt-3 leading-relaxed">
                    Track shipments in real time, download order invoices, and reorder your favourite snacks in seconds.
                </p>
            </div>

            <ul class=" hidden md:block space-y-2.5 text-xs text-emerald-100/85 border-t border-white/15 pt-5">
                <li class="flex items-center gap-2.5">
                    <i class="fas fa-check text-[10px] text-[#19DC7E]" aria-hidden="true"></i>
                    <span>Live shipment & courier status</span>
                </li>
                <li class="flex items-center gap-2.5">
                    <i class="fas fa-check text-[10px] text-[#19DC7E]" aria-hidden="true"></i>
                    <span>Saved wishlist & instant reorders</span>
                </li>
                <li class="flex items-center gap-2.5">
                    <i class="fas fa-check text-[10px] text-[#19DC7E]" aria-hidden="true"></i>
                    <span>Tax invoices ready when confirmed</span>
                </li>
            </ul>
        </div>

        <!-- Right Form Panel -->
        <div class="md:col-span-7 p-6 sm:p-10 flex flex-col justify-center">
            <div class="mb-6">
                <h2 class="!text-2xl font-heading font-bold text-slate-900">Sign In</h2>
                <p class="text-sm text-slate-500 mt-1">Enter your email and password to continue.</p>
            </div>

            <?php if ($flash): ?>
                <div class="<?php echo $flash['type'] === 'error' ? 'bg-rose-50 border border-rose-200/80 text-rose-700' : 'bg-emerald-50 border border-emerald-200/80 text-emerald-700'; ?> px-4 py-3 rounded-xl mb-6 text-xs sm:text-sm font-semibold flex items-center gap-2.5">
                    <i class="fas <?php echo $flash['type'] === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check'; ?> shrink-0" aria-hidden="true"></i>
                    <span><?php echo htmlspecialchars($flash['message']); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-5">
                <div>
                    <label for="login-email" class="block text-xs font-semibold text-slate-600 mb-1.5">Email address</label>
                    <input id="login-email"
                           type="email"
                           name="email"
                           required
                           autocomplete="email"
                           placeholder="hello@example.com"
                           class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none transition-all">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="login-password" class="block text-xs font-semibold text-slate-600">Password</label>
                        <a href="<?php echo get_url('forgot-password'); ?>" class="text-xs font-semibold text-[#004F42] hover:underline">
                            Forgot password?
                        </a>
                    </div>
                    <div class="relative">
                        <input type="password"
                               name="password"
                               id="login-password"
                               required
                               autocomplete="current-password"
                               placeholder="••••••••"
                               class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 pr-11 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none transition-all">
                        <button type="button"
                                onclick="togglePasswordVisibility('login-password', this)"
                                class="absolute right-3 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-slate-400 hover:text-slate-700 transition-colors focus:outline-none cursor-pointer"
                                aria-label="Toggle password visibility">
                            <i class="fas fa-eye text-sm" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                    <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-[#004F42] focus:ring-[#004F42]">
                    <span class="text-xs font-medium text-slate-600">Keep me signed in for 30 days</span>
                </label>

                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-sm font-semibold transition-colors cursor-pointer">
                    <span>Sign In</span>
                    <i class="fas fa-arrow-right text-xs text-[#19DC7E]" aria-hidden="true"></i>
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-100 text-center text-xs sm:text-sm text-slate-500">
                New to Driyum?
                <a href="<?php echo get_url('register'); ?>" class="font-semibold text-[#004F42] hover:underline ml-1">
                    Create an account
                </a>
            </div>
        </div>
    </main>

</body>
</html>


