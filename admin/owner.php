<?php
require_once __DIR__ . '/auth_check.php';

$currentOwner = require_admin($conn, 'owner');
$ownerLocationId = $currentOwner['location_id'] !== null ? (int)$currentOwner['location_id'] : null;

$success = '';
$error = '';

// Strictly scope owner to their ONE assigned location_id only.
// No fallback to organization_id, so other locations NEVER leak into this portal.
$locations = [];
if ($ownerLocationId !== null) {
    $stmtLoc = $conn->prepare(
        "SELECT id, name, type, sector, hourly_rate, total_slots, status
         FROM locations
         WHERE id = ?
         LIMIT 1"
    );
    $stmtLoc->bind_param('i', $ownerLocationId);
    $stmtLoc->execute();
    $resLoc = $stmtLoc->get_result();
    while ($row = $resLoc->fetch_assoc()) {
        $locations[] = $row;
    }
}

$allowedLocationIds = array_map(static fn($l) => (int)$l['id'], $locations);
$selectedLocationId = $locations[0]['id'] ?? 0;

// Handle Edit Slot POST
$allowedStatuses = ['available', 'booked', 'maintenance'];
$allowedVehicleTypes = ['Car', 'Bike', 'SUV', 'Van', 'EV'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_slot') {
    if (!verify_csrf()) {
        $error = 'Security check failed. Please refresh the page and try again.';
    } else {
        $slotId = (int)($_POST['slot_id'] ?? 0);
        $slotName = strtoupper(trim($_POST['slot_name'] ?? ''));
        $sector = strtoupper(trim($_POST['sector'] ?? ''));
        $vehicleType = trim($_POST['vehicle_type'] ?? 'Car');
        $status = trim($_POST['status'] ?? 'available');
        $returnLocationId = (int)($_POST['location_id'] ?? $selectedLocationId);

        if (in_array($returnLocationId, $allowedLocationIds, true)) {
            $selectedLocationId = $returnLocationId;
        }

        if ($slotId <= 0 || $slotName === '' || $sector === '') {
            $error = 'Slot name and sector are required.';
        } elseif (!preg_match('/^[A-Z0-9-]{1,10}$/', $slotName)) {
            $error = 'Slot name must be 1–10 characters (letters, numbers, or -).';
        } elseif (!preg_match('/^[A-Z0-9-]{1,10}$/', $sector)) {
            $error = 'Sector must be 1–10 characters (letters, numbers, or -).';
        } elseif (!in_array($vehicleType, $allowedVehicleTypes, true)) {
            $error = 'Invalid vehicle type selected.';
        } elseif (!in_array($status, $allowedStatuses, true)) {
            $error = 'Invalid slot status selected.';
        } else {
            // Confirm this slot belongs to one of the owner's locations
            $stmtOwn = $conn->prepare(
                "SELECT s.id, s.location_id
                 FROM slots s
                 JOIN locations l ON s.location_id = l.id
                 WHERE s.id = ?
                 LIMIT 1"
            );
            $stmtOwn->bind_param('i', $slotId);
            $stmtOwn->execute();
            $slotRow = $stmtOwn->get_result()->fetch_assoc();

            if (!$slotRow || !in_array((int)$slotRow['location_id'], $allowedLocationIds, true)) {
                $error = 'You do not have permission to edit this parking slot.';
            } else {
                $locId = (int)$slotRow['location_id'];
                $selectedLocationId = $locId;

                // Prevent duplicate slot name inside the same location
                $stmtDup = $conn->prepare(
                    "SELECT id FROM slots WHERE location_id = ? AND slot_name = ? AND id <> ? LIMIT 1"
                );
                $stmtDup->bind_param('isi', $locId, $slotName, $slotId);
                $stmtDup->execute();
                if ($stmtDup->get_result()->num_rows > 0) {
                    $error = "Slot '{$slotName}' already exists at this location.";
                } else {
                    $stmtUpd = $conn->prepare(
                        "UPDATE slots
                         SET slot_name = ?, sector = ?, vehicle_type = ?, status = ?
                         WHERE id = ? AND location_id = ?"
                    );
                    $stmtUpd->bind_param('ssssii', $slotName, $sector, $vehicleType, $status, $slotId, $locId);

                    if ($stmtUpd->execute()) {
                        $success = "Parking slot '{$slotName}' updated successfully.";
                    } else {
                        $error = 'Failed to update parking slot. Please try again.';
                    }
                }
            }
        }
    }
}

