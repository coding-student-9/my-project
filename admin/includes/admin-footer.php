<?php
// admin/includes/admin-footer.php
?>
    </div> <!-- Close admin-content -->
</div> <!-- Close admin-layout -->

<!-- Include main scripts from parent assets -->
<script src="../assets/js/main.js"></script>

<!-- Server Toast Notification Loader for Admin -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    <?php
    $adminFlash = getFlashMessages();
    if (!empty($adminFlash)):
        foreach ($adminFlash as $msg):
    ?>
            showToast("<?php echo addslashes($msg['message']); ?>", "<?php echo $msg['type']; ?>");
    <?php
        endforeach;
    endif;
    ?>
});
</script>

</body>
</html>
