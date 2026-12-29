<?php
require_once __DIR__ . '/auth_check.php';

$currentAdmin = require_admin($conn, 'super_admin');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Security check failed. Please refresh the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create_owner') {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $fullName = trim($_POST['full_name'] ?? '');
            $locationId = (int)($_POST['location_id'] ?? 0);

            if ($username === '' || $password === '' || $locationId <= 0) {
                $error = 'Username, password, and assigned location are required.';
            } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
                $error = 'Username must be 3-50 characters and contain only letters, numbers, _, ., or -.';
            } elseif (strlen($password) < 6) {
                $error = 'Password must be at least 6 characters long.';
            } else {
                // Verify the selected location exists in your locations table
                $chkLoc = $conn->prepare("SELECT id, name, organization_id FROM locations WHERE id = ? LIMIT 1");
                $chkLoc->bind_param('i', $locationId);
                $chkLoc->execute();
                $locRow = $chkLoc->get_result()->fetch_assoc();

                if (!$locRow) {
                    $error = 'Selected location does not exist.';
                } else {
                    $chkUser = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
                    $chkUser->bind_param('s', $username);
                    $chkUser->execute();
                    if ($chkUser->get_result()->num_rows > 0) {
                        $error = 'That username is already taken. Please choose another one.';
                    } else {
                        $hashed = password_hash($password, PASSWORD_DEFAULT);
                        $displayName = $fullName !== '' ? $fullName : $username;
                        $locOrgId = $locRow['organization_id'] !== null ? (int)$locRow['organization_id'] : null;

                        if ($locOrgId === null) {
                            $ins = $conn->prepare(
                                "INSERT INTO users (organization_id, location_id, username, password, full_name, role, status)
                                 VALUES (NULL, ?, ?, ?, ?, 'admin', 'active')"
                            );
                            $ins->bind_param('isss', $locationId, $username, $hashed, $displayName);
                        } else {
                            $ins = $conn->prepare(
                                "INSERT INTO users (organization_id, location_id, username, password, full_name, role, status)
                                 VALUES (?, ?, ?, ?, ?, 'admin', 'active')"
                            );
                            $ins->bind_param('iisss', $locOrgId, $locationId, $username, $hashed, $displayName);
                        }

                        if ($ins->execute()) {
                            $success = "Parking owner '{$username}' created and assigned to {$locRow['name']}.";
                            $_POST = [];
                        } else {
                            $error = 'Could not create parking owner account. Please try again.';
                        }
                    }
                }
            }
        } elseif ($action === 'update_location') {
            $ownerId = (int)($_POST['owner_id'] ?? 0);
            $locationId = (int)($_POST['location_id'] ?? 0);

            $chkLoc = $conn->prepare("SELECT id, name, organization_id FROM locations WHERE id = ? LIMIT 1");
            $chkLoc->bind_param('i', $locationId);
            $chkLoc->execute();
            $locRow = $chkLoc->get_result()->fetch_assoc();

            if ($ownerId <= 0 || !$locRow) {
                $error = 'Please choose a valid location.';
            } else {
                $locOrgId = $locRow['organization_id'] !== null ? (int)$locRow['organization_id'] : null;
                if ($locOrgId === null) {
                    $updLoc = $conn->prepare(
                        "UPDATE users
                         SET location_id = ?, organization_id = NULL
                         WHERE id = ? AND role IN ('admin', 'staff')"
                    );
                    $updLoc->bind_param('ii', $locationId, $ownerId);
                } else {
                    $updLoc = $conn->prepare(
                        "UPDATE users
                         SET location_id = ?, organization_id = ?
                         WHERE id = ? AND role IN ('admin', 'staff')"
                    );
                    $updLoc->bind_param('iii', $locationId, $locOrgId, $ownerId);
                }

                if ($updLoc->execute()) {
                    $success = "Owner assigned to {$locRow['name']}.";
                } else {
                    $error = 'Could not update owner location.';
                }
            }
        } elseif ($action === 'toggle_status') {
            $ownerId = (int)($_POST['owner_id'] ?? 0);
            $newStatus = ($_POST['new_status'] ?? '') === 'active' ? 'active' : 'inactive';

            $upd = $conn->prepare(
                "UPDATE users
                 SET status = ?
                 WHERE id = ? AND role IN ('admin', 'staff')"
            );
            $upd->bind_param('si', $newStatus, $ownerId);

            if ($upd->execute() && $upd->affected_rows >= 0) {
                $label = $newStatus === 'active' ? 'enabled' : 'disabled';
                $success = "Parking owner account has been {$label}.";
            } else {
                $error = 'Unable to update owner status.';
            }
        }
    }
}

