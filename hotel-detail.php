<?php
require_once 'config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 1;

/* =======================
   HOTEL INFO
======================= */
$stmt = $conn->prepare("SELECT * FROM hotels WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$hotel = $result->fetch_assoc();

if (!$hotel) {
    die("Hotel not found.");
}

/* =======================
   ADD REVIEW
======================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rating'], $_POST['comment'])) {

    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment']);

    if ($rating >= 1 && $rating <= 5 && !empty($comment)) {

        $stmt = $conn->prepare("INSERT INTO reviews(hotel_id, rating, comment) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $id, $rating, $comment);
        $stmt->execute();

header("Location: hotel-detail.php?id=" . $id);
exit;

    } else {
        $error = "Données invalides";
    }
}

/* =======================
   AVG RATING
======================= */
$stmt = $conn->prepare("SELECT AVG(rating) as avg_rating FROM reviews WHERE hotel_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$avgData = $stmt->get_result()->fetch_assoc();

/* IMPORTANT FIX */
$avgRating = $avgData['avg_rating'] ? round((float)$avgData['avg_rating'], 1) : 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($hotel['name']); ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- HERO -->
<section class="detail-hero <?php echo htmlspecialchars($hotel['image']); ?>">
  <div class="detail-hero-content">
    
    <h1><?php echo htmlspecialchars($hotel['name']); ?></h1>

    <p>
      <?php echo htmlspecialchars($hotel['city']); ?> • 
      <?php echo (int)$hotel['stars']; ?>★ • 
      <?php echo htmlspecialchars($hotel['price']); ?>
    </p>

    <!-- ⭐ AVG RATING -->
    <p>
      ⭐ Average Rating: <?php echo $avgRating; ?> / 5
    </p>

    <!-- ⭐ STARS VISUAL -->
    <p>
      <?php
      $fullStars = floor($avgRating);

      for ($i = 1; $i <= 5; $i++) {
          echo ($i <= $fullStars) ? "★" : "☆";
      }
      ?>
      (<?php echo $avgRating; ?>)
    </p>

    <a href="#booking" class="btn btn-yellow">Book Now</a>
  </div>
</section>

<!-- ERROR -->
<?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>

<!-- INFO -->
<section class="info-box">
  <h2>Hotel Information</h2>
  <div class="info-list">
    <?php echo htmlspecialchars($hotel['description']); ?>
  </div>
</section>

<!-- BOOKING -->
<section id="booking" class="booking-section">
<form class="booking-form" method="post" action="booking.php">

  <h2>Book This Hotel</h2>

  <input type="hidden" name="hotel_id" value="<?php echo (int)$hotel['id']; ?>">
  <input type="hidden" name="hotel_name" value="<?php echo htmlspecialchars($hotel['name']); ?>">

  <input type="text" name="name" placeholder="Your name" required minlength="3">

  <input type="email" name="email" placeholder="Email address" required>

  <!-- 📞 TELEPHONE -->
  <input type="tel" name="phone" placeholder="Phone number"
         pattern="[0-9]{8}"
         title="Enter 8 digits"
         required>

  <!-- 🛏️ TYPE DE CHAMBRE -->
  <select name="room_type" required>
    <option value="">Choose room type</option>
    <option>Chambre Single</option>
    <option>Chambre Double</option>
    <option>Chambre Triple</option>
    <option>Chambre single vue piscine</option>
    <option>Chambre double vue piscine</option>
  </select>

  <!-- 🍽️ FORMULE -->
  <label>
    <input type="radio" name="meal_plan" value="All Inclusive" required>
    All Inclusive
  </label>

  <label>
    <input type="radio" name="meal_plan" value="Standard" required>
    Standard
  </label>

  <select name="stay_duration" required>
    <option value="">How long are you staying?</option>
    <option value="1 night">1 night</option>
    <option value="2 nights">2 nights</option>
    <option value="3 nights">3 nights</option>
    <option value="4 nights">4 nights</option>
    <option value="5+ nights">5+ nights</option>
  </select>

  <input type="text" name="dates" placeholder="Dates of stay" required>

  <textarea name="message" placeholder="Special request" rows="5"></textarea>

  <button type="submit" class="btn btn-yellow">Send Booking</button>

</form>
</section>

<section class="booking-section">

<form method="post" class="booking-form">

  <h2>Leave a Review</h2>

  <select name="rating" required>
    <option value="">Rate this hotel</option>
    <option value="5">★★★★★</option>
    <option value="4">★★★★</option>
    <option value="3">★★★</option>
    <option value="2">★★</option>
    <option value="1">★</option>
  </select>

  <textarea name="comment" placeholder="Write your review" required></textarea>

  <button type="submit" class="btn btn-yellow">Submit Review</button>

</form>

</section>

<?php
$stmt = $conn->prepare("SELECT * FROM reviews WHERE hotel_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$reviews = $stmt->get_result();
?>

<section class="details-section">
  <h2 style="text-align:center;">Reviews</h2>

  <?php while($r = $reviews->fetch_assoc()): ?>
    <div class="detail-card" style="margin:20px;">
        <p>
            <?php echo str_repeat("★", $r['rating']); ?>
        </p>
        <p><?php echo htmlspecialchars($r['comment']); ?></p>
    </div>
  <?php endwhile; ?>

</section>

</body>
</html>