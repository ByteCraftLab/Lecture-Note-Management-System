<?php
// includes/footer.php
?>
        <?php if (isset($_SESSION['user_id'])): ?>
                </main>
            </div><!-- .main-content -->
        <?php endif; ?>
    </div><!-- .app-wrapper -->

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom Scripts -->
    <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
