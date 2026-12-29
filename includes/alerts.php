<?php
// This file contains functions for displaying alerts throughout the application

/**
 * Display a success alert
 * @param string $message The message to display
 */
function display_success_alert($message) {
    echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
    echo '<i class="fas fa-check-circle me-2"></i>' . htmlspecialchars($message);
    echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
    echo '</div>';
}

/**
 * Display an error alert
 * @param string $message The message to display
 */
function display_error_alert($message) {
    echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
    echo '<i class="fas fa-exclamation-circle me-2"></i>' . htmlspecialchars($message);
    echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
    echo '</div>';
}

/**
 * Display a warning alert
 * @param string $message The message to display
 */
function display_warning_alert($message) {
    echo '<div class="alert alert-warning alert-dismissible fade show" role="alert">';
    echo '<i class="fas fa-exclamation-triangle me-2"></i>' . htmlspecialchars($message);
    echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
    echo '</div>';
}

/**
 * Display an info alert
 * @param string $message The message to display
 */
function display_info_alert($message) {
    echo '<div class="alert alert-info alert-dismissible fade show" role="alert">';
    echo '<i class="fas fa-info-circle me-2"></i>' . htmlspecialchars($message);
    echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
    echo '</div>';
}

/**
 * Display a custom alert with specified type
 * @param string $type The alert type (success, danger, warning, info)
 * @param string $message The message to display
 * @param string $icon The icon class (optional)
 */
function display_alert($type, $message, $icon = '') {
    $icon_class = '';
    
    // Set default icons based on alert type
    if (empty($icon)) {
        switch ($type) {
            case 'success':
                $icon = 'fa-check-circle';
                break;
            case 'danger':
                $icon = 'fa-exclamation-circle';
                break;
            case 'warning':
                $icon = 'fa-exclamation-triangle';
                break;
            case 'info':
                $icon = 'fa-info-circle';
                break;
            default:
                $icon = '';
        }
    }
    
    if (!empty($icon)) {
        $icon_class = '<i class="fas ' . $icon . ' me-2"></i>';
    }
    
    echo '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">';
    echo $icon_class . htmlspecialchars($message);
    echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
    echo '</div>';
}
?>