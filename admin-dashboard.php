<?php
require_once 'config.php';

// 1. Récupération des statistiques globales
$resHotels = $conn->query("SELECT COUNT(*) as total FROM hotels");
$totalHotels = $resHotels->fetch_assoc()['total'];

$resBookings = $conn->query("SELECT COUNT(*) as total FROM bookings");
$totalBookings = $resBookings->fetch_assoc()['total'];

$resReviews = $conn->query("SELECT COUNT(*) as total FROM reviews");
$totalReviews = $resReviews->fetch_assoc()['total'];

// 2. Récupération des dernières réservations avec les noms des hôtels
$sqlLatest = "
    SELECT b.*, h.name as hotel_name, h.price 
    FROM bookings b 
    JOIN hotels h ON b.hotel_id = h.id 
    ORDER BY b.created_at DESC 
    LIMIT 50";
$latestBookings = $conn->query($sqlLatest);
$bookingsData = [];
while ($row = $latestBookings->fetch_assoc()) {
    $bookingsData[] = $row;
}

// 3. Calcul rapide du revenu potentiel
$resRevenue = $conn->query("SELECT SUM(CAST(REPLACE(h.price, ' TND / night', '') AS UNSIGNED)) as total_rev 
                            FROM bookings b JOIN hotels h ON b.hotel_id = h.id");
$totalRevenue = $resRevenue->fetch_assoc()['total_rev'] ?? 0;

// 4. Hôtel le plus réservé
$resTopHotel = $conn->query("SELECT h.name, COUNT(*) as cnt FROM bookings b JOIN hotels h ON b.hotel_id = h.id GROUP BY h.id ORDER BY cnt DESC LIMIT 1");
$topHotel = $resTopHotel->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard - Tunisia Stay</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .dashboard-container { padding: 40px; max-width: 1200px; margin: 0 auto; }
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 40px; }
    .stat-card { background: #0e4e52; color: #fff; padding: 25px; border-radius: 8px; border-bottom: 5px solid #f5d02f; text-align: center; }
    .stat-card h3 { font-size: 0.9rem; text-transform: uppercase; color: #f5d02f; margin-bottom: 10px; }
    .stat-card p { font-size: 2rem; font-weight: bold; }
    .stat-card small { font-size: 0.75rem; color: #a8d8da; display: block; margin-top: 4px; }

    .data-table { width: 100%; border-collapse: collapse; background: #fff; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
    .data-table th, .data-table td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
    .data-table th { background: #10b7b8; color: white; }
    .data-table tr:hover { background: #f0fafa; }

    /* Statut badge avec couleurs selon plan repas */
    .status-badge { background: #f5d02f; color: #113; padding: 4px 8px; border-radius: 4px; font-size: 0.8rem; font-weight: bold; }
    .meal-badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 0.78rem; font-weight: bold; }
    .meal-all-inclusive { background: #0e4e52; color: #f5d02f; }
    .meal-half-board   { background: #10b7b8; color: #fff; }
    .meal-breakfast    { background: #f5d02f; color: #0e4e52; }
    .meal-none         { background: #eee; color: #666; }

    /* Barre de recherche & contrôles */
    .table-controls { display: flex; align-items: center; gap: 14px; margin-bottom: 18px; flex-wrap: wrap; }
    .table-controls input[type="text"] {
      flex: 1; min-width: 200px; padding: 10px 16px;
      border: 2px solid #10b7b8; border-radius: 6px;
      font-size: 0.95rem; outline: none;
    }
    .table-controls input[type="text"]:focus { border-color: #0e4e52; }
    .result-count { font-size: 0.9rem; color: #555; white-space: nowrap; }

    /* Bouton export */
    .btn-export {
      background: #0e4e52; color: #f5d02f;
      border: none; padding: 10px 20px; border-radius: 6px;
      font-size: 0.9rem; font-weight: bold; cursor: pointer;
      transition: background 0.2s;
    }
    .btn-export:hover { background: #0b3a3d; }

    /* Ligne vide */
    .no-results { text-align: center; color: #999; padding: 30px; font-style: italic; }

    /* Bouton retour en haut */
    #back-to-top {
      display: none; position: fixed; bottom: 30px; right: 30px;
      background: #f5d02f; color: #0e4e52;
      border: none; border-radius: 50%; width: 44px; height: 44px;
      font-size: 1.3rem; font-weight: bold; cursor: pointer;
      box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }
    #back-to-top:hover { background: #e6c100; }
  </style>
</head>
<body style="background: #f4f7f6;">

  <section class="page-header">
    <h1>Tableau de Bord Administrateur</h1>
    <p>Gestion des performances de Tunisia Stay</p>
    <p style="margin-top:18px;"><a class="btn btn-yellow" href="index.php">Retour au site</a></p>
  </section>

  <div class="dashboard-container">

    <!-- Statistiques -->
    <div class="stats-grid">
      <div class="stat-card">
        <h3>Hôtels Partenaires</h3>
        <p><?php echo $totalHotels; ?></p>
      </div>
      <div class="stat-card">
        <h3>Réservations Totales</h3>
        <p><?php echo $totalBookings; ?></p>
      </div>
      <div class="stat-card">
        <h3>Avis Clients</h3>
        <p><?php echo $totalReviews; ?></p>
      </div>
      <div class="stat-card">
        <h3>Revenu Estimé</h3>
        <p><?php echo number_format($totalRevenue, 0, ',', ' '); ?> TND</p>
      </div>
      <?php if ($topHotel): ?>
      <div class="stat-card">
        <h3>Hôtel Populaire</h3>
        <p style="font-size:1.1rem; line-height:1.3;"><?php echo htmlspecialchars($topHotel['name']); ?></p>
        <small><?php echo $topHotel['cnt']; ?> réservations</small>
      </div>
      <?php endif; ?>
    </div>

    <!-- Contrôles du tableau -->
    <h2 style="margin-bottom: 16px; color: #0e4e52; font-style: italic;">Dernières Réservations</h2>

    <div class="table-controls">
      <input type="text" id="searchInput" placeholder="Rechercher par client ou hôtel…" oninput="filterTable()">
      <span class="result-count" id="resultCount"></span>
      <button class="btn-export" onclick="exportCSV()">⬇ Exporter CSV</button>
    </div>

    <table class="data-table" id="bookingsTable">
      <thead>
        <tr>
          <th>Client</th>
          <th>Hôtel</th>
          <th>Date de séjour</th>
          <th>Plan repas</th>
          <th>Date de réservation</th>
        </tr>
      </thead>
      <tbody id="tableBody">
        <?php foreach ($bookingsData as $row):
          $meal = strtolower($row['meal_plan'] ?? '');
          if (str_contains($meal, 'all') || str_contains($meal, 'tout'))      $mealClass = 'meal-all-inclusive';
          elseif (str_contains($meal, 'half') || str_contains($meal, 'demi')) $mealClass = 'meal-half-board';
          elseif (str_contains($meal, 'petit') || str_contains($meal, 'break')) $mealClass = 'meal-breakfast';
          else $mealClass = 'meal-none';
        ?>
        <tr>
          <td>
            <strong><?php echo htmlspecialchars($row['client_name']); ?></strong><br>
            <small><?php echo htmlspecialchars($row['email']); ?></small>
          </td>
          <td><?php echo htmlspecialchars($row['hotel_name']); ?></td>
          <td><span class="status-badge"><?php echo htmlspecialchars($row['dates']); ?></span></td>
          <td><span class="meal-badge <?php echo $mealClass; ?>"><?php echo htmlspecialchars($row['meal_plan'] ?? 'N/A'); ?></span></td>
          <td><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <p id="noResults" class="no-results" style="display:none;">Aucun résultat trouvé.</p>

  </div>

  <!-- Bouton retour en haut -->
  <button id="back-to-top" onclick="window.scrollTo({top:0,behavior:'smooth'})" title="Retour en haut">↑</button>

  <script>
    // --- Recherche en temps réel ---
    function filterTable() {
      const q = document.getElementById('searchInput').value.toLowerCase();
      const rows = document.querySelectorAll('#tableBody tr');
      let visible = 0;
      rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        const show = text.includes(q);
        row.style.display = show ? '' : 'none';
        if (show) visible++;
      });
      document.getElementById('resultCount').textContent = visible + ' résultat(s)';
      document.getElementById('noResults').style.display = visible === 0 ? 'block' : 'none';
    }
    // Initialiser le compteur
    filterTable();

    // --- Export CSV ---
    function exportCSV() {
      const rows = document.querySelectorAll('#tableBody tr');
      const headers = ['Client', 'Email', 'Hôtel', 'Dates', 'Plan repas', 'Date réservation'];
      let csv = headers.join(';') + '\n';
      rows.forEach(row => {
        if (row.style.display === 'none') return;
        const cells = row.querySelectorAll('td');
        const clientName = cells[0].querySelector('strong')?.textContent.trim() ?? '';
        const email      = cells[0].querySelector('small')?.textContent.trim() ?? '';
        const hotel      = cells[1].textContent.trim();
        const dates      = cells[2].textContent.trim();
        const meal       = cells[3].textContent.trim();
        const dateResa   = cells[4].textContent.trim();
        csv += [clientName, email, hotel, dates, meal, dateResa].map(v => `"${v}"`).join(';') + '\n';
      });
      const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url; a.download = 'reservations.csv'; a.click();
      URL.revokeObjectURL(url);
    }

    // --- Bouton retour en haut ---
    window.addEventListener('scroll', () => {
      document.getElementById('back-to-top').style.display = window.scrollY > 300 ? 'block' : 'none';
    });
  </script>

</body>
</html>