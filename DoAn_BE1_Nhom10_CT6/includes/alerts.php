<?php
// includes/alerts.php
if (isset($_SESSION['flash_success'])) {
    echo '
    <div class="alert alert-success alert-dismissible fade show alert-card d-flex align-items-center gap-2 mb-4 shadow-sm" role="alert">
        <i class="bi bi-check-circle-fill fs-5 text-success"></i>
        <div>' . htmlspecialchars($_SESSION['flash_success']) . '</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>';
    unset($_SESSION['flash_success']);
}

if (isset($_SESSION['flash_error'])) {
    echo '
    <div class="alert alert-danger alert-dismissible fade show alert-card d-flex align-items-center gap-2 mb-4 shadow-sm" role="alert">
        <i class="bi bi-exclamation-octagon-fill fs-5 text-danger"></i>
        <div>' . htmlspecialchars($_SESSION['flash_error']) . '</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>';
    unset($_SESSION['flash_error']);
}

if (isset($_SESSION['flash_warning'])) {
    echo '
    <div class="alert alert-warning alert-dismissible fade show alert-card d-flex align-items-center gap-2 mb-4 shadow-sm" role="alert">
        <i class="bi bi-exclamation-triangle-fill fs-5 text-warning"></i>
        <div>' . htmlspecialchars($_SESSION['flash_warning']) . '</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>';
    unset($_SESSION['flash_warning']);
}

if (isset($_SESSION['flash_info'])) {
    echo '
    <div class="alert alert-info alert-dismissible fade show alert-card d-flex align-items-center gap-2 mb-4 shadow-sm" role="alert">
        <i class="bi bi-info-circle-fill fs-5 text-info"></i>
        <div>' . htmlspecialchars($_SESSION['flash_info']) . '</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>';
    unset($_SESSION['flash_info']);
}
?>
