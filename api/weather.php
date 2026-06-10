<?php
$key  = '09c3495211695e0d49ec7584f750169b';
$city = 'Karachi';
header('Content-Type: application/json');
echo file_get_contents("https://api.openweathermap.org/data/2.5/weather?q=$city&appid=$key&units=metric");