// Find active location details & fetch its slots
$selectedLocation = null;
foreach ($locations as $loc) {
    if ((int)$loc['id'] === (int)$selectedLocationId) {
        $selectedLocation = $loc;
        break;
    }
}

$slots = [];
$slotNamesInTable = [];
$bookings = [];
$activeBookingsBySlot = [];
$totalBookingsCount = 0;
$activeBookingsCount = 0;
$availableCount = 0;
$bookedCount = 0;
$maintenanceCount = 0;

if ($selectedLocation !== null) {
    $locId = (int)$selectedLocation['id'];

    // Fetch real bookings for this location (joined with user registration details)
    $stmtBookings = $conn->prepare(
        "SELECT b.id, b.user_id, b.sector, b.slot_number, b.booking_date, b.booking_time,
                b.amount, b.status, b.created_at,
                r.firstName, r.lastName, r.email, r.number, r.vehicleType, r.plateNumber
         FROM bookings b
         LEFT JOIN registration r ON b.user_id = r.id
         WHERE b.location_id = ?
         ORDER BY b.created_at DESC, b.id DESC"
    );
    $stmtBookings->bind_param('i', $locId);
    $stmtBookings->execute();
    $resBookings = $stmtBookings->get_result();
    while ($b = $resBookings->fetch_assoc()) {
        $bookings[] = $b;
        $totalBookingsCount++;
        if (in_array($b['status'], ['booked', 'checked_in'], true)) {
            $activeBookingsCount++;
            $slotKey = strtoupper(trim((string)$b['slot_number']));
            if ($slotKey !== '') {
                $activeBookingsBySlot[$slotKey][] = $b;
            }
        }
    }

    // Fetch editable slot records for this location
    $stmtSlots = $conn->prepare(
        "SELECT id, slot_name, sector, vehicle_type, status
         FROM slots
         WHERE location_id = ?
         ORDER BY sector ASC, slot_name ASC, id ASC"
    );
    $stmtSlots->bind_param('i', $locId);
    $stmtSlots->execute();
    $resSlots = $stmtSlots->get_result();
    while ($s = $resSlots->fetch_assoc()) {
        $slotKey = strtoupper(trim((string)$s['slot_name']));
        $slotNamesInTable[$slotKey] = true;
        $slotBookings = $activeBookingsBySlot[$slotKey] ?? [];
        $s['booking_count'] = count($slotBookings);

        // Effective display status combines manual slot status + real bookings
        if ($s['status'] === 'maintenance') {
            $s['display_status'] = 'maintenance';
            $maintenanceCount++;
        } elseif ($s['status'] === 'booked' || $s['booking_count'] > 0) {
            $s['display_status'] = 'booked';
            $bookedCount++;
        } else {
            $s['display_status'] = 'available';
            $availableCount++;
        }

        $slots[] = $s;
    }
}

// Identify any booked slots in `bookings` that don't yet have a row in `slots` (e.g. D2)
$extraBookedSlots = [];
foreach ($activeBookingsBySlot as $slotKey => $slotBookList) {
    if (!isset($slotNamesInTable[$slotKey])) {
        $extraBookedSlots[$slotKey] = $slotBookList;
    }
}

