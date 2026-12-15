<main class="page-content menu-page">
  <p class="eyebrow">CATÁLOGO</p><h1>Menú</h1><p class="welcome-copy">Elige los platillos y envía la orden a una mesa.</p>
  <?php if ($mensaje): ?><p class="notice <?= htmlspecialchars($tipoMensaje) ?>"><?= htmlspecialchars($mensaje) ?></p><?php endif; ?>
  <?php if (!$platillos): ?><p class="empty-state">Aún no hay platillos registrados.</p><?php else: ?>
  <form class="menu-layout" method="post" id="orden-form">
    <input type="hidden" name="accion" value="crear_orden">
    <div class="menu-catalog">
      <?php foreach ($categoriasMenu as $categoria => $items): ?>
        <section class="menu-category">
          <h2><?= emojiCategoria($categoria) ?> <?= htmlspecialchars($categoria) ?></h2>
          <div class="dish-grid">
            <?php foreach ($items as $p): $disponible = (bool) $p['disponible']; ?>
              <article class="dish-card <?= $disponible ? '' : 'is-unavailable' ?>" data-id="<?= (int) $p['id_platillo'] ?>" data-nombre="<?= htmlspecialchars($p['nombre']) ?>" data-precio="<?= htmlspecialchars((string) $p['precio']) ?>">
                <div class="dish-info"><strong><?= htmlspecialchars($p['nombre']) ?></strong><p><?= htmlspecialchars((string) $p['descripcion']) ?></p></div>
                <div class="dish-bottom"><span class="dish-price">$<?= number_format((float) $p['precio'], 2) ?></span>
                  <?php if ($disponible): ?>
                    <div class="qty"><button type="button" class="qty-btn" data-delta="-1" aria-label="Quitar uno">−</button><input type="number" class="qty-input" name="cant[<?= (int) $p['id_platillo'] ?>]" value="0" min="0" max="20" aria-label="Cantidad de <?= htmlspecialchars($p['nombre']) ?>"><button type="button" class="qty-btn" data-delta="1" aria-label="Agregar uno">+</button></div>
                  <?php else: ?><small class="status ocupada">No disponible</small><?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endforeach; ?>
    </div>
    <aside class="order-panel">
      <div class="section-heading"><div><p class="eyebrow">NUEVA ORDEN</p><h2>Tu pedido</h2></div></div>
      <label>Mesa
        <select name="id_mesa" required>
          <option value="" disabled <?= $mesaElegida ? '' : 'selected' ?>>Elige una mesa</option>
          <?php foreach ($mesasOrden as $m): ?><option value="<?= (int) $m['id_mesa'] ?>" <?= $mesaElegida === (int) $m['id_mesa'] ? 'selected' : '' ?>>Mesa <?= (int) $m['numero_mesa'] ?> · <?= (int) $m['capacidad'] ?> pers. · <?= htmlspecialchars($m['estado']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <ul class="order-lines" id="order-lines"><li class="empty-state">Aún no agregas platillos.</li></ul>
      <div class="order-total"><span>Total</span><strong id="order-total">$0.00</strong></div>
      <button class="primary-button" type="submit" id="order-submit" disabled>Enviar orden</button>
    </aside>
  </form>
  <?php endif; ?>
</main>
<script src="menu.js"></script>
