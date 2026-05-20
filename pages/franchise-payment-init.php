<?php
/**
 * Legacy redirect — payment step is on franchise-registration.php?step=payment
 */
session_start();
if (!empty($_SESSION['payment_url'])) {
    header('Location: franchise-registration.php?step=payment');
    exit;
}
header('Location: franchise-registration.php');
exit;
