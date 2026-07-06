<?php
require_once '../config/db.php';

// New templates to insert
$templates = [
    ['Addis Ababa', 'Dire Dawa', '08:00:00', 150.00, 100, 'Mon,Tue,Wed,Thu,Fri,Sat,Sun'],
    ['Dire Dawa', 'Addis Ababa', '10:30:00', 150.00, 100, 'Mon,Tue,Wed,Thu,Fri,Sat,Sun'],
    ['Addis Ababa', 'Mekelle', '09:00:00', 180.00, 100, 'Mon,Wed,Fri,Sun'],
    ['Mekelle', 'Addis Ababa', '11:30:00', 180.00, 100, 'Mon,Wed,Fri,Sun'],
    ['Addis Ababa', 'Bahir Dar', '07:30:00', 160.00, 100, 'Tue,Thu,Sat'],
    ['Bahir Dar', 'Addis Ababa', '10:00:00', 160.00, 100, 'Tue,Thu,Sat'],
    ['Addis Ababa', 'Gondar', '08:45:00', 175.00, 100, 'Mon,Wed,Sat'],
    ['Gondar', 'Addis Ababa', '11:15:00', 175.00, 100, 'Mon,Wed,Sat'],
    ['Addis Ababa', 'Hawassa', '14:00:00', 140.00, 100, 'Mon,Tue,Wed,Thu,Fri,Sat,Sun'],
    ['Hawassa', 'Addis Ababa', '16:30:00', 140.00, 100, 'Mon,Tue,Wed,Thu,Fri,Sat,Sun'],
    ['Addis Ababa', 'Jimma', '13:00:00', 155.00, 100, 'Wed,Fri,Sun'],
    ['Jimma', 'Addis Ababa', '15:30:00', 155.00, 100, 'Wed,Fri,Sun'],
    ['Addis Ababa', 'Bishoftu', '10:00:00', 90.00, 100, 'Sat,Sun'],
    ['Bishoftu', 'Addis Ababa', '17:00:00', 90.00, 100, 'Sat,Sun'],
    ['Dire Dawa', 'Mekelle', '12:00:00', 200.00, 100, 'Wed,Sat'],
    ['Mekelle', 'Dire Dawa', '14:30:00', 200.00, 100, 'Wed,Sat'],
    ['Bahir Dar', 'Gondar', '13:00:00', 110.00, 100, 'Mon,Tue,Wed,Thu,Fri,Sat,Sun'],
    ['Gondar', 'Bahir Dar', '15:00:00', 110.00, 100, 'Mon,Tue,Wed,Thu,Fri,Sat,Sun'],
    ['Hawassa', 'Jimma', '11:00:00', 130.00, 100, 'Tue,Fri'],
    ['Jimma', 'Hawassa', '13:30:00', 130.00, 100, 'Tue,Fri']
];

echo "<h3>Populating Flight Templates...</h3>";

foreach ($templates as $tpl) {
    $check = $conn->prepare("SELECT id FROM flights_template WHERE from_location = ? AND to_location = ? AND departure_time = ?");
    $check->execute([$tpl[0], $tpl[1], $tpl[2]]);
    
    if ($check->rowCount() == 0) {
        $stmt = $conn->prepare("INSERT INTO flights_template (from_location, to_location, departure_time, price, total_seats, days_available) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute($tpl);
        echo "Added template: {$tpl[0]} to {$tpl[1]}<br>";
    }
}

echo "<h3>Generating Flights for the next 30 days...</h3>";

$daysToGenerate = 30;
$today = new DateTime();
$generatedCount = 0;

$allTemplates = $conn->query("SELECT * FROM flights_template")->fetchAll(PDO::FETCH_ASSOC);

for ($i = 0; $i < $daysToGenerate; $i++) {
    $date = clone $today;
    $date->modify("+$i day");
    $dayName = $date->format('D');
    $dateStr = $date->format('Y-m-d');

    foreach ($allTemplates as $tpl) {
        $days = explode(',', $tpl['days_available']);
        if (in_array($dayName, $days)) {
            $check = $conn->prepare("SELECT id FROM flights WHERE from_location = ? AND to_location = ? AND departure_date = ? AND departure_time = ?");
            $check->execute([$tpl['from_location'], $tpl['to_location'], $dateStr, $tpl['departure_time']]);

            if ($check->rowCount() == 0) {
                $stmt = $conn->prepare("INSERT INTO flights (from_location, to_location, departure_date, departure_time, price, total_seats, available_seats, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'active')");
                $stmt->execute([
                    $tpl['from_location'],
                    $tpl['to_location'],
                    $dateStr,
                    $tpl['departure_time'],
                    $tpl['price'],
                    $tpl['total_seats'],
                    $tpl['total_seats']
                ]);
                $generatedCount++;
            }
        }
    }
}

echo "<strong>Successfully generated $generatedCount flights!</strong><br>";
echo "<a href='../index.php'>Go to Home</a>";
?>
