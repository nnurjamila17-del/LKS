<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/orders.php';
require_once __DIR__ . '/../includes/station.php';

render_station($conn, 'kitchen', 'Dashboard Kitchen', 'Antrian makanan yang harus dibuat.', 'kitchen/index.php');