// Fetch ONLY your existing locations (grouped by type) — never adds extra locations
$allLocations = [];
$locationsByType = [];

$resLocs = $conn->query("SELECT id, organization_id, name, type, sector FROM locations ORDER BY id ASC");
if ($resLocs) {
    while ($loc = $resLocs->fetch_assoc()) {
        $allLocations[(int)$loc['id']] = $loc;
        $typeKey = ucfirst(strtolower((string)$loc['type']));
        $locationsByType[$typeKey][] = $loc;
    }
}

// Fetch all parking owners (non-super_admin users)
$owners = [];
$activeCount = 0;
$disabledCount = 0;
$resOwners = $conn->query(
    "SELECT u.id, u.organization_id, u.location_id, u.username, u.full_name, u.role, u.status, u.created_at,
            l.name AS location_name, l.sector AS location_sector
     FROM users u
     LEFT JOIN locations l ON u.location_id = l.id
     WHERE u.role IN ('admin', 'staff')
     ORDER BY u.id DESC"
);
if ($resOwners) {
    while ($row = $resOwners->fetch_assoc()) {
        $owners[] = $row;
        if ($row['status'] === 'active') {
            $activeCount++;
        } else {
            $disabledCount++;
        }
    }
}
$totalOwners = count($owners);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Super Admin Panel | Parking Management</title>
  <link rel="stylesheet" href="/parking/admin/style.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>
  <header class="topbar">
    <div class="topbar-left">
      <a href="/parking/admin/superadmin.php" class="topbar-logo">
        <img src="/parking/assets/images/logo.png" alt="Parking System">
      </a>
      <span class="role-pill"><i class="fa-solid fa-shield-halved"></i> Super Admin</span>
    </div>

    <div class="topbar-right">
      <span class="topbar-user">
        <i class="fa-regular fa-circle-user"></i>
        <?php echo e($currentAdmin['full_name'] ?: $currentAdmin['username']); ?>
      </span>
      <a href="/parking/index.php" class="topbar-link">
        <i class="fa-solid fa-globe"></i> View Site
      </a>
      <a href="/parking/admin/logout.php?role=super_admin" class="topbar-link topbar-logout">
        <i class="fa-solid fa-right-from-bracket"></i> Logout
      </a>
    </div>
  </header>

  <main class="container">
    <div class="page-header">
      <div>
        <h1>Super Admin Panel</h1>
        <p>Create parking owner login accounts for your locations and enable or disable their access.</p>
      </div>
    </div>

    <?php if ($success !== ''): ?>
      <div class="alert alert-success">
        <i class="fa-solid fa-circle-check"></i>
        <span><?php echo e($success); ?></span>
      </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error">
        <i class="fa-solid fa-circle-exclamation"></i>
        <span><?php echo e($error); ?></span>
      </div>
    <?php endif; ?>

    <!-- Summary Stats -->
    <section class="stats-grid">
      <div class="stat-card">
        <div>
          <div class="stat-label">Total Parking Owners</div>
          <div class="stat-value"><?php echo $totalOwners; ?></div>
        </div>
        <div class="stat-icon blue"><i class="fa-solid fa-users"></i></div>
      </div>

      <div class="stat-card">
        <div>
          <div class="stat-label">Active Accounts</div>
          <div class="stat-value"><?php echo $activeCount; ?></div>
        </div>
        <div class="stat-icon green"><i class="fa-solid fa-user-check"></i></div>
      </div>

      <div class="stat-card">
        <div>
          <div class="stat-label">Disabled Accounts</div>
          <div class="stat-value"><?php echo $disabledCount; ?></div>
        </div>
        <div class="stat-icon red"><i class="fa-solid fa-user-slash"></i></div>
      </div>
    </section>

    <!-- Create Parking Owner -->
    <section class="card">
      <div class="card-header">
        <h2><i class="fa-solid fa-user-plus"></i> Create Parking Owner Account</h2>
      </div>
      <div class="card-body">
        <form method="post" action="" autocomplete="off">
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <input type="hidden" name="action" value="create_owner">

          <div class="form-grid">
            <div class="form-group">
              <label for="username">Username *</label>
              <input type="text" id="username" name="username" placeholder="e.g. norvic_admin"
                value="<?php echo e($_POST['username'] ?? ''); ?>" required>
              <div class="form-hint">3–50 chars: letters, numbers, _, ., -</div>
            </div>

            <div class="form-group">
              <label for="password">Password *</label>
              <input type="password" id="password" name="password" placeholder="Minimum 6 characters"
                minlength="6" required>
            </div>

            <div class="form-group">
              <label for="full_name">Owner Full Name</label>
              <input type="text" id="full_name" name="full_name" placeholder="e.g. Ram Bahadur"
                value="<?php echo e($_POST['full_name'] ?? ''); ?>">
            </div>

            <div class="form-group">
              <label for="location_id">Assigned Location *</label>
              <select id="location_id" name="location_id" required>
                <option value="">-- Select Location --</option>
                <?php foreach ($locationsByType as $typeLabel => $locs): ?>
                  <optgroup label="<?php echo e($typeLabel); ?>">
                    <?php foreach ($locs as $loc): ?>
                      <option value="<?php echo (int)$loc['id']; ?>"
                        <?php echo ((string)($_POST['location_id'] ?? '') === (string)$loc['id']) ? 'selected' : ''; ?>>
                        <?php echo e($loc['name']); ?> (<?php echo e($loc['sector']); ?>)
                      </option>
                    <?php endforeach; ?>
                  </optgroup>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="form-actions">
            <button type="submit" class="btn btn-primary">
              <i class="fa-solid fa-plus"></i> Create Owner Account
            </button>
          </div>
        </form>
      </div>
    </section>

    <!-- Owners List -->
    <section class="card">
      <div class="card-header">
        <h2><i class="fa-solid fa-users-gear"></i> Parking Owners (<?php echo $totalOwners; ?>)</h2>
      </div>
      <div class="table-wrap">
        <?php if ($totalOwners === 0): ?>
          <div class="empty-state">
            <i class="fa-regular fa-folder-open"></i>
            <p>No parking owner accounts yet. Use the form above to create one.</p>
          </div>
        <?php else: ?>
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>Username</th>
                <th>Full Name</th>
                <th>Assigned Location</th>
                <th>Status</th>
                <th>Created</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($owners as $owner): ?>
                <?php $isActive = $owner['status'] === 'active'; ?>
                <tr>
                  <td><?php echo (int)$owner['id']; ?></td>
                  <td><strong><?php echo e($owner['username']); ?></strong></td>
                  <td><?php echo e($owner['full_name'] ?: '-'); ?></td>
                  <td>
                    <form method="post" action="" class="inline-loc-form">
                      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                      <input type="hidden" name="action" value="update_location">
                      <input type="hidden" name="owner_id" value="<?php echo (int)$owner['id']; ?>">
                      <select name="location_id" class="inline-select" required>
                        <option value="">-- Select Location --</option>
                        <?php foreach ($locationsByType as $typeLabel => $locs): ?>
                          <optgroup label="<?php echo e($typeLabel); ?>">
                            <?php foreach ($locs as $loc): ?>
                              <option value="<?php echo (int)$loc['id']; ?>"
                                <?php echo ((int)($owner['location_id'] ?? 0) === (int)$loc['id']) ? 'selected' : ''; ?>>
                                <?php echo e($loc['name']); ?> (<?php echo e($loc['sector']); ?>)
                              </option>
                            <?php endforeach; ?>
                          </optgroup>
                        <?php endforeach; ?>
                      </select>
                      <button type="submit" class="btn btn-secondary btn-sm">Save</button>
                    </form>
                    <?php if (empty($owner['location_id'])): ?>
                      <div class="cell-sub" style="color:#d97706;font-weight:600;">Not assigned yet — select a location and click Save</div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($isActive): ?>
                      <span class="badge badge-active">
                        <i class="fa-solid fa-circle-check"></i> Enabled
                      </span>
                    <?php else: ?>
                      <span class="badge badge-inactive">
                        <i class="fa-solid fa-ban"></i> Disabled
                      </span>
                    <?php endif; ?>
                  </td>
                  <td><?php echo e(date('Y-m-d', strtotime($owner['created_at']))); ?></td>
                  <td>
                    <form method="post" action="" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                      <input type="hidden" name="action" value="toggle_status">
                      <input type="hidden" name="owner_id" value="<?php echo (int)$owner['id']; ?>">
                      <?php if ($isActive): ?>
                        <input type="hidden" name="new_status" value="inactive">
                        <button type="submit" class="btn btn-danger btn-sm"
                          onclick="return confirm('Disable account <?php echo e(addslashes($owner['username'])); ?>? They will not be able to log in.');">
                          <i class="fa-solid fa-ban"></i> Disable
                        </button>
                      <?php else: ?>
                        <input type="hidden" name="new_status" value="active">
                        <button type="submit" class="btn btn-primary btn-sm">
                          <i class="fa-solid fa-check"></i> Enable
                        </button>
                      <?php endif; ?>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </section>
  </main>
</body>

</html>
