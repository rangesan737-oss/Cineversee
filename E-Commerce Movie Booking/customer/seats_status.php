<?php
// seats_status.php — returns seats taken for a showtime
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../dbconnect.php';

$showtime_id = isset($_GET['showtime_id']) ? (int)$_GET['showtime_id'] : 0;
$booked = []; $pending = [];
if ($showtime_id) {
  $sql = "SELECT bi.seat_label, b.status
          FROM booking_items bi
          JOIN bookings b ON b.id=bi.booking_id
          WHERE bi.showtime_id=? AND b.status IN ('confirmed','pending')";
  $st = $conn->prepare($sql);
  $st->bind_param("i",$showtime_id);
  $st->execute();
  $rs = $st->get_result();
  while($r=$rs->fetch_assoc()){
    if ($r['status']==='confirmed') $booked[$r['seat_label']] = true;
    else $pending[$r['seat_label']] = true;
  }
  $st->close();
}
header('Location: booking.php');
echo json_encode(['booked'=>$booked, 'pending'=>$pending]);
