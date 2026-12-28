<?php
// Needs $order (with product_name, unit, category, image_path, other_name, other_phone) and $isFarmer.
$orderId = (int) $order['id'];
$otherId = (int) ($isFarmer ? $order['buyer_id'] : $order['farmer_id']);
$isOpen = in_array($order['status'], ['pending', 'accepted'], true);
?>
<article class="order" id="commande-<?= $orderId ?>">
  <div class="product-picture thumb art-<?= category_art($order['category']) ?>"><?= product_picture($order) ?></div>
  <div class="order-text">
    <h3><?= e($order['product_name']) ?> <?= badge($order['status'], order_status_label($order['status'])) ?></h3>
    <p><strong><?= e(format_price($order['total_amount'], $order['currency'])) ?></strong> pour <?= e(format_quantity($order['quantity'])) ?> <?= e(unit_label($order['unit'], (float) $order['quantity'])) ?></p>
    <p class="muted"><?= e($order['other_name']) ?>, le <?= e(date('d/m/Y à H:i', strtotime($order['created_at']))) ?></p>
    <?php if ($order['delivery_location']): ?><p class="muted"><?= icon('map-pin') ?><?= e($order['delivery_location']) ?></p><?php endif; ?>
    <?php if ($order['buyer_note']): ?><p class="order-note"><?= e($order['buyer_note']) ?></p><?php endif; ?>
    <?php if ($order['status'] === 'accepted'): ?><p class="order-note">Convenez du paiement (espèces, M-Pesa, Orange Money ou Airtel Money) et de la livraison.</p><?php endif; ?>
    <?php if ($order['review_rating']): ?><p class="muted"><?= icon('star') ?><?= $isFarmer ? 'Note reçue' : 'Votre note' ?> : <?= (int) $order['review_rating'] ?> sur 5</p><?php endif; ?>
  </div>
  <div class="actions">
    <?php if ($isFarmer && $order['status'] === 'pending'): ?>
      <?= post_button('Accepter', ['order_id' => $orderId, 'action' => 'accept'], 'button', '', 'commandes.php') ?>
      <?= post_button('Refuser', ['order_id' => $orderId, 'action' => 'reject'], 'button button-quiet', 'Refuser cette commande ?', 'commandes.php') ?>
    <?php elseif (!$isFarmer && $order['status'] === 'accepted'): ?>
      <?= post_button('Confirmer la réception', ['order_id' => $orderId, 'action' => 'complete'], 'button', '', 'commandes.php') ?>
    <?php endif; ?>
    <?php if ($order['other_phone']): ?>
      <a class="button button-quiet" href="messages.php?avec=<?= $otherId ?>"><?= icon('chat-circle-text') ?>Message</a>
      <?php if ($isOpen): ?><a class="button button-quiet" href="<?= e(whatsapp_link($isFarmer ? $order['buyer_phone'] : $order['other_phone'])) ?>" target="_blank" rel="noopener noreferrer"><?= icon('whatsapp-logo') ?>WhatsApp</a><?php endif; ?>
    <?php endif; ?>
    <?php if (!$isFarmer && $order['status'] === 'pending'): ?><?= post_button('Annuler', ['order_id' => $orderId, 'action' => 'cancel'], 'button button-quiet', 'Annuler cette commande ?', 'commandes.php') ?><?php endif; ?>
  </div>
  <?php if (!$isFarmer && $order['status'] === 'completed' && !$order['review_rating']): ?>
    <form method="post" action="commandes.php" class="review-form">
      <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $orderId ?>"><input type="hidden" name="action" value="review">
      <label><span>Votre note</span><select name="rating" required><option value="">Choisir</option><?php foreach ([5 => 'Excellent', 4 => 'Bien', 3 => 'Correct', 2 => 'Décevant', 1 => 'Mauvais'] as $rating => $label): ?><option value="<?= $rating ?>"><?= $rating ?> sur 5, <?= $label ?></option><?php endforeach; ?></select></label>
      <label><span>Commentaire <small>facultatif, visible sur l’annonce</small></span><input name="comment" maxlength="1000"></label>
      <button class="button" type="submit">Envoyer l’avis</button>
    </form>
  <?php endif; ?>
</article>
