// assets/js/favoritos.js — Corazón de favoritos sin recargar la página
document.querySelectorAll('.btn-fav').forEach((boton) => {
  boton.addEventListener('click', async () => {
    const meta = document.querySelector('meta[name="csrf"]');
    if (!meta) { alert('Falta la etiqueta <meta name="csrf"> en el header.'); return; }
    const icono = boton.querySelector('i');
    const url = boton.dataset.url || '/glowup/api/favorito.php';
    boton.disabled = true;
    try {
      const resp = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': meta.content },
        body: JSON.stringify({ id_producto: Number(boton.dataset.producto) }),
      });
      const datos = await resp.json();
      if (!resp.ok) throw new Error(datos.error || 'Error');
      icono.className = datos.favorito ? 'bi bi-heart-fill' : 'bi bi-heart';
      // En favoritos.php, quitar la tarjeta cuando se desmarca
      const tarjeta = boton.closest('[data-tarjeta-fav]');
      if (!datos.favorito && tarjeta) tarjeta.remove();
    } catch (err) {
      alert('No se pudo actualizar el favorito: ' + err.message);
    } finally {
      boton.disabled = false;
    }
  });
});
