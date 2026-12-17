<?php
// includes/footer.php — Pie de página común.
// Cambia este número por el WhatsApp real de la tienda (52 + 10 dígitos, sin espacios).
$whatsapp_tienda = '527710000000';
?>
</main>

<footer class="footer-glowup pt-5">
  <div class="container">
    <div class="row g-4 pb-4">
      <div class="col-lg-4">
        <div class="marca">Blush</div>
        <p class="mt-2 small">Maquillaje, skincare y accesorios en Tolcayuca, Hidalgo. Aparta en línea y recoge en tienda.</p>
        <div class="redes mt-3">
          <a href="#" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
          <a href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
          <a href="https://wa.me/<?= $whatsapp_tienda ?>" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
        </div>
      </div>
      <div class="col-6 col-lg-2">
        <h6>Tienda</h6>
        <ul>
          <li><a href="<?= BASE_URL ?>/catalogo.php">Catálogo</a></li>
          <li><a href="<?= BASE_URL ?>/favoritos.php">Favoritos</a></li>
          <li><a href="<?= BASE_URL ?>/carrito.php">Carrito</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-3">
        <h6>Cómo comprar</h6>
        <ul>
          <li>1. Agrega tus productos al carrito</li>
          <li>2. Confirma tu pedido y guarda tu folio</li>
          <li>3. Recoge y paga en la tienda</li>
        </ul>
      </div>
      <div class="col-lg-3">
        <h6>Contacto</h6>
        <ul>
          <li><i class="bi bi-geo-alt me-1"></i> Tolcayuca, Hgo.</li>
          <li><i class="bi bi-whatsapp me-1"></i> <a href="https://wa.me/<?= $whatsapp_tienda ?>">Escríbenos por WhatsApp</a></li>
          <li><i class="bi bi-cash-coin me-1"></i> Efectivo o transferencia</li>
        </ul>
      </div>
    </div>
    <div class="legal py-3 d-flex justify-content-between flex-wrap gap-2">
      <span>© <?= date('Y') ?> Blush · Sistema GlowUp</span>
      <span>Tolcayuca, Hidalgo</span>
    </div>
  </div>
</footer>

<a class="whatsapp" href="https://wa.me/<?= $whatsapp_tienda ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php foreach ($scripts ?? [] as $js): ?>
<script src="<?= BASE_URL . '/assets/js/' . e($js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
