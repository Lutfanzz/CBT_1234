</div> <?php
    // Tentukan file JS mana yang akan dimuat
    $current_page = basename($_SERVER['PHP_SELF']);
    
    if ($current_page == 'admin.php') {
        echo '<script src="assets/js/admin.js"></script>';
    } else if ($current_page == 'index.php') {
        echo '<script src="assets/js/script.js"></script>';
    }
    ?>
</body>
</html>