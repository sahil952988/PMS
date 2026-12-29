<?php
require_once __DIR__ . '/auth_check.php';

ensure_user_location_column($conn);

$error = '';
if (($_GET['error'] ?? '') === 'disabled') {
    $error = 'Your account has been disabled by the Super Admin. Please contact support.';
} elseif (($_GET['error'] ?? '') === 'invalid') {
    $error = 'Your session is no longer valid. Please log in again.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Security check failed. Please refresh and try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = 'Please enter both username and password.';
        } else {
            $stmt = $conn->prepare(
                "SELECT id, organization_id, location_id, username, password, full_name, role, status
                 FROM users
                 WHERE username = ?
                 LIMIT 1"
            );
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            if (!$user || !password_verify($password, $user['password'])) {
                $error = 'Invalid username or password.';
            } elseif ($user['status'] !== 'active') {
                $error = 'Your account has been disabled by the Super Admin. Please contact support.';
            } else {
                session_regenerate_id(true);

                // Clear any legacy shared keys
                unset(
                    $_SESSION['admin_id'],
                    $_SESSION['admin_username'],
                    $_SESSION['admin_name'],
                    $_SESSION['admin_role'],
                    $_SESSION['admin_org_id'],
                    $_SESSION['admin_location_id']
                );

                // Store Super Admin and Parking Owner in SEPARATE session namespaces
                // so both panels can stay logged in simultaneously in different tabs.
                if ($user['role'] === 'super_admin') {
                    $_SESSION['superadmin_id'] = (int)$user['id'];
                    $_SESSION['superadmin_username'] = $user['username'];
                    $_SESSION['superadmin_name'] = $user['full_name'] ?: $user['username'];
                    $_SESSION['superadmin_role'] = $user['role'];
                    redirect_admin('/parking/admin/superadmin.php');
                }

                $_SESSION['owner_id'] = (int)$user['id'];
                $_SESSION['owner_username'] = $user['username'];
                $_SESSION['owner_name'] = $user['full_name'] ?: $user['username'];
                $_SESSION['owner_role'] = $user['role'];
                $_SESSION['owner_org_id'] = $user['organization_id'] !== null ? (int)$user['organization_id'] : null;
                $_SESSION['owner_location_id'] = $user['location_id'] !== null ? (int)$user['location_id'] : null;
                redirect_admin('/parking/admin/owner.php');
            }
        }
    }
}

$hasSuperSession = !empty($_SESSION['superadmin_id']);
$hasOwnerSession = !empty($_SESSION['owner_id']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin &amp; Owner Login | Parking Management</title>
  <link rel="stylesheet" href="/parking/admin/style.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="login-body">
  <div class="login-wrapper">
    <div class="login-box">
      <div class="login-brand">
        <a href="/parking/index.php">
          <img src="/parking/assets/images/logo.png" alt="Parking System Logo">
        </a>
        <h1>Admin Portal</h1>
        <p>Sign in as Super Admin or Parking Owner</p>
      </div>

      <?php if ($hasSuperSession || $hasOwnerSession): ?>
        <div class="alert alert-info" style="flex-direction:column;align-items:flex-start;gap:6px;">
          <div style="font-weight:600;"><i class="fa-solid fa-circle-info"></i> Active Sessions:</div>
          <?php if ($hasSuperSession): ?>
            <div>
              Super Admin: <strong><?php echo e($_SESSION['superadmin_name'] ?? 'superadmin'); ?></strong> —
              <a href="/parking/admin/superadmin.php" style="text-decoration:underline;font-weight:600;">Open Panel</a>
            </div>
          <?php endif; ?>
          <?php if ($hasOwnerSession): ?>
            <div>
              Parking Owner: <strong><?php echo e($_SESSION['owner_name'] ?? $_SESSION['owner_username'] ?? 'Owner'); ?></strong> —
              <a href="/parking/admin/owner.php" style="text-decoration:underline;font-weight:600;">Open Panel</a>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error">
          <i class="fa-solid fa-circle-exclamation"></i>
          <span><?php echo e($error); ?></span>
        </div>
      <?php endif; ?>

      <form method="post" action="" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

        <div class="form-group">
          <label for="username">Username</label>
          <div class="input-icon">
            <i class="fa-regular fa-user"></i>
            <input type="text" id="username" name="username" placeholder="Enter your username"
              value="<?php echo e($_POST['username'] ?? ''); ?>" required autofocus>
          </div>
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <div class="input-icon">
            <i class="fa-solid fa-lock"></i>
            <input type="password" id="password" name="password" placeholder="Enter your password" required>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">
          <i class="fa-solid fa-right-to-bracket"></i> Sign In
        </button>
      </form>

      <div class="login-footer">
        <a href="/parking/index.php">
          <i class="fa-solid fa-arrow-left"></i> Back to Parking Website
        </a>
      </div>
    </div>
  </div>
</body>

</html>
