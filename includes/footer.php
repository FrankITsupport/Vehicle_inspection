        </main>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <?php
    // Determine navigation base path (same logic as header)
    $currentScript = basename($_SERVER['SCRIPT_NAME']);
    $isSubdirectoryPage = !in_array($currentScript, ['dashboard.php', 'profile.php']);
    $navPrefix = $isSubdirectoryPage ? '../' : '';
    ?>
    <script src="<?php echo $navPrefix; ?>assets/js/main.js"></script>
    <?php if (isset($extraScripts)): ?>
        <?php echo $extraScripts; ?>
    <?php endif; ?>
</body>
</html>