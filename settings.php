<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . get_url('login.php'));
    exit;
}

$user = fetch_one("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $name = sanitize_input($_POST['name']);
        execute_query("UPDATE users SET name = ? WHERE id = ?", [$name, $_SESSION['user_id']]);
        $_SESSION['user_name'] = $name;
        set_flash_message("Profile updated successfully!");
        header("Location: " . get_url('settings.php'));
        exit;
    } elseif ($action === 'change_password') {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        if (password_verify($current, $user['password'])) {
            if ($new === $confirm) {
                $hashed = password_hash($new, PASSWORD_DEFAULT);
                execute_query("UPDATE users SET password = ? WHERE id = ?", [$hashed, $_SESSION['user_id']]);
                set_flash_message("Password changed successfully!");
                header("Location: " . get_url('settings.php'));
                exit;
            } else {
                $error = "New passwords do not match.";
            }
        } else {
            $error = "Current password is incorrect.";
        }
    }
}

$flash = get_flash_message();
$active_user_tab = 'settings';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php 
    $page_title = 'Account Settings';
    include 'includes/head.php'; 
    ?>
</head>
<body class="bg-[#f6f7f5] font-sans text-slate-900">

    <?php include 'includes/header.php'; ?>

    <main class="container mx-auto px-4 lg:px-8 py-8 lg:py-12 min-h-[75vh]">
        <div class="flex flex-col lg:flex-row gap-6 lg:gap-8 items-start">
            
            <?php include 'includes/user_sidebar.php'; ?>

            <!-- MAIN CONTENT -->
            <div class="flex-1 min-w-0 w-full space-y-6">
                <div>
                    <h1 class="text-2xl md:text-3xl font-heading font-bold text-slate-900">Account Settings</h1>
                    <p class="text-xs md:text-sm text-slate-500 mt-1">Manage your profile information and password security</p>
                </div>

                <?php if ($flash): ?>
                    <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-semibold flex items-center gap-2.5">
                        <i class="fas fa-check-circle text-emerald-600 text-sm" aria-hidden="true"></i>
                        <span><?php echo htmlspecialchars($flash['message']); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center gap-2.5">
                        <i class="fas fa-exclamation-circle text-rose-600 text-sm" aria-hidden="true"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- PROFILE FORM -->
                    <section class="bg-white rounded-2xl p-6 sm:p-7 border border-slate-200/80 shadow-2xs">
                        <div class="flex items-center gap-3 pb-4 mb-5 border-b border-slate-100">
                            <div class="w-9 h-9 rounded-xl bg-emerald-50 text-[#004F42] flex items-center justify-center border border-emerald-100">
                                <i class="fas fa-user text-xs" aria-hidden="true"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-heading font-bold text-slate-900">Personal Info</h3>
                                <p class="text-xs text-slate-500">Name displayed on orders and invoices</p>
                            </div>
                        </div>

                        <form method="POST" class="space-y-4">
                            <input type="hidden" name="action" value="update_profile">
                            <div>
                                <label for="settings-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Full Name</label>
                                <input id="settings-name" type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-sm font-medium text-slate-900 focus:bg-white focus:border-[#004F42] focus:outline-none transition-colors">
                            </div>
                            <div>
                                <label for="settings-email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email Address</label>
                                <input id="settings-email" type="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled class="w-full px-3.5 py-2.5 rounded-xl bg-slate-100 border border-slate-200 text-sm text-slate-500 cursor-not-allowed">
                                <p class="text-[11px] text-slate-400 mt-1">Email address cannot be changed directly.</p>
                            </div>
                            <div class="pt-2">
                                <button type="submit" class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-[#004F42] hover:bg-[#003a31] text-white text-sm font-semibold transition-colors cursor-pointer">
                                    Save Profile
                                </button>
                            </div>
                        </form>
                    </section>

                    <!-- PASSWORD FORM -->
                    <section class="bg-white rounded-2xl p-6 sm:p-7 border border-slate-200/80 shadow-2xs">
                        <div class="flex items-center gap-3 pb-4 mb-5 border-b border-slate-100">
                            <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center border border-slate-200/70">
                                <i class="fas fa-lock text-xs" aria-hidden="true"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-heading font-bold text-slate-900">Change Password</h3>
                                <p class="text-xs text-slate-500">Keep your account protected</p>
                            </div>
                        </div>

                        <form method="POST" class="space-y-4">
                            <input type="hidden" name="action" value="change_password">
                            <div>
                                <label for="settings-curr-pw" class="block text-xs font-semibold text-slate-700 mb-1.5">Current Password</label>
                                <div class="relative">
                                    <input id="settings-curr-pw" type="password" name="current_password" required placeholder="Enter current password" class="w-full px-3.5 py-2.5 pr-10 rounded-xl bg-slate-50 border border-slate-200 text-sm font-medium text-slate-900 focus:bg-white focus:border-[#004F42] focus:outline-none transition-colors">
                                    <button type="button" onclick="togglePasswordVisibility('settings-curr-pw', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 p-1" aria-label="Toggle password visibility">
                                        <i class="fas fa-eye text-xs" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label for="settings-new-pw" class="block text-xs font-semibold text-slate-700 mb-1.5">New Password</label>
                                <div class="relative">
                                    <input id="settings-new-pw" type="password" name="new_password" required placeholder="Enter new password" class="w-full px-3.5 py-2.5 pr-10 rounded-xl bg-slate-50 border border-slate-200 text-sm font-medium text-slate-900 focus:bg-white focus:border-[#004F42] focus:outline-none transition-colors">
                                    <button type="button" onclick="togglePasswordVisibility('settings-new-pw', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 p-1" aria-label="Toggle password visibility">
                                        <i class="fas fa-eye text-xs" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label for="settings-conf-pw" class="block text-xs font-semibold text-slate-700 mb-1.5">Confirm New Password</label>
                                <div class="relative">
                                    <input id="settings-conf-pw" type="password" name="confirm_password" required placeholder="Re-enter new password" class="w-full px-3.5 py-2.5 pr-10 rounded-xl bg-slate-50 border border-slate-200 text-sm font-medium text-slate-900 focus:bg-white focus:border-[#004F42] focus:outline-none transition-colors">
                                    <button type="button" onclick="togglePasswordVisibility('settings-conf-pw', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 p-1" aria-label="Toggle password visibility">
                                        <i class="fas fa-eye text-xs" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="pt-2">
                                <button type="submit" class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-slate-900 hover:bg-[#004F42] text-white text-sm font-semibold transition-colors cursor-pointer">
                                    Update Password
                                </button>
                            </div>
                        </form>
                    </section>
                </div>
            </div>

        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
