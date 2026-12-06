</main>
<footer class="footer-glowup mt-5 py-4">
    <div class="container text-center small">
        Blush · Tolcayuca, Hgo. · Entregas en el local · Pagos en efectivo o transferencia
        <br>GlowUp &copy; <?= date('Y') ?>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php foreach ($scripts ?? [] as $js): ?>
    <script src="<?= BASE_URL ?>/assets/js/<?= e($js) ?>"></script>
<?php endforeach; ?>
</body>
</html>