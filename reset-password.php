<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$token = $_GET['token'] ?? '';
$error = '';
$success = '';

// Verify Token
$reset_request = fetch_one("SELECT *, (created_at < NOW() - INTERVAL 1 HOUR) as is_expired FROM password_resets WHERE token = ?", [$token]);

if (!$reset_request) {
    $error = "This reset link is invalid or has already been used.";
} elseif ($reset_request['is_expired']) {
    $error = "This reset link has expired. Please request a new one.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    
    if ($password !== $confirm) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $email = $reset_request['email'];
        
        // Update User Password
        execute_query("UPDATE users SET password = ? WHERE email = ?", [$hashed, $email]);
        
        // Delete Token
        execute_query("DELETE FROM password_resets WHERE email = ?", [$email]);
        
        set_flash_message("Your password has been reset successfully! You can now log in.", "success");
        header("Location: " . get_url('login.php'));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php 
    $page_title = 'Reset Password';
    include 'includes/head.php'; 
    $token_invalid = (!$reset_request || !empty($reset_request['is_expired']));
    ?>
</head>
<body class="bg-[#f6f7f5] text-slate-900 font-sans antialiased min-h-screen flex items-center justify-center p-4 sm:p-6">

    <main class="w-full max-w-md bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="bg-[#004F42] px-6 py-4 flex items-center justify-between">
            <a href="<?php echo get_url(''); ?>" class="inline-flex items-center gap-2 text-xs font-semibold text-emerald-100/90 hover:text-white transition-colors">
                <i class="fas fa-arrow-left text-[11px] text-[#19DC7E]" aria-hidden="true"></i>
                <span>Back to Store</span>
            </a>
            <span class="text-xs font-semibold text-[#19DC7E]">Account security</span>
        </div>

        <div class="p-6 sm:p-8">
            <div class="text-center mb-6">
                <a href="<?php echo get_url('index'); ?>" class="inline-block mb-4">
                    <img src="<?php echo get_url('assets/images/logo.svg'); ?>" alt="Driyum" class="h-8 w-auto mx-auto">
                </a>
                <h1 class="!text-2xl font-heading font-bold text-slate-900">Set New Password</h1>
                <p class="text-sm text-slate-500 mt-1.5">Choose a strong password to secure your account.</p>
            </div>

            <?php if ($token_invalid): ?>
                <div class="bg-rose-50 border border-rose-200/80 rounded-xl p-6 text-center space-y-3">
                    <div class="w-11 h-11 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto">
                        <i class="fas fa-triangle-exclamation text-lg" aria-hidden="true"></i>
                    </div>
                    <p class="text-sm font-semibold text-rose-800 leading-relaxed"><?php echo htmlspecialchars($error); ?></p>
                    <a href="<?php echo get_url('forgot-password'); ?>"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-xs font-semibold transition-colors">
                        <span>Request New Link</span>
                        <i class="fas fa-arrow-right text-[11px] text-[#19DC7E]" aria-hidden="true"></i>
                    </a>
                </div>
            <?php else: ?>
                <?php if ($error): ?>
                    <div class="bg-rose-50 border border-rose-200/80 text-rose-700 px-4 py-3 rounded-xl mb-5 text-xs sm:text-sm font-semibold flex items-center gap-2.5">
                        <i class="fas fa-circle-exclamation shrink-0" aria-hidden="true"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-5">
                    <div>
                        <label for="new_password" class="block text-xs font-semibold text-slate-600 mb-1.5">New password</label>
                        <div class="relative">
                            <input type="password"
                                   name="password"
                                   id="new_password"
                                   required
                                   autocomplete="new-password"
                                   placeholder="••••••••"
                                   oninput="validatePassword(this.value)"
                                   class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 pr-11 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none transition-all">
                            <button type="button"
                                    onclick="togglePasswordVisibility('new_password', this)"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-slate-400 hover:text-slate-700 transition-colors focus:outline-none cursor-pointer"
                                    aria-label="Toggle password visibility">
                                <i class="fas fa-eye text-sm" aria-hidden="true"></i>
                            </button>
                        </div>

                        <!-- Password Validator UI -->
                        <div id="password-validator" class="mt-3 space-y-2.5 hidden">
                            <div class="h-1.5 w-full bg-slate-100 rounded-full overflow-hidden">
                                <div id="strength-bar" class="h-full w-0 transition-all duration-300 bg-red-500"></div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div id="crit-length" class="text-[11px] font-medium text-gray-400 flex items-center gap-1.5">
                                    <i class="fas fa-circle text-[6px]" aria-hidden="true"></i> 8+ characters
                                </div>
                                <div id="crit-upper" class="text-[11px] font-medium text-gray-400 flex items-center gap-1.5">
                                    <i class="fas fa-circle text-[6px]" aria-hidden="true"></i> Uppercase
                                </div>
                                <div id="crit-number" class="text-[11px] font-medium text-gray-400 flex items-center gap-1.5">
                                    <i class="fas fa-circle text-[6px]" aria-hidden="true"></i> One number
                                </div>
                                <div id="crit-special" class="text-[11px] font-medium text-gray-400 flex items-center gap-1.5">
                                    <i class="fas fa-circle text-[6px]" aria-hidden="true"></i> Special character
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="confirm_password" class="block text-xs font-semibold text-slate-600 mb-1.5">Confirm password</label>
                        <div class="relative">
                            <input type="password"
                                   name="confirm_password"
                                   id="confirm_password"
                                   required
                                   autocomplete="new-password"
                                   placeholder="••••••••"
                                   class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 pr-11 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none transition-all">
                            <button type="button"
                                    onclick="togglePasswordVisibility('confirm_password', this)"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-slate-400 hover:text-slate-700 transition-colors focus:outline-none cursor-pointer"
                                    aria-label="Toggle confirm password visibility">
                                <i class="fas fa-eye text-sm" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-sm font-semibold transition-colors cursor-pointer">
                        <span>Update Password</span>
                        <i class="fas fa-lock text-xs text-[#19DC7E]" aria-hidden="true"></i>
                    </button>
                </form>
            <?php endif; ?>

            <div class="mt-6 pt-5 border-t border-slate-100 text-center text-xs sm:text-sm text-slate-500">
                Back to
                <a href="<?php echo get_url('login'); ?>" class="font-semibold text-[#004F42] hover:underline ml-1">
                    Sign In
                </a>
            </div>
        </div>
    </main>

</body>
</html>


