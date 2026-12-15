<main class="page-content orders-page">
  <section class="welcome-row"><div><p class="eyebrow">OPERACIÓN</p><h1>Órdenes</h1><p class="welcome-copy">Sigue cada pedido desde la cocina hasta el cobro.</p></div><a class="primary-button" href="index.php?vista=menu">+ Nueva orden</a></section>
  <?php if ($mensaje): ?><p class="notice <?= htmlspecialchars($tipoMensaje) ?>"><?= htmlspecialchars($mensaje) ?></p><?php endif; ?>
  <?php if (!$ordenes): ?><p class="empty-state orders-empty">Aún no hay órdenes. Crea la primera desde el <a href="index.php?vista=menu">menú</a>.</p><?php endif; ?>
  <section class="order-list">
    <?php foreach ($ordenes as $o): $lineas = $lineasPorOrden[$o['id_orden']] ?? []; $total = array_sum(array_column($lineas, 'subtotal')); $clase = strtolower(str_replace(['ó', ' '], ['o', '-'], $o['estado'])); ?>
      <article class="order-card">
        <header><div><strong>Orden #<?= (int) $o['id_orden'] ?></strong><small>Mesa <?= (int) $o['numero_mesa'] ?> · <?= htmlspecialchars(substr($o['fecha_orden'], 0, 16)) ?></small></div><span class="badge <?= htmlspecialchars($clase) ?>"><?= htmlspecialchars($o['estado']) ?></span></header>
        <ul><?php foreach ($lineas as $l): ?><li><span><?= (int) $l['cantidad'] ?> × <?= htmlspecialchars($l['nombre']) ?></span><span>$<?= number_format((float) $l['subtotal'], 2) ?></span></li><?php endforeach; ?></ul>
        <footer><strong>Total $<?= number_format((float) $total, 2) ?></strong>
          <div class="order-actions">
            <?php if (isset(SIGUIENTE_ESTADO[$o['estado']])): ?><form method="post"><input type="hidden" name="accion" value="avanzar"><input type="hidden" name="id_orden" value="<?= (int) $o['id_orden'] ?>"><button class="primary-button" type="submit">Pasar a «<?= htmlspecialchars(SIGUIENTE_ESTADO[$o['estado']]) ?>»</button></form><?php endif; ?>
            <?php if ($o['estado'] === 'Servida'): ?><form method="post" class="pay-form"><input type="hidden" name="accion" value="cobrar"><input type="hidden" name="id_orden" value="<?= (int) $o['id_orden'] ?>"><select name="metodo_pago" aria-label="Método de pago"><option>Efectivo</option><option>Tarjeta</option><option>Transferencia</option></select><button class="primary-button" type="submit">Cobrar</button></form><?php endif; ?>
            <?php if (in_array($o['estado'], ESTADOS_ABIERTOS, true)): ?><form method="post" onsubmit="return confirm('¿Cancelar esta orden?');"><input type="hidden" name="accion" value="cancelar"><input type="hidden" name="id_orden" value="<?= (int) $o['id_orden'] ?>"><button class="secondary-button danger" type="submit">Cancelar</button></form><?php endif; ?>
          </div>
        </footer>
      </article>
    <?php endforeach; ?>
  </section>
</main>
