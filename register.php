<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

if (isset($_SESSION['user_id'])) {
    header("Location: " . get_url('account'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = password_hash(trim($_POST['password']), PASSWORD_DEFAULT);
    
    // Check if email exists
    $exists = fetch_one("SELECT id FROM users WHERE email = ?", [$email]);
    
    if ($exists) {
        $error = "That email is already snacking with us.";
    } else {
        $conn = get_db_connection();
        $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $email, $password);
        
        if ($stmt->execute()) {
            $_SESSION['user_id'] = $stmt->insert_id;
            $_SESSION['user_name'] = $name;
            $_SESSION['is_admin'] = 0; // Standard registration is never admin
            set_flash_message("Account created successfully! Welcome to Driyum.");
            header("Location: " . get_url('account'));
            exit;
        } else {
            $error = "Something went wrong.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php 
    $page_title = 'Create Account';
    $page_description = "Join the DRIYUM family today. Create an account to track your snack orders, save your mountain favorites, and get exclusive harvest alerts.";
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
                    New Member
                </span>
            </div>

            <div>
                <p class="text-xs font-semibold text-[#19DC7E] mb-2">Join Driyum</p>
                <h1 class="!text-2xl sm:!text-3xl font-heading font-bold text-white leading-snug">
                    Create your customer account
                </h1>
                <p class="hidden md:block text-sm text-emerald-100/80 mt-3 leading-relaxed">
                    Save favourite packs to your wishlist, check out faster, and view your complete order history anytime.
                </p>
            </div>

            <ul class="hidden md:block space-y-2.5 text-xs text-emerald-100/85 border-t border-white/15 pt-5">
                <li class="flex items-center gap-2.5">
                    <i class="fas fa-check text-[10px] text-[#19DC7E]" aria-hidden="true"></i>
                    <span>Faster repeat checkout</span>
                </li>
                <li class="flex items-center gap-2.5">
                    <i class="fas fa-check text-[10px] text-[#19DC7E]" aria-hidden="true"></i>
                    <span>Wishlist synced across devices</span>
                </li>
                <li class="flex items-center gap-2.5">
                    <i class="fas fa-check text-[10px] text-[#19DC7E]" aria-hidden="true"></i>
                    <span>Full shipment history & invoices</span>
                </li>
            </ul>
        </div>

        <!-- Right Form Panel -->
        <div class="md:col-span-7 p-6 sm:p-10 flex flex-col justify-center">
            <div class="mb-6">
                <h2 class="!text-2xl font-heading font-bold text-slate-900">Create Account</h2>
                <p class="text-sm text-slate-500 mt-1">Fill in your details below to get started.</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-rose-50 border border-rose-200/80 text-rose-700 px-4 py-3 rounded-xl mb-6 text-xs sm:text-sm font-semibold flex items-center gap-2.5">
                    <i class="fas fa-circle-exclamation shrink-0" aria-hidden="true"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <div>
                    <label for="register-name" class="block text-xs font-semibold text-slate-600 mb-1.5">Full name</label>
                    <input id="register-name"
                           type="text"
                           name="name"
                           required
                           autocomplete="name"
                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                           placeholder="Aarav Sharma"
                           class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none transition-all">
                </div>

                <div>
                    <label for="register-email" class="block text-xs font-semibold text-slate-600 mb-1.5">Email address</label>
                    <input id="register-email"
                           type="email"
                           name="email"
                           required
                           autocomplete="email"
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                           placeholder="hello@example.com"
                           class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none transition-all">
                </div>

                <div>
                    <label for="register-password" class="block text-xs font-semibold text-slate-600 mb-1.5">Password</label>
                    <div class="relative">
                        <input type="password"
                               name="password"
                               id="register-password"
                               required
                               autocomplete="new-password"
                               placeholder="••••••••"
                               oninput="validatePassword(this.value)"
                               class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 pr-11 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none transition-all">
                        <button type="button"
                                onclick="togglePasswordVisibility('register-password', this)"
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
                                <i class="fas fa-circle text-[6px]" aria-hidden="true"></i> Uppercase letter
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

                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-sm font-semibold transition-colors cursor-pointer mt-2">
                    <span>Create Account</span>
                    <i class="fas fa-arrow-right text-xs text-[#19DC7E]" aria-hidden="true"></i>
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-100 text-center text-xs sm:text-sm text-slate-500">
                Already have an account?
                <a href="<?php echo get_url('login'); ?>" class="font-semibold text-[#004F42] hover:underline ml-1">
                    Sign In
                </a>
            </div>
        </div>
    </main>

</body>
</html>


