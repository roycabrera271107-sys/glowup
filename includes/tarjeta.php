<?php
// includes/tarjeta.php — Tarjeta de producto reutilizable (inicio, catálogo y favoritos).
// $p necesita: id_producto, nombre, precio_venta, imagen, stock y, opcional, categoria.

/** URL de la imagen del producto o la imagen por defecto. */
function url_imagen(?string $imagen): string
{
    return $imagen ? BASE_URL . '/' . $imagen : BASE_URL . '/assets/img/sin-imagen.png';
}

/** Ids de los productos favoritos de la clienta actual (para pintar el corazón lleno). */
function ids_favoritos(PDO $pdo): array
{
    if (!es_rol(ROL_CLIENTE)) {
        return [];
    }
    $stmt = $pdo->prepare('SELECT id_producto FROM favorito WHERE id_usuario = ?');
    $stmt->execute([usuario_actual()['id_usuario']]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/** Devuelve el HTML de una tarjeta. */
function tarjeta_producto(array $p, array $favoritos = [], bool $nuevo = false): string
{
    $id      = (int) $p['id_producto'];
    $stock   = (int) $p['stock'];
    $url     = BASE_URL . '/producto.php?id=' . $id;
    $comprar = usuario_actual() === null || es_rol(ROL_CLIENTE);

    // Insignia: Agotado > Últimas piezas > Nuevo
    $insignia = '';
    if ($stock === 0) {
        $insignia = '<span class="insignia agotado">Agotado</span>';
    } elseif ($stock <= STOCK_MINIMO) {
        $insignia = '<span class="insignia ultimas">¡Últimas ' . $stock . '!</span>';
    } elseif ($nuevo) {
        $insignia = '<span class="insignia">Nuevo</span>';
    }

    $corazon = '';
    if (es_rol(ROL_CLIENTE)) {
        $lleno   = in_array($id, $favoritos, true);
        $corazon = '<button class="corazon btn-fav" data-producto="' . $id . '" title="Favorito">'
                 . '<i class="bi ' . ($lleno ? 'bi-heart-fill' : 'bi-heart') . '"></i></button>';
    }

    if ($stock === 0) {
        $accion = '<div class="sin-stock">Sin existencias</div>';
    } elseif ($comprar) {
        $accion = '<form method="post" action="' . BASE_URL . '/carrito_accion.php">' . csrf_field()
                . '<input type="hidden" name="accion" value="agregar"><input type="hidden" name="tipo" value="p">'
                . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="cantidad" value="1">'
                . '<button class="btn-contorno"><i class="bi bi-bag-plus me-1"></i>Agregar</button></form>';
    } else {
        $accion = '<a class="btn-contorno text-center text-decoration-none" href="' . $url . '">Ver detalle</a>';
    }

    $cat = isset($p['categoria']) ? '<span class="cat">' . e($p['categoria']) . '</span>' : '';

    return '<div class="tarjeta">'
         . '<a class="foto" href="' . $url . '"><img src="' . e(url_imagen($p['imagen'])) . '" alt="' . e($p['nombre']) . '" loading="lazy">' . $insignia . '</a>'
         . $corazon
         . '<div class="cuerpo">' . $cat
         . '<a class="nombre" href="' . $url . '">' . e($p['nombre']) . '</a>'
         . '<div class="precio">' . dinero($p['precio_venta']) . '</div>'
         . $accion . '</div></div>';
}
