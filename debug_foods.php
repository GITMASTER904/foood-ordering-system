<?php
$conn = mysqli_connect("localhost","root","","food_order_db");
$res = $conn->query("DESCRIBE foods");
while($row = $res->fetch_assoc()){
    print_r($row);
    echo "<br>";
}
?>
