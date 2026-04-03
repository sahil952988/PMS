<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Book Parking</title>
  <link rel="stylesheet" href="/parking/assets/CSS/bookings.css?v=<?php echo time(); ?>">
</head>

<body>

<?php include __DIR__ . "/../includes/header.php"; ?>

<section class="booking-container">

  <div class="booking-right">

    <!-- SEARCH -->
    <div class="location-search">
      <input type="text" id="searchBox" placeholder="Search Location" autocomplete="off">
      <div id="suggestions"></div>
    </div>

    <!-- DATE & TIME -->
    <div class="date-time">
      <input type="date">
      <input type="time">
    </div>

    <!-- SLOTS -->
    <div class="slots-wrapper">
      <h4>Available Slots</h4>

      <div class="slots-grid">

        <!-- A -->
        <div class="slot">A1</div>
        <div class="slot">A2</div>
        <div class="slot">A3</div>
        <div class="slot">A4</div>
        <div class="slot">A5</div>

        <!-- B -->
        <div class="slot">B1</div>
        <div class="slot">B2</div>
        <div class="slot">B3</div>
        <div class="slot">B4</div>
        <div class="slot">B5</div>

        <!-- C -->
        <div class="slot">C1</div>
        <div class="slot">C2</div>
        <div class="slot">C3</div>
        <div class="slot">C4</div>
        <div class="slot">C5</div>

        <!-- D -->
        <div class="slot">D1</div>
        <div class="slot">D2</div>
        <div class="slot">D3</div>
        <div class="slot">D4</div>
        <div class="slot">D5</div>

        <!-- E -->
        <div class="slot">E1</div>
        <div class="slot">E2</div>
        <div class="slot">E3</div>
        <div class="slot">E4</div>
        <div class="slot">E5</div>

      </div>
    </div>

    <!-- LEGEND -->
    <div class="slot-legend">
      <div class="legend-item">
        <span style="background:#d1d5db; width:15px; height:15px; display:inline-block;"></span> Available
      </div>
      <div class="legend-item">
        <span style="background:#22c55e; width:15px; height:15px; display:inline-block;"></span> Selected
      </div>
      <div class="legend-item">
        <span style="background:#ef4444; width:15px; height:15px; display:inline-block;"></span> Booked
      </div>
    </div>

    <button class="book-btn" onclick="bookSlot()">Book Slot</button>

  </div>
</section>

<script src="../action/search.js"></script>

</body>
</html>