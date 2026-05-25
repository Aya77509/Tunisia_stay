<?php
require_once 'config.php';

$city = $_GET['city'] ?? '';
$stars = $_GET['stars'] ?? '';
$sortRating = isset($_GET['sort_rating']) && $_GET['sort_rating'] == '1';

/* =========================
   🔥 SQL BASE + RATING
========================= */
$sql = "
SELECT hotels.*, 
       AVG(reviews.rating) AS avg_rating
FROM hotels
LEFT JOIN reviews ON hotels.id = reviews.hotel_id
WHERE 1=1
";

$params = [];
$types = "";

/* =========================
   🔹 FILTER CITY
========================= */
if ($city !== '') {
    $sql .= " AND city = ?";
    $params[] = $city;
    $types .= "s";
}

/* =========================
   🔹 FILTER STARS
========================= */
if ($stars !== '') {
    $sql .= " AND stars = ?";
    $params[] = (int)$stars;
    $types .= "i";
}

/* =========================
   🔹 GROUP BY
========================= */
$sql .= " GROUP BY hotels.id";

/* =========================
   🔹 ORDER BY (WITH COALESCE)
========================= */
if ($sortRating) {
    $sql .= " ORDER BY COALESCE(AVG(reviews.rating), 0) DESC, stars DESC, city ASC, name ASC";
} else {
    $sql .= " ORDER BY city, stars DESC, name ASC";
}

/* =========================
   🔹 EXECUTION
========================= */
$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Hotels in Tunisia</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- HEADER -->
<section class="page-header">
  <h1>Hotels in Tunisia</h1>
  <p>Filter hotels by city, stars, and rating</p>
  <p style="margin-top:18px;">
    <a class="btn btn-yellow" href="index.php">Back Home</a>
  </p>
</section>

<!-- FILTER FORM -->
<form class="filter-bar" method="get" action="hotels.php">

  <select name="city">
    <option value="">All Cities</option>
    <option value="Sousse" <?php if($city==='Sousse') echo 'selected'; ?>>Sousse</option>
    <option value="Mahdia" <?php if($city==='Mahdia') echo 'selected'; ?>>Mahdia</option>
    <option value="Djerba" <?php if($city==='Djerba') echo 'selected'; ?>>Djerba</option>
    <option value="Tunis" <?php if($city==='Tunis') echo 'selected'; ?>>Tunis</option>
    <option value="Hammamet" <?php if($city==='Hammamet') echo 'selected'; ?>>Hammamet</option>
    <option value="Tozeur" <?php if($city==='Tozeur') echo 'selected'; ?>>Tozeur</option>
  </select>

  <select name="stars">
    <option value="">All Stars</option>
    <option value="4" <?php if($stars==='4') echo 'selected'; ?>>4 Stars</option>
    <option value="5" <?php if($stars==='5') echo 'selected'; ?>>5 Stars</option>
  </select>

  <label style="margin-left:10px;">
    <input type="checkbox" name="sort_rating" value="1"
      <?php if($sortRating) echo 'checked'; ?>>
    Sort by Rating
  </label>

  <button class="btn btn-yellow" type="submit">Filter</button>

</form>

<!-- HOTELS LIST -->
<section class="details-section">
  <div class="details-grid">

    <?php while ($hotel = $result->fetch_assoc()): ?>

      <article class="detail-card">

        <div class="detail-img <?php echo htmlspecialchars($hotel['image'] ?: 'hotel1'); ?>"></div>

        <div class="detail-body">

          <h3><?php echo htmlspecialchars($hotel['name']); ?></h3>

          <p>
            <?php echo htmlspecialchars($hotel['city']); ?> • 
            <?php echo (int)$hotel['stars']; ?>★
          </p>

          <p>
            <?php
              if ($hotel['avg_rating'] !== null) {
                  echo "Rating: " . round($hotel['avg_rating'], 1) . " / 5";
              } else {
                  echo "No reviews yet";
              }
            ?>
          </p>

          <p><?php echo htmlspecialchars($hotel['description']); ?></p>

          <p><strong><?php echo htmlspecialchars($hotel['price']); ?></strong></p>

          <a class="btn btn-yellow" href="hotel-detail.php?id=<?php echo (int)$hotel['id']; ?>">
            View Details
          </a>

        </div>

      </article>

    <?php endwhile; ?>

  </div>
</section>

</body>
</html>