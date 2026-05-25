<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$hotel_id = (int)($_POST['hotel_id'] ?? 0);
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$room = trim($_POST['room_type'] ?? '');
$meal = trim($_POST['meal_plan'] ?? '');
$dates = trim($_POST['dates'] ?? '');
$message = trim($_POST['message'] ?? '');

$stmt = $conn->prepare("INSERT INTO bookings 
(hotel_id, client_name, email, phone, room_type, meal_plan, dates, message) 
VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

$stmt->bind_param("isssssss", 
    $hotel_id, $name, $email, $phone, $room, $meal, $dates, $message
);

$stmt->execute();

$hotel_name = $_POST['hotel_name'] ?? 'hotel';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Booking Received</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;background:#10b7b8;color:#fff;text-align:center;">
    <div style="background:#0e4e52;padding:40px;max-width:720px;border:5px solid #f5d02f;">
      <h1 style="font-style:italic;margin-bottom:16px;">Thanks, <?php echo htmlspecialchars($name); ?>!</h1>
      <p>Your booking request for <strong><?php echo htmlspecialchars($hotel_name); ?></strong> has been received.</p>
      <p>We will contact you at <strong><?php echo htmlspecialchars($email); ?></strong>.</p>
      <p>Dates: <strong><?php echo htmlspecialchars($dates); ?></strong></p>
      <p style="margin-top:14px;"><?php echo nl2br(htmlspecialchars($message)); ?></p>
      <a href="index.php" style="display:inline-block;margin-top:24px;padding:12px 28px;background:#f5d02f;color:#133;font-weight:700;">Back to Home</a>
    </div>
  </main>
</body>
</html>