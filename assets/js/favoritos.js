// assets/js/favoritos.js — Corazón de favoritos sin recargar la página
document.querySelectorAll('.btn-fav').forEach((boton) => {
  boton.addEventListener('click', async () => {
    const token = document.querySelector('meta[name="csrf"]').content;
    const icono = boton.querySelector('i');
    boton.disabled = true;
    try {
      const resp = await fetch('/glowup/api/favorito.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token },
        body: JSON.stringify({ id_producto: Number(boton.dataset.producto) }),
      });
      const datos = await resp.json();
      if (!resp.ok) throw new Error(datos.error || 'Error');
      icono.className = datos.favorito ? 'bi bi-heart-fill' : 'bi bi-heart';
      // En favoritos.php, quitar la tarjeta cuando se desmarca
      if (!datos.favorito && boton.closest('[data-tarjeta-fav]')) {
        boton.closest('[data-tarjeta-fav]').remove();
      }
    } catch (err) {
      alert('No se pudo actualizar el favorito: ' + err.message);
    } finally {
      boton.disabled = false;
    }
  });
});
