<?php
$conn = mysqli_connect("localhost","root","","food_order_db");
$res = mysqli_query($conn, "DESCRIBE users");
while($row = mysqli_fetch_assoc($res)){
    print_r($row);
}
?>
