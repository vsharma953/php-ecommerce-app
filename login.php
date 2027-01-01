<?php
require_once 'includes/config.php';

if (isLoggedIn()) {
    header("Location: " . (isAdmin() ? "admin/index.php" : "index.php"));
    exit;
}

$active_tab = ($_GET['role'] ?? $_POST['login_type'] ?? 'user') === 'admin' ? 'admin' : 'user';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_type = ($_POST['login_type'] ?? 'user') === 'admin' ? 'admin' : 'user';
    $active_tab = $login_type;
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = ?");
    $stmt->execute([$email, $login_type]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['role'] = $user['role'];

        if ($user['role'] === 'admin') {
            header("Location: admin/index.php");
        } else {
            $redirect = $_GET['redirect'] ?? 'index.php';
            header("Location: " . $redirect);
        }
        exit;
    } else {
        $error = ($login_type === 'admin')
            ? "Invalid admin credentials."
            : "Invalid email or password.";
    }
}

include 'includes/header.php';
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                    <ul class="nav nav-pills nav-fill mb-3">
                        <li class="nav-item">
                            <a class="nav-link <?= $active_tab === 'user' ? 'active' : '' ?>" href="login.php?role=user">
                                <i class="bi bi-person"></i> Customer Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $active_tab === 'admin' ? 'active bg-dark text-white' : 'text-dark' ?>" href="login.php?role=admin">
                                <i class="bi bi-shield-lock"></i> Admin Login
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body p-4">
                    <h4 class="fw-bold mb-3 text-center">
                        <?= $active_tab === 'admin' ? 'Admin Sign In' : 'Customer Sign In' ?>
                    </h4>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <input type="hidden" name="login_type" value="<?= e($active_tab) ?>">
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required autocomplete="username">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <div class="input-group">
                                <input type="password" name="password" id="loginPassword" class="form-control" required autocomplete="current-password">
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePass()" aria-label="Toggle password">
                                    <i class="bi bi-eye" id="passIcon"></i>
                                </button>
                            </div>
                        </div>
                        <button type="submit" class="btn <?= $active_tab === 'admin' ? 'btn-dark' : 'btn-primary' ?> w-100">
                            <?= $active_tab === 'admin' ? 'Login to Admin Panel' : 'Login' ?>
                        </button>
                    </form>

                    <?php if ($active_tab === 'user'): ?>
                        <p class="text-center mt-3 mb-0 small">New customer? <a href="register.php">Create Account</a></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function togglePass() {
    const input = document.getElementById('loginPassword');
    const icon = document.getElementById('passIcon');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
}
</script>
<?php include 'includes/footer.php'; ?>