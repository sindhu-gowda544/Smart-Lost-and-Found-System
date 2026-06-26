<?php
session_start();
require_once 'config.php';
require_once 'db.php';

// Already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';

    if ($action === 'login') {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            $error = 'Please enter your email and password.';
        } else {
            $user = getUserByEmail($email);
            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email']= $user['email'];
                $_SESSION['user_role'] = $user['role'];
                header('Location: index.php');
                exit;
            } else {
                $error = 'Invalid email or password.';
            }
        }
    } elseif ($action === 'register') {
        $name     = trim($_POST['reg_name'] ?? '');
        $email    = trim($_POST['reg_email'] ?? '');
        $password = $_POST['reg_password'] ?? '';
        $confirm  = $_POST['reg_confirm'] ?? '';

        if (!$name || !$email || !$password) {
            $error = 'All fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } elseif (getUserByEmail($email)) {
            $error = 'An account with this email already exists.';
        } else {
            $result = registerUser($name, $email, $password);
            if ($result['success']) {
                $user = getUserByEmail($email);
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email']= $user['email'];
                $_SESSION['user_role'] = $user['role'];
                header('Location: index.php');
                exit;
            } else {
                $error = $result['message'];
            }
        }
    }
}

$tab = $_GET['tab'] ?? 'login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FindIt — Login</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --bg: #f5f2ed; --surface: #fff; --border: #e0d9d0; --border2: #c8bfb4;
            --text: #1a1612; --text2: #6b6059; --text3: #9e9287;
            --accent: #e84545; --accent-green: #1a7a4a; --accent-blue: #2d5be3;
            --radius: 16px; --radius-sm: 10px;
        }
        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg); color: var(--text);
            min-height: 100vh; display: flex; align-items: center; justify-content: center;
            padding: 24px; position: relative; overflow: hidden;
        }
        /* Animated background orbs */
        .orb {
            position: fixed; border-radius: 50%; filter: blur(90px); opacity: 0.15;
            animation: float 10s ease-in-out infinite; z-index: 0;
        }
        .orb1 { width: 500px; height: 500px; background: #e84545; top: -150px; left: -150px; }
        .orb2 { width: 400px; height: 400px; background: #1a7a4a; bottom: -100px; right: -100px; animation-delay: -4s; }
        .orb3 { width: 300px; height: 300px; background: #d4920a; top: 50%; left: 50%; transform: translate(-50%,-50%); animation-delay: -7s; }
        @keyframes float { 0%,100%{transform:translateY(0) scale(1)} 50%{transform:translateY(-30px) scale(1.08)} }

        /* Card */
        .card {
            position: relative; z-index: 1;
            background: var(--surface); border-radius: var(--radius);
            border: 1.5px solid var(--border); padding: 44px 40px;
            width: 100%; max-width: 440px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            animation: slideUp 0.5s cubic-bezier(0.16,1,0.3,1);
        }
        @keyframes slideUp { from { opacity:0; transform:translateY(30px); } }

        /* Logo */
        .logo {
            display: flex; align-items: center; gap: 10px;
            justify-content: center; margin-bottom: 32px;
        }
        .logo-icon { font-size: 28px; color: var(--accent); animation: spin 8s linear infinite; display:inline-block; }
        @keyframes spin { to { transform: rotate(360deg); } }
        .logo-text { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 26px; letter-spacing: -1px; }

        /* Tabs */
        .tabs {
            display: flex; background: var(--bg); border-radius: var(--radius-sm);
            padding: 4px; margin-bottom: 28px; border: 1.5px solid var(--border);
        }
        .tab-btn {
            flex: 1; padding: 10px; border: none; background: transparent; cursor: pointer;
            font-family: 'Syne', sans-serif; font-weight: 700; font-size: 14px;
            border-radius: calc(var(--radius-sm) - 2px); color: var(--text2);
            transition: all 0.2s;
        }
        .tab-btn.active { background: var(--text); color: white; }

        /* Form */
        .form-section { display: none; }
        .form-section.active { display: block; animation: fadeIn 0.3s ease; }
        @keyframes fadeIn { from { opacity:0; } }

        .form-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 22px; margin-bottom: 6px; }
        .form-sub { color: var(--text2); font-size: 14px; margin-bottom: 24px; }

        .form-group { display: flex; flex-direction: column; gap: 7px; margin-bottom: 16px; }
        .form-label { font-family: 'Syne', sans-serif; font-weight: 600; font-size: 13px; }
        .form-input {
            padding: 11px 14px; border: 1.5px solid var(--border);
            border-radius: var(--radius-sm); font-family: 'DM Sans', sans-serif;
            font-size: 14px; color: var(--text); background: var(--bg);
            transition: border-color 0.2s; outline: none; width: 100%;
        }
        .form-input:focus { border-color: var(--accent-blue); background: #fff; }

        .password-wrap { position: relative; }
        .password-wrap .form-input { padding-right: 44px; }
        .toggle-pw {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            background: none; border: none; cursor: pointer; font-size: 18px; color: var(--text3);
        }

        .error-msg {
            background: #fff5f5; border: 1.5px solid #f8b4b4; color: #c0392b;
            padding: 10px 14px; border-radius: var(--radius-sm);
            font-size: 13px; font-weight: 500; margin-bottom: 16px;
            display: flex; align-items: center; gap: 8px;
        }

        .submit-btn {
            width: 100%; padding: 13px; border: none;
            border-radius: var(--radius-sm); cursor: pointer;
            font-family: 'Syne', sans-serif; font-weight: 700; font-size: 15px;
            color: white; transition: all 0.2s; margin-top: 4px;
        }
        .submit-btn.login-btn { background: linear-gradient(135deg, #e84545, #c0392b); }
        .submit-btn.register-btn { background: linear-gradient(135deg, #1a7a4a, #155d38); }
        .submit-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,0,0,0.2); }

        .divider { display: flex; align-items: center; gap: 12px; margin: 20px 0; color: var(--text3); font-size: 12px; }
        .divider::before, .divider::after { content:''; flex:1; height:1px; background:var(--border); }

        .demo-box {
            background: var(--bg); border: 1.5px solid var(--border);
            border-radius: var(--radius-sm); padding: 12px 14px;
            font-size: 13px; color: var(--text2); line-height: 1.8;
        }
        .demo-box strong { color: var(--text); font-weight: 600; }

        .footer-note { text-align: center; margin-top: 20px; font-size: 12px; color: var(--text3); }
    </style>
</head>
<body>
<div class="orb orb1"></div>
<div class="orb orb2"></div>
<div class="orb orb3"></div>

<div class="card">
    <div class="logo">
        <span class="logo-icon">◎</span>
        <span class="logo-text">FindIt</span>
    </div>

    <div class="tabs">
        <button class="tab-btn <?= $tab === 'login' ? 'active' : '' ?>" onclick="switchTab('login')">Sign In</button>
        <button class="tab-btn <?= $tab === 'register' ? 'active' : '' ?>" onclick="switchTab('register')">Register</button>
    </div>

    <?php if ($error): ?>
    <div class="error-msg">✕ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- LOGIN FORM -->
    <div class="form-section <?= $tab === 'login' ? 'active' : '' ?>" id="loginSection">
        <h2 class="form-title">Welcome back</h2>
        <p class="form-sub">Sign in to report or claim lost & found items.</p>
        <form method="POST">
            <input type="hidden" name="action" value="login">
            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-input" placeholder="your@email.com" required
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <div class="password-wrap">
                    <input type="password" name="password" id="loginPw" class="form-input" placeholder="••••••••" required>
                    <button type="button" class="toggle-pw" onclick="togglePw('loginPw', this)">👁</button>
                </div>
            </div>
            <button type="submit" class="submit-btn login-btn">Sign In →</button>
        </form>

        <div class="divider">Demo Credentials</div>
        <div class="demo-box">
            <strong>User:</strong> user@findit.com / <strong>Pass:</strong> password123<br>
            <strong>Admin:</strong> admin@findit.com / <strong>Pass:</strong> admin123
        </div>
    </div>

    <!-- REGISTER FORM -->
    <div class="form-section <?= $tab === 'register' ? 'active' : '' ?>" id="registerSection">
        <h2 class="form-title">Create account</h2>
        <p class="form-sub">Join FindIt and help reunite people with their belongings.</p>
        <form method="POST">
            <input type="hidden" name="action" value="register">
            <div class="form-group">
                <label class="form-label">Full Name</label>
                <input type="text" name="reg_name" class="form-input" placeholder="John Doe" required
                       value="<?= htmlspecialchars($_POST['reg_name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="reg_email" class="form-input" placeholder="your@email.com" required
                       value="<?= htmlspecialchars($_POST['reg_email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <div class="password-wrap">
                    <input type="password" name="reg_password" id="regPw" class="form-input" placeholder="Min. 6 characters" required>
                    <button type="button" class="toggle-pw" onclick="togglePw('regPw', this)">👁</button>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Confirm Password</label>
                <div class="password-wrap">
                    <input type="password" name="reg_confirm" id="regPw2" class="form-input" placeholder="Repeat password" required>
                    <button type="button" class="toggle-pw" onclick="togglePw('regPw2', this)">👁</button>
                </div>
            </div>
            <button type="submit" class="submit-btn register-btn">Create Account →</button>
        </form>
    </div>

    <p class="footer-note">Smart Lost & Found System &copy; <?= date('Y') ?></p>
</div>

<script>
function switchTab(tab) {
    document.getElementById('loginSection').classList.toggle('active', tab === 'login');
    document.getElementById('registerSection').classList.toggle('active', tab === 'register');
    document.querySelectorAll('.tab-btn').forEach((btn, i) => {
        btn.classList.toggle('active', (i === 0 && tab === 'login') || (i === 1 && tab === 'register'));
    });
}
function togglePw(id, btn) {
    const input = document.getElementById(id);
    input.type = input.type === 'password' ? 'text' : 'password';
    btn.textContent = input.type === 'password' ? '👁' : '🙈';
}
</script>
</body>
</html>
