<?php

// Save to a simple text file (you can switch to DB later)

$data = "----- NEW INSPECTION -----\n";
$data .= "Vehicle Reg: " . $_POST['vehicle_reg'] . "\n";
$data .= "Date: " . $_POST['date'] . "\n";
$data .= "Time: " . $_POST['time'] . "\n";
$data .= "Odometer: " . $_POST['odometer'] . "\n";
$data .= "Fuel: " . $_POST['fuel'] . "\n";
$data .= "Comments: " . $_POST['comments'] . "\n";
$data .= "Vehicle Acceptable: " . $_POST['acceptable'] . "\n\n";

file_put_contents("inspections.txt", $data, FILE_APPEND);

echo "<h2>Inspection submitted successfully!</h2>";
echo "<a href='inspection_form.html'>Go Back</a>";
?>
