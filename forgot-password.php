<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

if (isset($_SESSION['user_id'])) {
    header("Location: " . get_url('account.php'));
    exit;
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $user = fetch_one("SELECT id, name FROM users WHERE email = ?", [$email]);
    
    if ($user) {
        $token = bin2hex(random_bytes(32));
        
        // Clear old tokens for this email
        execute_query("DELETE FROM password_resets WHERE email = ?", [$email]);
        // Insert new token
        execute_query("INSERT INTO password_resets (email, token) VALUES (?, ?)", [$email, $token]);
        
        // Generate Reset Link
        $reset_link = FULL_BASE_URL . "reset-password.php?token=" . $token;

        // For Live Mode: Send actual email
        $subject = "Reset Your Driyum Password";
        $email_content = "
            <div style='font-family: sans-serif; padding: 20px; color: #333;'>
                <h2 style='color: #24B25D;'>Hello, {$user['name']}!</h2>
                <p>You requested to reset your password for your Driyum account.</p>
                <p>Click the button below to set a new password. This link will expire in 1 hour.</p>
                <a href='{$reset_link}' style='display: inline-block; padding: 12px 24px; background-color: #000; color: #fff; text-decoration: none; border-radius: 8px; font-weight: bold;'>Reset Password</a>
                <p style='margin-top: 20px; font-size: 12px; color: #999;'>If you didn't request this, you can safely ignore this email.</p>
            </div>
        ";
        
        send_email($email, $subject, $email_content);
        
        $success = "If an account exists for this email, you will receive a reset link shortly.";
    } else {
        $success = "If an account exists for this email, you will receive a reset link shortly.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php 
    $page_title = 'Forgot Password';
    $page_description = 'Reset your DRIYUM account password easily.';
    include 'includes/head.php'; 
    ?>
</head>
<body class="bg-[#f6f7f5] text-slate-900 font-sans antialiased min-h-screen flex items-center justify-center p-4 sm:p-6">

    <main class="w-full max-w-md bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="bg-[#004F42] px-6 py-4 flex items-center justify-between">
            <a href="<?php echo get_url(''); ?>" class="inline-flex items-center gap-2 text-xs font-semibold text-emerald-100/90 hover:text-white transition-colors">
                <i class="fas fa-arrow-left text-[11px] text-[#19DC7E]" aria-hidden="true"></i>
                <span>Back to Store</span>
            </a>
            <span class="text-xs font-semibold text-[#19DC7E]">Account recovery</span>
        </div>

        <div class="p-6 sm:p-8">
            <div class="text-center mb-6">
                <a href="<?php echo get_url('index'); ?>" class="inline-block mb-4">
                    <img src="<?php echo get_url('assets/images/logo.svg'); ?>" alt="Driyum" class="h-8 w-auto mx-auto">
                </a>
                <h1 class="!text-2xl font-heading font-bold text-slate-900">Forgot Password</h1>
                <p class="text-sm text-slate-500 mt-1.5">Enter your email and we will send a password reset link.</p>
            </div>

            <?php if ($success): ?>
                <div class="bg-emerald-50 border border-emerald-200/80 rounded-xl p-6 text-center space-y-3">
                    <div class="w-11 h-11 rounded-xl bg-[#004F42] text-[#19DC7E] flex items-center justify-center mx-auto">
                        <i class="fas fa-envelope-circle-check text-lg" aria-hidden="true"></i>
                    </div>
                    <p class="text-sm font-semibold text-slate-900 leading-relaxed"><?php echo htmlspecialchars($success); ?></p>
                    <a href="<?php echo get_url('login'); ?>"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-xs font-semibold transition-colors">
                        <span>Return to Sign In</span>
                        <i class="fas fa-arrow-right text-[11px] text-[#19DC7E]" aria-hidden="true"></i>
                    </a>
                </div>
            <?php else: ?>
                <form method="POST" class="space-y-5">
                    <div>
                        <label for="forgot-email" class="block text-xs font-semibold text-slate-600 mb-1.5">Email address</label>
                        <input id="forgot-email"
                               type="email"
                               name="email"
                               required
                               autocomplete="email"
                               placeholder="hello@example.com"
                               class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none transition-all">
                    </div>

                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-sm font-semibold transition-colors cursor-pointer">
                        <span>Send Reset Link</span>
                        <i class="fas fa-paper-plane text-xs text-[#19DC7E]" aria-hidden="true"></i>
                    </button>
                </form>
            <?php endif; ?>

            <div class="mt-6 pt-5 border-t border-slate-100 text-center text-xs sm:text-sm text-slate-500">
                Remembered your password?
                <a href="<?php echo get_url('login'); ?>" class="font-semibold text-[#004F42] hover:underline ml-1">
                    Sign In
                </a>
            </div>
        </div>
    </main>

</body>
</html>