$totalSlotRows = count($slots);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Parking Owner Panel | Parking Management</title>
  <link rel="stylesheet" href="/parking/admin/style.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>
  <header class="topbar">
    <div class="topbar-left">
      <a href="/parking/admin/owner.php" class="topbar-logo">
        <img src="/parking/assets/images/logo.png" alt="Parking System">
      </a>
      <span class="role-pill"><i class="fa-solid fa-square-parking"></i> Parking Owner</span>
    </div>

    <div class="topbar-right">
      <span class="topbar-user">
        <i class="fa-regular fa-circle-user"></i>
        <?php echo e($currentOwner['full_name'] ?: $currentOwner['username']); ?>
        <?php if (!empty($currentOwner['location_name'])): ?>
          <span style="opacity:.75;font-size:12px;">(<?php echo e($currentOwner['location_name']); ?>)</span>
        <?php endif; ?>
      </span>
      <a href="/parking/index.php" class="topbar-link">
        <i class="fa-solid fa-globe"></i> View Site
      </a>
      <a href="/parking/admin/logout.php?role=owner" class="topbar-link topbar-logout">
        <i class="fa-solid fa-right-from-bracket"></i> Logout
      </a>
    </div>
  </header>

  <main class="container">
    <div class="page-header">
      <div>
        <?php if (!empty($locations)): ?>
          <h1><?php echo e($selectedLocation['name']); ?> — Manage Parking</h1>
          <p>
            Sector <?php echo e($selectedLocation['sector']); ?> ·
            <?php echo e(ucfirst((string)$selectedLocation['type'])); ?> ·
            Rs. <?php echo e(number_format((float)$selectedLocation['hourly_rate'], 0)); ?>/hr —
            Click any slot to edit it.
          </p>
        <?php else: ?>
          <h1>Manage Parking Slots</h1>
          <p>Location access is required to manage parking slots and bookings.</p>
        <?php endif; ?>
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

    <?php if (empty($locations)): ?>
      <section class="card">
        <div class="card-body empty-state">
          <i class="fa-solid fa-location-dot"></i>
          <p>No specific location is assigned to this account yet.</p>
          <p style="font-size:13px;margin-top:6px;">Please ask the Super Admin to select your location in the Super Admin panel and click <strong>Save</strong>.</p>
        </div>
      </section>
    <?php else: ?>
      <!-- Stats for Assigned Location -->
      <section class="stats-grid">
        <div class="stat-card">
          <div>
            <div class="stat-label">Editable Slots</div>
            <div class="stat-value"><?php echo $totalSlotRows; ?></div>
          </div>
          <div class="stat-icon blue"><i class="fa-solid fa-table-cells"></i></div>
        </div>

        <div class="stat-card">
          <div>
            <div class="stat-label">Available</div>
            <div class="stat-value"><?php echo $availableCount; ?></div>
          </div>
          <div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div>
        </div>

        <div class="stat-card">
          <div>
            <div class="stat-label">Booked Slots</div>
            <div class="stat-value"><?php echo $bookedCount; ?></div>
          </div>
          <div class="stat-icon red"><i class="fa-solid fa-car"></i></div>
        </div>

        <div class="stat-card">
          <div>
            <div class="stat-label">Active Bookings</div>
            <div class="stat-value"><?php echo $activeBookingsCount; ?></div>
          </div>
          <div class="stat-icon amber"><i class="fa-solid fa-calendar-check"></i></div>
        </div>

        <div class="stat-card">
          <div>
            <div class="stat-label">Maintenance</div>
            <div class="stat-value"><?php echo $maintenanceCount; ?></div>
          </div>
          <div class="stat-icon amber"><i class="fa-solid fa-screwdriver-wrench"></i></div>
        </div>
      </section>

      <!-- Visual Slot Board -->
      <section class="card">
        <div class="card-header">
          <h2>
            <i class="fa-solid fa-grip"></i>
            <?php echo e($selectedLocation['name']); ?> — Slots Layout
            <span style="font-size:13px;font-weight:500;color:#64748b;">
              (Rs. <?php echo e(number_format((float)$selectedLocation['hourly_rate'], 0)); ?>/hr)
            </span>
          </h2>
          <div class="slot-legend">
            <span class="legend-item"><span class="legend-dot available"></span> Available</span>
            <span class="legend-item"><span class="legend-dot booked"></span> Booked</span>
            <span class="legend-item"><span class="legend-dot maintenance"></span> Maintenance</span>
          </div>
        </div>
        <div class="card-body">
          <?php if ($totalSlotRows === 0 && empty($extraBookedSlots)): ?>
            <div class="empty-state">
              <i class="fa-regular fa-square"></i>
              <p>No slot records found for this location yet.</p>
            </div>
          <?php else: ?>
            <div class="slots-board">
              <?php foreach ($slots as $slot): ?>
                <button type="button"
                  class="slot-tile <?php echo e($slot['display_status']); ?>"
                  onclick="openEditModal(this)"
                  data-id="<?php echo (int)$slot['id']; ?>"
                  data-name="<?php echo e($slot['slot_name']); ?>"
                  data-sector="<?php echo e($slot['sector']); ?>"
                  data-vehicle="<?php echo e($slot['vehicle_type']); ?>"
                  data-status="<?php echo e($slot['status']); ?>">
                  <div class="slot-tile-name"><?php echo e($slot['slot_name']); ?></div>
                  <div class="slot-tile-meta">Sector <?php echo e($slot['sector']); ?> · <?php echo e($slot['vehicle_type']); ?></div>
                  <div class="slot-tile-status"><?php echo e($slot['display_status']); ?></div>
                  <?php if ($slot['booking_count'] > 0): ?>
                    <div class="slot-tile-bookings">
                      <?php echo (int)$slot['booking_count']; ?> <?php echo $slot['booking_count'] === 1 ? 'booking' : 'bookings'; ?>
                    </div>
                  <?php endif; ?>
                </button>
              <?php endforeach; ?>

              <?php foreach ($extraBookedSlots as $slotKey => $slotBookList): ?>
                <div class="slot-tile booked slot-tile-readonly" title="Booked slot from bookings table (no matching row in slots table)">
                  <div class="slot-tile-name"><?php echo e($slotKey); ?></div>
                  <div class="slot-tile-meta">Sector <?php echo e($slotBookList[0]['sector'] ?? substr($slotKey, 0, 1)); ?></div>
                  <div class="slot-tile-status">booked</div>
                  <div class="slot-tile-bookings">
                    <?php echo count($slotBookList); ?> <?php echo count($slotBookList) === 1 ? 'booking' : 'bookings'; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </section>

      <!-- Real Bookings Table -->
      <section class="card">
        <div class="card-header">
          <h2>
            <i class="fa-solid fa-calendar-check"></i>
            Real Bookings — <?php echo e($selectedLocation['name']); ?> (<?php echo $totalBookingsCount; ?>)
          </h2>
        </div>
        <div class="table-wrap">
          <?php if ($totalBookingsCount === 0): ?>
            <div class="empty-state">
              <i class="fa-regular fa-calendar-xmark"></i>
              <p>No bookings found for <?php echo e($selectedLocation['name']); ?> yet.</p>
            </div>
          <?php else: ?>
            <table>
              <thead>
                <tr>
                  <th>Booking ID</th>
                  <th>Customer</th>
                  <th>Vehicle</th>
                  <th>Slot</th>
                  <th>Date</th>
                  <th>Time</th>
                  <th>Amount</th>
                  <th>Status</th>
                  <th>Booked At</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($bookings as $b): ?>
                  <?php
                  $custName = trim(($b['firstName'] ?? '') . ' ' . ($b['lastName'] ?? ''));
                  if ($custName === '') {
                      $custName = 'User #' . (int)$b['user_id'];
                  }
                  $bStatus = strtolower((string)$b['status']);
                  $badgeClass = in_array($bStatus, ['booked', 'checked_in'], true)
                      ? 'badge-booked'
                      : ($bStatus === 'completed' ? 'badge-available' : 'badge-maintenance');
                  $bDate = ($b['booking_date'] && $b['booking_date'] !== '0000-00-00')
                      ? $b['booking_date']
                      : 'Not set';
                  ?>
                  <tr>
                    <td><strong>#<?php echo (int)$b['id']; ?></strong></td>
                    <td>
                      <strong><?php echo e($custName); ?></strong>
                      <?php if (!empty($b['number']) || !empty($b['email'])): ?>
                        <div class="cell-sub">
                          <?php echo e($b['number'] ?: ''); ?>
                          <?php if (!empty($b['number']) && !empty($b['email'])): ?> · <?php endif; ?>
                          <?php echo e($b['email'] ?: ''); ?>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php echo e($b['vehicleType'] ?: '-'); ?>
                      <?php if (!empty($b['plateNumber'])): ?>
                        <div class="cell-sub"><?php echo e($b['plateNumber']); ?></div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <strong><?php echo e($b['slot_number']); ?></strong>
                      <div class="cell-sub">Sector <?php echo e($b['sector']); ?></div>
                    </td>
                    <td><?php echo e($bDate); ?></td>
                    <td><?php echo e($b['booking_time']); ?></td>
                    <td>Rs. <?php echo e(number_format((float)$b['amount'], 2)); ?></td>
                    <td>
                      <span class="badge <?php echo e($badgeClass); ?>">
                        <?php echo e($b['status']); ?>
                      </span>
                    </td>
                    <td><?php echo e($b['created_at']); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      </section>

      <!-- Detailed Slots Table -->
      <section class="card">
        <div class="card-header">
          <h2><i class="fa-solid fa-list"></i> Parking Slots List</h2>
        </div>
        <div class="table-wrap">
          <?php if ($totalSlotRows === 0): ?>
            <div class="empty-state">
              <p>No slots to display.</p>
            </div>
          <?php else: ?>
            <table>
              <thead>
                <tr>
                  <th>Slot Name</th>
                  <th>Sector</th>
                  <th>Vehicle Type</th>
                  <th>Status</th>
                  <th>Bookings</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($slots as $slot): ?>
                  <tr>
                    <td><strong><?php echo e($slot['slot_name']); ?></strong></td>
                    <td>Sector <?php echo e($slot['sector']); ?></td>
                    <td><?php echo e($slot['vehicle_type']); ?></td>
                    <td>
                      <span class="badge badge-<?php echo e($slot['display_status']); ?>">
                        <?php echo e($slot['display_status']); ?>
                      </span>
                      <?php if ($slot['display_status'] === 'booked' && $slot['status'] === 'available'): ?>
                        <div class="cell-sub">From bookings table</div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($slot['booking_count'] > 0): ?>
                        <strong><?php echo (int)$slot['booking_count']; ?></strong>
                        <?php echo $slot['booking_count'] === 1 ? 'booking' : 'bookings'; ?>
                      <?php else: ?>
                        <span style="color:#64748b;">0</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <button type="button"
                        class="btn btn-edit btn-sm"
                        onclick="openEditModal(this)"
                        data-id="<?php echo (int)$slot['id']; ?>"
                        data-name="<?php echo e($slot['slot_name']); ?>"
                        data-sector="<?php echo e($slot['sector']); ?>"
                        data-vehicle="<?php echo e($slot['vehicle_type']); ?>"
                        data-status="<?php echo e($slot['status']); ?>">
                        <i class="fa-solid fa-pen-to-square"></i> Edit Slot
                      </button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      </section>
    <?php endif; ?>
  </main>

  <!-- Edit Slot Modal -->
  <div class="modal-backdrop" id="editModal" onclick="handleBackdropClick(event)">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="editModalTitle">
      <div class="modal-header">
        <h3 id="editModalTitle"><i class="fa-solid fa-pen-to-square"></i> Edit Parking Slot</h3>
        <button type="button" class="modal-close" onclick="closeEditModal()" aria-label="Close">&times;</button>
      </div>
      <div class="modal-body">
        <form method="post" action="">
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <input type="hidden" name="action" value="edit_slot">
          <input type="hidden" name="slot_id" id="edit_slot_id">
          <input type="hidden" name="location_id" value="<?php echo (int)$selectedLocationId; ?>">

          <div class="form-group">
            <label for="edit_slot_name">Slot Name</label>
            <input type="text" id="edit_slot_name" name="slot_name" maxlength="10" required>
          </div>

          <div class="form-group">
            <label for="edit_sector">Sector</label>
            <input type="text" id="edit_sector" name="sector" maxlength="10" required>
          </div>

          <div class="form-group">
            <label for="edit_vehicle_type">Vehicle Type</label>
            <select id="edit_vehicle_type" name="vehicle_type" required>
              <?php foreach ($allowedVehicleTypes as $vt): ?>
                <option value="<?php echo e($vt); ?>"><?php echo e($vt); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="edit_status">Status</label>
            <select id="edit_status" name="status" required>
              <option value="available">Available</option>
              <option value="booked">Booked</option>
              <option value="maintenance">Maintenance (blocked from user booking)</option>
            </select>
          </div>

          <div class="form-actions">
            <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
            <button type="submit" class="btn btn-primary">
              <i class="fa-solid fa-floppy-disk"></i> Save Changes
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
    const editModal = document.getElementById('editModal');

    function openEditModal(el) {
      document.getElementById('edit_slot_id').value = el.dataset.id;
      document.getElementById('edit_slot_name').value = el.dataset.name;
      document.getElementById('edit_sector').value = el.dataset.sector;
      document.getElementById('edit_vehicle_type').value = el.dataset.vehicle;
      document.getElementById('edit_status').value = el.dataset.status;
      editModal.classList.add('open');
    }

    function closeEditModal() {
      editModal.classList.remove('open');
    }

    function handleBackdropClick(e) {
      if (e.target === editModal) {
        closeEditModal();
      }
    }

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closeEditModal();
      }
    });
  </script>
</body>

</html>
