<?php
/**
 * DUITKU - Catatan Keuangan Pribadi
 * Template Flash Alert Message
 */
$flash = get_flash();
if ($flash):
    $alert_class = 'alert-info';
    $icon = 'bi-info-circle-fill';

    if ($flash['type'] === 'success') {
        $alert_class = 'alert-success border-success text-success';
        $icon = 'bi-check-circle-fill';
    } elseif ($flash['type'] === 'danger' || $flash['type'] === 'error') {
        $alert_class = 'alert-danger border-danger text-danger';
        $icon = 'bi-exclamation-octagon-fill';
    } elseif ($flash['type'] === 'warning') {
        $alert_class = 'alert-warning border-warning text-dark';
        $icon = 'bi-exclamation-triangle-fill';
    }
?>
<div class="alert <?= $alert_class ?> alert-dismissible fade show shadow-sm d-flex align-items-center gap-2 mb-0" role="alert" style="border-radius: 10px;">
    <i class="bi <?= $icon ?> fs-5"></i>
    <div class="flex-grow-1">
        <?= $flash['message'] ?>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

